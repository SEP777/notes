<?php

namespace App\Actions\Remote;

use App\Actions\Folders\DeleteFolder;
use App\Actions\Folders\SaveFolder;
use App\Models\Board;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use App\Support\NoteHtml;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Carries out a change that ParseVoiceCommand understood: create a note or
 * folder, delete, rename or move. Everything is checked again here – the
 * payload comes from the browser – and limited to the user's own data.
 */
class PerformVoiceAction
{
    public function __construct(
        private readonly SaveFolder $saveFolder,
        private readonly DeleteFolder $deleteFolder,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array{ok: bool, message: string, command: array{action: string, type: string|null, target_id: int|null, text: string|null}|null, subject?: array{type: string, id: int}}
     */
    public function handle(User $user, array $input): array
    {
        $ownFolder = Rule::exists('folders', 'id')->where('user_id', $user->id);

        try {
            $data = Validator::make($input, [
                'kind' => ['required', 'string', 'in:create-note,create-notes,create-folder,create-folders,delete,rename,move'],
                'type' => ['required_if:kind,delete,rename,move', 'nullable', 'string', 'in:note,folder,board'],
                'id' => ['required_if:kind,delete,rename,move', 'nullable', 'integer'],
                'folder_id' => ['nullable', 'integer', $ownFolder],
                'parent_id' => ['nullable', 'integer', $ownFolder],
                'name' => ['required_if:kind,create-folder,rename', 'nullable', 'string', 'max:120'],
                'text' => ['nullable', 'string', 'max:20000'],
                'title' => ['nullable', 'string', 'max:255'],
                'open' => ['nullable', 'boolean'],
                'titles' => ['required_if:kind,create-notes', 'array', 'max:20'],
                'titles.*' => ['string', 'max:255'],
                'names' => ['required_if:kind,create-folders', 'array', 'max:20'],
                'names.*' => ['string', 'max:120'],
            ])->validate();
        } catch (ValidationException) {
            return $this->fail('Das konnte ich nicht ausführen.');
        }

        return match ($data['kind']) {
            'create-note' => $this->createNote($user, $data),
            'create-notes' => $this->createNotes($user, $data),
            'create-folder' => $this->createFolder($user, $data),
            'create-folders' => $this->createFolders($user, $data),
            'delete' => $this->delete($user, $data),
            'rename' => $this->rename($user, $data),
            default => $this->move($user, $data),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{ok: bool, message: string, command: array{action: string, type: string|null, target_id: int|null, text: string|null}|null}
     */
    private function createNote(User $user, array $data): array
    {
        $text = (string) ($data['text'] ?? '');
        $note = $this->newNote($user, $data['folder_id'] ?? null, $text, $data['title'] ?? null);

        // A blank note opens for typing; one with content just gets created.
        $open = (bool) ($data['open'] ?? ($text === '' && ($data['title'] ?? null) === null));
        $result = $this->ok(
            $open ? 'Neue Notiz – los geht’s.' : 'Notiz „'.$note->title.'“ angelegt.',
            $open ? ['action' => 'open', 'type' => 'note', 'target_id' => $note->id, 'text' => null] : $this->changed('note', $note->id),
        );
        $result['subject'] = ['type' => 'note', 'id' => $note->id];

        return $result;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{ok: bool, message: string, command: array{action: string, type: string|null, target_id: int|null, text: string|null}|null, subject?: array{type: string, id: int}}
     */
    private function createNotes(User $user, array $data): array
    {
        $titles = array_values(array_filter(array_map(fn ($title) => trim((string) $title), (array) $data['titles']), fn ($title) => $title !== ''));
        if ($titles === []) {
            return $this->fail('Die Notizen brauchen Namen.');
        }

        $notes = DB::transaction(fn () => array_map(
            fn (string $title) => $this->newNote($user, $data['folder_id'] ?? null, '', $title),
            $titles,
        ));
        $last = end($notes);

        $result = $this->ok(count($notes).' Notizen angelegt.', $this->changed('note', $last->id));
        $result['subject'] = ['type' => 'note', 'id' => $last->id];

        return $result;
    }

    private function newNote(User $user, ?int $folderId, string $text, ?string $title): Note
    {
        $note = new Note([
            'folder_id' => $folderId,
            'custom_title' => $title,
            'body' => NoteHtml::fromPlainText($text),
        ]);
        $note->user_id = $user->id;
        $note->save();

        return $note;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{ok: bool, message: string, command: array{action: string, type: string|null, target_id: int|null, text: string|null}|null, subject?: array{type: string, id: int}}
     */
    private function createFolders(User $user, array $data): array
    {
        $names = array_values(array_filter(array_map(fn ($name) => trim((string) $name), (array) $data['names']), fn ($name) => $name !== ''));
        if ($names === []) {
            return $this->fail('Die Ordner brauchen Namen.');
        }

        $folders = DB::transaction(fn () => array_map(
            fn (string $name) => $this->saveFolder->handle($user, ['name' => $name, 'parent_id' => $data['parent_id'] ?? null]),
            $names,
        ));
        $last = end($folders);

        $result = $this->ok(count($folders).' Ordner angelegt.', $this->changed('folder', $last->id));
        $result['subject'] = ['type' => 'folder', 'id' => $last->id];

        return $result;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{ok: bool, message: string, command: array{action: string, type: string|null, target_id: int|null, text: string|null}|null}
     */
    private function createFolder(User $user, array $data): array
    {
        $name = trim((string) $data['name']);
        if ($name === '') {
            return $this->fail('Der Ordner braucht einen Namen.');
        }
        $folder = $this->saveFolder->handle($user, ['name' => $name, 'parent_id' => $data['parent_id'] ?? null]);

        $result = $this->ok("Ordner „{$folder->name}“ angelegt.", $this->changed('folder', $folder->id));
        $result['subject'] = ['type' => 'folder', 'id' => $folder->id];

        return $result;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{ok: bool, message: string, command: array{action: string, type: string|null, target_id: int|null, text: string|null}|null}
     */
    private function delete(User $user, array $data): array
    {
        $item = $this->find($user, (string) $data['type'], (int) $data['id']);
        if ($item === null) {
            return $this->fail('Das gibt es nicht (mehr).');
        }

        if ($item instanceof Folder) {
            $this->deleteFolder->handle($item);
            $message = "Ordner „{$item->name}“ gelöscht. Sein Inhalt ist eine Ebene nach oben gewandert.";
        } elseif ($item instanceof Board) {
            $item->delete();
            $message = "Pinwand „{$item->name}“ gelöscht. Die Notizen sind noch da.";
        } else {
            $item->delete();
            $message = 'Notiz „'.($item->title ?: 'Neue Notiz').'“ gelöscht.';
        }

        return $this->ok($message, $this->changed((string) $data['type'], (int) $data['id'], deleted: true));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{ok: bool, message: string, command: array{action: string, type: string|null, target_id: int|null, text: string|null}|null}
     */
    private function rename(User $user, array $data): array
    {
        $item = $this->find($user, (string) $data['type'], (int) $data['id']);
        $name = trim((string) $data['name']);
        if ($item === null || $name === '') {
            return $this->fail('Das konnte ich nicht umbenennen.');
        }

        if ($item instanceof Folder) {
            $this->saveFolder->handle($user, ['name' => $name, 'parent_id' => $item->parent_id], $item);
        } elseif ($item instanceof Board) {
            $item->update(['name' => $name]);
        } else {
            $item->custom_title = $name;
            $item->save();
        }

        return $this->ok("Umbenannt in „{$name}“.", $this->changed((string) $data['type'], (int) $data['id']));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{ok: bool, message: string, command: array{action: string, type: string|null, target_id: int|null, text: string|null}|null}
     */
    private function move(User $user, array $data): array
    {
        $item = $this->find($user, (string) $data['type'], (int) $data['id']);
        if ($item === null) {
            return $this->fail('Das gibt es nicht (mehr).');
        }
        $folderId = isset($data['folder_id']) ? (int) $data['folder_id'] : null;

        if ($item instanceof Folder) {
            try {
                $this->saveFolder->handle($user, ['name' => $item->name, 'parent_id' => $folderId], $item);
            } catch (ValidationException $exception) {
                return $this->fail((string) (collect($exception->errors())->flatten()->first() ?? 'Das geht nicht.'));
            }
        } else {
            $item->folder_id = $folderId;
            $item->save();
        }

        return $this->ok('Verschoben.', $this->changed((string) $data['type'], (int) $data['id']));
    }

    private function find(User $user, string $type, int $id): Note|Folder|Board|null
    {
        return match ($type) {
            'folder' => $user->folders()->find($id),
            'board' => $user->boards()->find($id),
            default => $user->notes()->find($id),
        };
    }

    /** @return array{action: string, type: string|null, target_id: int|null, text: string|null} */
    private function changed(string $type, int $id, bool $deleted = false): array
    {
        return ['action' => 'changed', 'type' => $type, 'target_id' => $id, 'text' => $deleted ? 'deleted' : null];
    }

    /**
     * @param  array{action: string, type: string|null, target_id: int|null, text: string|null}  $command
     * @return array{ok: bool, message: string, command: array{action: string, type: string|null, target_id: int|null, text: string|null}|null}
     */
    private function ok(string $message, array $command): array
    {
        return ['ok' => true, 'message' => $message, 'command' => $command];
    }

    /** @return array{ok: bool, message: string, command: null} */
    private function fail(string $message): array
    {
        return ['ok' => false, 'message' => $message, 'command' => null];
    }
}
