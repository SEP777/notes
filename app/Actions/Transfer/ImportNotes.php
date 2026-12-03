<?php

namespace App\Actions\Transfer;

use App\Events\ImportFinished;
use App\Models\Board;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use App\Support\NoteHtml;
use App\Support\NoteLinks;
use App\Support\NoteTypes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Reads a NotesFormat file and creates everything anew below $target
 * (null = top level). Nothing existing is changed. All or nothing: any
 * error in the file and nothing is created.
 */
class ImportNotes
{
    /** German messages; :attribute is the place in the file, e.g. "folders.3.name". */
    private const MESSAGES = [
        'required' => 'Angabe fehlt bei :attribute.',
        'present' => 'Angabe fehlt bei :attribute.',
        'string' => ':attribute muss ein Text sein.',
        'integer' => ':attribute muss eine ganze Zahl sein.',
        'boolean' => ':attribute muss true oder false sein.',
        'array' => ':attribute hat die falsche Form.',
        'date' => ':attribute ist kein gültiges Datum.',
        'distinct' => ':attribute kommt doppelt vor.',
        'in' => ':attribute hat einen ungültigen Wert.',
        'regex' => ':attribute hat ein ungültiges Format (Farbe als #rrggbb).',
        'size' => ':attribute muss genau :size Einträge haben.',
        'between' => ':attribute muss zwischen :min und :max liegen.',
        'max' => ':attribute ist zu lang oder zu groß (höchstens :max).',
    ];

    /**
     * @param  array<mixed>  $data
     * @return array{folders: int, notes: int, boards: int, skipped: list<string>}
     */
    public function handle(User $user, array $data, ?Folder $target = null): array
    {
        $this->validate($data, $user);

        /** @var list<array{id: string, parent: string|null, name: string, color: string|null, template?: string|null, pinned?: bool}> $folders */
        $folders = array_values($data['folders'] ?? []);
        /** @var list<array<string, mixed>> $notes */
        $notes = array_values($data['notes'] ?? []);
        /** @var list<array<string, mixed>> $boards */
        $boards = array_values($data['boards'] ?? []);

        $order = $this->folderOrder($folders);

        $counts = DB::transaction(function () use ($user, $target, $folders, $notes, $boards, $order, $data) {
            /** @var array<string, Folder> $folderMap */
            $folderMap = [];
            foreach ($order as $index) {
                $row = $folders[$index];
                $folder = new Folder([
                    'name' => trim($row['name']),
                    'color' => isset($row['color']) ? strtolower($row['color']) : null,
                    'parent_id' => $row['parent'] !== null ? $folderMap[$row['parent']]->id : $target?->id,
                    'pinned' => (bool) ($row['pinned'] ?? false),
                ]);
                $folder->user_id = $user->id;
                $folder->template = isset($row['template']) && $row['template'] !== '' ? NoteHtml::sanitize((string) $row['template']) : null;
                $folder->save();
                $folderMap[$row['id']] = $folder;
            }

            /** @var array<string, Note> $noteMap */
            $noteMap = [];
            foreach ($notes as $index => $row) {
                $note = new Note([
                    // Links to other notes are set below, once all ids are known.
                    'body' => NoteLinks::remap((string) ($row['body'] ?? ''), []),
                    'custom_title' => isset($row['title']) ? (string) $row['title'] : null,
                    'pinned' => (bool) ($row['pinned'] ?? false),
                    'markdown' => (bool) ($row['markdown'] ?? false),
                    // References to other notes follow once all notes exist.
                    'type' => $row['type'] ?? null,
                    'properties' => isset($row['type']) && is_array($row['properties'] ?? null)
                        ? array_diff_key($row['properties'], array_flip(NoteTypes::refKeys($row['type'])))
                        : null,
                    'folder_id' => isset($row['folder']) ? $folderMap[$row['folder']]->id : $target?->id,
                ]);
                $note->user_id = $user->id;
                if (! empty($row['created_at'])) {
                    $note->created_at = Carbon::parse((string) $row['created_at']);
                }
                if (! empty($row['updated_at'])) {
                    $note->updated_at = Carbon::parse((string) $row['updated_at']);
                }
                $note->save();
                $noteMap[(string) ($row['id'] ?? "#{$index}")] = $note;
            }

            // Links in the text pointed to the exported notes: point them to the new ones.
            $newIds = [];
            foreach ($noteMap as $ref => $note) {
                if (preg_match('/^n(\d+)$/', $ref, $m) === 1) {
                    $newIds[(int) $m[1]] = $note->id;
                }
            }
            foreach ($notes as $index => $row) {
                $body = (string) ($row['body'] ?? '');
                if (str_contains($body, 'data-note=')) {
                    $note = $noteMap[(string) ($row['id'] ?? "#{$index}")];
                    $note->body = NoteLinks::remap($body, $newIds);
                    $note->save();
                }
            }

            foreach ($notes as $index => $row) {
                $keys = NoteTypes::refKeys($row['type'] ?? null);
                $properties = is_array($row['properties'] ?? null) ? $row['properties'] : [];
                $refs = array_intersect_key($properties, array_flip($keys));
                if ($refs === []) {
                    continue;
                }
                $note = $noteMap[(string) ($row['id'] ?? "#{$index}")];
                $mapped = $note->properties ?? [];
                foreach ($refs as $key => $value) {
                    $ids = array_values(array_filter(array_map(
                        fn ($ref) => is_string($ref) && isset($noteMap[$ref]) ? $noteMap[$ref]->id : null,
                        (array) $value,
                    )));
                    if ($ids !== []) {
                        $mapped[$key] = is_array($value) ? $ids : $ids[0];
                    }
                }
                $note->properties = $mapped;
                $note->save();
            }

            foreach ($boards as $row) {
                if (($row['galaxy'] ?? false) === true) {
                    // Only one galaxy board per account: merge into it.
                    $board = $user->galaxyBoard();
                } else {
                    $board = new Board([
                        'name' => trim((string) $row['name']),
                        'folder_id' => isset($row['folder']) ? $folderMap[$row['folder']]->id : $target?->id,
                    ]);
                    $board->user_id = $user->id;
                    $board->save();
                }

                foreach ($row['cards'] ?? [] as $card) {
                    $note = $noteMap[$card['note']];
                    // Only notes that the board actually shows get a place.
                    if (! $board->shows($note)) {
                        continue;
                    }
                    $board->items()->updateOrCreate(['note_id' => $note->id], [
                        'x' => (int) $card['x'],
                        'y' => (int) $card['y'],
                        'width' => (int) $card['width'],
                        'height' => (int) $card['height'],
                    ]);
                }

                foreach ($row['links'] ?? [] as [$from, $to]) {
                    $a = $noteMap[$from];
                    $b = $noteMap[$to];
                    if ($a->id === $b->id || ! $board->shows($a) || ! $board->shows($b)) {
                        continue;
                    }
                    $board->links()->firstOrCreate([
                        'from_note_id' => min($a->id, $b->id),
                        'to_note_id' => max($a->id, $b->id),
                    ]);
                }
            }

            // Blocks of addons (format 7): each addon reads its own, in this transaction.
            $skipped = NotesFormat::importAddons($user, is_array($data['addons'] ?? null) ? $data['addons'] : [], $noteMap);

            return ['folders' => count($folderMap), 'notes' => count($noteMap), 'boards' => count($boards), 'skipped' => $skipped];
        });
        ImportFinished::dispatch($user, $counts);

        return $counts;
    }

