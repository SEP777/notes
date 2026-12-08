<?php

namespace App\Actions\Transfer;

use App\Actions\Notes\StoreAttachment;
use App\Models\Attachment;
use App\Models\Board;
use App\Models\BoardLink;
use App\Models\BoardNote;
use App\Models\Folder;
use App\Models\Note;
use App\Models\NoteType;
use App\Models\SystemType;
use App\Models\User;
use App\Support\NoteTypes;
use Illuminate\Database\Eloquent\Collection;
use RuntimeException;
use ZipArchive;

/**
 * Everything of a user – or one folder with its subfolders – as an array
 * in the NotesFormat.
 */
class ExportNotes
{
    /**
     * Just one note (no folder, no boards) – importable like any export.
     *
     * @return array<string, mixed>
     */
    public function note(Note $note): array
    {
        return [
            'format' => NotesFormat::NAME,
            'version' => NotesFormat::VERSION,
            'exported_at' => now()->toIso8601String(),
            'folders' => [],
            'notes' => [self::noteRow($note, null, [$note->id])],
            'boards' => [],
            'types' => self::types($note->user, [$note->type]),
        ];
    }

    /**
     * @param  list<int>  $exported  ids of the notes in the file (references to others are left out)
     * @return array<string, mixed>
     */
    private static function noteRow(Note $note, ?string $folder, array $exported): array
    {
        // References to other notes become file references ("n12").
        $properties = $note->properties ?? [];
        foreach (NoteTypes::refKeys($note->type) as $key) {
            if (! isset($properties[$key])) {
                continue;
            }
            $refs = array_values(array_map(fn ($id) => "n{$id}", array_filter((array) $properties[$key], fn ($id) => in_array((int) $id, $exported, true))));
            if ($refs === []) {
                unset($properties[$key]);
            } else {
                $properties[$key] = is_array($properties[$key]) ? $refs : $refs[0];
            }
        }

        return [
            'id' => "n{$note->id}",
            'folder' => $folder,
            'title' => $note->custom_title,
            'body' => $note->body,
            'pinned' => $note->pinned,
            'type' => $note->type,
            'properties' => $properties === [] ? null : $properties,
            'created_at' => $note->created_at?->toIso8601String(),
            'updated_at' => $note->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Definitions of the own types (format 10) and system types (format 11)
     * the exported notes use, so another account or server can rebuild them.
     *
     * @param  array<mixed>  $used
     * @return list<array{id: string, label: string, fields: array<string, mixed>}>
     */
    private static function types(User $user, array $used): array
    {
        $ids = ['u' => [], 's' => []];
        foreach (array_unique(array_filter($used, 'is_string')) as $type) {
            if (preg_match('/^([us])(\d+)$/', $type, $m) === 1) {
                $ids[$m[1]][] = (int) $m[2];
            }
        }
        $row = fn (NoteType|SystemType $t) => ['id' => $t->key(), 'label' => $t->label, 'fields' => $t->fields];

        return [
            ...($ids['s'] === [] ? [] : SystemType::query()->whereIn('id', $ids['s'])->orderBy('id')->get()->map($row)->all()),
            ...($ids['u'] === [] ? [] : $user->noteTypes()->whereIn('id', $ids['u'])->orderBy('id')->get()->map($row)->all()),
        ];
    }

    /**
     * The user's files shown in the exported notes (file blocks in the bodies).
     *
     * @param  array<string, mixed>  $data  an export from handle()
     * @return Collection<int, Attachment>
     */
    public function attachments(User $user, array $data): Collection
    {
        $ids = [];
        foreach ($data['notes'] ?? [] as $note) {
            preg_match_all('/<figure data-file="(\d+)"/', (string) ($note['body'] ?? ''), $m);
            array_push($ids, ...array_map('intval', $m[1]));
        }

        return $user->attachments()->whereIn('id', array_values(array_unique($ids)))->orderBy('id')->get();
    }

    /**
     * The export with its files as a ZIP (temp file, caller deletes it):
     * notizen.json plus dateien/<id>-<name>.
     *
     * @param  array<string, mixed>  $data
     * @param  Collection<int, Attachment>  $files
     */
    public function zip(array $data, Collection $files): string
    {
        $data['files'] = [];
        $path = (string) tempnam(sys_get_temp_dir(), 'notes-export');
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('ZIP could not be created.');
        }
        foreach ($files as $file) {
            $source = $file->absolutePath();
            if (! is_file($source)) {
                continue; // file gone from disk: the block stays, without content
            }
            $entry = "dateien/{$file->id}-".StoreAttachment::cleanName($file->name);
            $zip->addFile($source, $entry);
            $data['files'][] = ['id' => "a{$file->id}", 'name' => $file->name, 'path' => $entry];
        }
        $zip->addFromString(NotesFormat::ZIP_JSON, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $zip->close();

        return $path;
    }

    /** @return array<string, mixed> */
    public function handle(User $user, ?Folder $root = null): array
    {
        $allFolders = $user->folders()->orderBy('id')->get();

        if ($root !== null) {
            $ids = [$root->id];
            for ($i = 0; $i < count($ids); $i++) {
                foreach ($allFolders as $folder) {
                    if ($folder->parent_id === $ids[$i] && ! in_array($folder->id, $ids, true)) {
                        $ids[] = $folder->id;
                    }
                }
            }
            $folders = $allFolders->whereIn('id', $ids)->values();
            $notes = $user->notes()->whereIn('folder_id', $ids)->orderBy('id')->get();
            // The galaxy board sits at the top, but its strings between the
            // exported notes belong to them: export it too.
            $boards = $user->boards()->where(fn ($q) => $q->whereIn('folder_id', $ids)->orWhere('is_galaxy', true))
                ->orderBy('id')->get();
        } else {
            $folders = $allFolders;
            $notes = $user->notes()->orderBy('id')->get();
            $boards = $user->boards()->orderBy('id')->get();
        }

        $folderRef = fn (?int $id): ?string => $id !== null && $folders->contains('id', $id) ? "f{$id}" : null;
        /** @var list<int> $noteIds */
        $noteIds = $notes->pluck('id')->map(fn ($id) => (int) $id)->values()->all();

        $file = [
            'format' => NotesFormat::NAME,
            'version' => NotesFormat::VERSION,
            'exported_at' => now()->toIso8601String(),
            'folders' => $folders->map(fn (Folder $folder) => [
                'id' => "f{$folder->id}",
                // The exported root becomes a top-level folder in the file.
                'parent' => $root !== null && $folder->id === $root->id ? null : $folderRef($folder->parent_id),
                'name' => $folder->name,
                'color' => $folder->color,
                'template' => $folder->template,
                'pinned' => $folder->pinned,
            ])->values()->all(),
            'notes' => $notes->map(fn (Note $note) => self::noteRow($note, $folderRef($note->folder_id), $noteIds))->values()->all(),
            'boards' => $boards->map(fn (Board $board) => [
                'id' => "b{$board->id}",
                'folder' => $root !== null && $board->folder_id === null ? null : $folderRef($board->folder_id),
                'name' => $board->name,
                'galaxy' => $board->is_galaxy,
                'cards' => $board->items()->orderBy('id')->get()
                    ->filter(fn (BoardNote $item) => in_array($item->note_id, $noteIds, true))
                    ->map(fn (BoardNote $item) => [
                        'note' => "n{$item->note_id}",
                        'x' => $item->x,
                        'y' => $item->y,
                        'width' => $item->width,
                        'height' => $item->height,
                    ])->values()->all(),
                'links' => $board->links()->orderBy('id')->get()
                    ->filter(fn (BoardLink $link) => in_array($link->from_note_id, $noteIds, true) && in_array($link->to_note_id, $noteIds, true))
                    ->map(fn (BoardLink $link) => ["n{$link->from_note_id}", "n{$link->to_note_id}"])
                    ->values()->all(),
            ])->values()->all(),
        ];
        $file['types'] = self::types($user, $notes->pluck('type')->all());
        // Own data of the addons the user has switched on (format 7).
        $addons = NotesFormat::exportAddons($user, $root, array_combine($noteIds, array_map(fn (int $id) => "n{$id}", $noteIds)));
        if ($addons !== []) {
            $file['addons'] = $addons;
        }

        return $file;
    }
}