    /** @param  array<mixed>  $data */
    private function validate(array $data, User $user): void
    {
        if (($data['format'] ?? null) !== NotesFormat::NAME) {
            throw ValidationException::withMessages(['file' => 'Die Datei ist keine Notes-Exportdatei.']);
        }
        if (is_int($data['version'] ?? null) && $data['version'] > NotesFormat::VERSION) {
            throw ValidationException::withMessages([
                'file' => 'Die Datei stammt aus einer neueren Version von Notes und lässt sich hier noch nicht importieren.',
            ]);
        }

        $validator = Validator::make($data, [
            'format' => ['required', 'in:'.NotesFormat::NAME],
            'version' => ['required', 'integer', 'in:'.implode(',', NotesFormat::READABLE)],
            'folders' => ['sometimes', 'array', 'max:2000'],
            'folders.*' => ['array'],
            'folders.*.id' => ['required', 'string', 'max:64', 'distinct'],
            'folders.*.parent' => ['present', 'nullable', 'string', 'max:64'],
            'folders.*.name' => ['required', 'string', 'max:120'],
            'folders.*.color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'folders.*.template' => ['nullable', 'string', 'max:100000'],
            'folders.*.pinned' => ['sometimes', 'boolean'],
            'notes' => ['sometimes', 'array', 'max:10000'],
            'notes.*' => ['array'],
            'notes.*.id' => ['nullable', 'string', 'max:64', 'distinct'],
            'notes.*.folder' => ['nullable', 'string', 'max:64'],
            'notes.*.title' => ['nullable', 'string', 'max:200'],
            'notes.*.body' => ['nullable', 'string', 'max:300000'],
            'notes.*.pinned' => ['sometimes', 'boolean'],
            'notes.*.markdown' => ['sometimes', 'boolean'],
            'notes.*.type' => ['nullable', 'string', 'in:'.implode(',', array_keys(NoteTypes::all()))],
            'notes.*.properties' => ['nullable', 'array'],
            'notes.*.created_at' => ['nullable', 'date'],
            'notes.*.updated_at' => ['nullable', 'date'],
            'boards' => ['sometimes', 'array', 'max:500'],
            'boards.*' => ['array'],
            'boards.*.folder' => ['nullable', 'string', 'max:64'],
            'boards.*.name' => ['required', 'string', 'max:120'],
            'boards.*.galaxy' => ['sometimes', 'boolean'],
            'boards.*.cards' => ['sometimes', 'array', 'max:10000'],
            'boards.*.cards.*.note' => ['required', 'string', 'max:64'],
            'boards.*.cards.*.x' => ['required', 'integer', 'between:-100000,100000'],
            'boards.*.cards.*.y' => ['required', 'integer', 'between:-100000,100000'],
            'boards.*.cards.*.width' => ['required', 'integer', 'between:160,1200'],
            'boards.*.cards.*.height' => ['required', 'integer', 'between:100,1200'],
            'boards.*.links' => ['sometimes', 'array', 'max:20000'],
            'boards.*.links.*' => ['array', 'size:2'],
            'boards.*.links.*.*' => ['string', 'max:64'],
            'addons' => ['sometimes', 'array', 'max:50'],
        ], self::MESSAGES);

        $validator->after(function ($validator) use ($data, $user) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $folderIds = array_column($data['folders'] ?? [], 'id');
            $noteIds = array_filter(array_column($data['notes'] ?? [], 'id'), fn ($id) => $id !== null);

            foreach ($data['folders'] ?? [] as $i => $folder) {
                if ($folder['parent'] !== null && ! in_array($folder['parent'], $folderIds, true)) {
                    $validator->errors()->add("folders.{$i}.parent", "Ordner „{$folder['name']}“ verweist auf einen unbekannten Überordner.");
                }
            }
            foreach ($data['notes'] ?? [] as $i => $note) {
                if (isset($note['folder']) && ! in_array($note['folder'], $folderIds, true)) {
                    $validator->errors()->add("notes.{$i}.folder", 'Eine Notiz verweist auf einen unbekannten Ordner.');
                }
                // Properties like in the app (references are checked on import).
                if (isset($note['type']) && is_array($note['properties'] ?? null)) {
                    $plain = array_diff_key($note['properties'], array_flip(NoteTypes::refKeys($note['type'])));
                    if (($error = NoteTypes::error($note['type'], $plain, $user->id)) !== null) {
                        $title = $note['title'] ?? 'ohne Titel';
                        $validator->errors()->add("notes.{$i}.properties", "Notiz „{$title}“: {$error}");
                    }
                }
            }
            foreach ($data['boards'] ?? [] as $i => $board) {
                if (isset($board['folder']) && ! in_array($board['folder'], $folderIds, true)) {
                    $validator->errors()->add("boards.{$i}.folder", "Pinwand „{$board['name']}“ verweist auf einen unbekannten Ordner.");
                }
                $refs = [...array_column($board['cards'] ?? [], 'note'), ...array_merge(...array_values($board['links'] ?? []) ?: [[]])];
                foreach ($refs as $ref) {
                    if (! in_array($ref, $noteIds, true)) {
                        $validator->errors()->add("boards.{$i}", "Pinwand „{$board['name']}“ verweist auf eine unbekannte Notiz.");
                        break;
                    }
                }
            }
            if ($validator->errors()->isEmpty() && $this->folderOrder(array_values($data['folders'] ?? [])) === null) {
                $validator->errors()->add('folders', 'Die Ordner verweisen im Kreis aufeinander.');
            }
        });

        if ($validator->fails()) {
            throw ValidationException::withMessages([
                'file' => 'Die Datei lässt sich nicht importieren: '.$validator->errors()->first(),
            ]);
        }
    }

    /**
     * Folder indices in an order where every parent comes before its
     * children; null if the parents form a cycle.
     *
     * @param  list<array<string, mixed>>  $folders
     * @return list<int>|null
     */
    private function folderOrder(array $folders): ?array
    {
        $done = [];
        $order = [];
        while (count($order) < count($folders)) {
            $progress = false;
            foreach ($folders as $index => $folder) {
                if (isset($done[$folder['id']])) {
                    continue;
                }
                if ($folder['parent'] === null || isset($done[$folder['parent']])) {
                    $done[$folder['id']] = true;
                    $order[] = $index;
                    $progress = true;
                }
            }
            if (! $progress) {
                return null;
            }
        }

        return $order;
    }
}
