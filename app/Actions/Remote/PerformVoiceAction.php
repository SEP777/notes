<?php

namespace App\Actions\Remote;

use App\Actions\Folders\DeleteFolder;
use App\Actions\Folders\SaveFolder;
use App\Models\Board;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use App\Support\NoteHtml;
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
     * @return array{ok: bool, message: string, command: array{action: string, type: string|null, target_id: int|null, text: string|null}|null}
     */
    public function handle(User $user, array $input): array
    {
        $ownFolder = Rule::exists('folders', 'id')->where('user_id', $user->id);

        try {
            $data = Validator::make($input, [
                'kind' => ['required', 'string', 'in:create-note,create-folder,delete,rename,move'],
                'type' => ['required_if:kind,delete,rename,move', 'nullable', 'string', 'in:note,folder,board'],
                'id' => ['required_if:kind,delete,rename,move', 'nullable', 'integer'],
                'folder_id' => ['nullable', 'integer', $ownFolder],
                'parent_id' => ['nullable', 'integer', $ownFolder],
                'name' => ['required_if:kind,create-folder,rename', 'nullable', 'string', 'max:120'],
                'text' => ['nullable', 'string', 'max:20000'],
            ])->validate();
        } catch (ValidationException) {
            return $this->fail('Das konnte ich nicht ausführen.');
        }

        return match ($data['kind']) {
            'create-note' => $this->createNote($user, $data),
            'create-folder' => $this->createFolder($user, $data),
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
        $note = new Note([
            'folder_id' => $data['folder_id'] ?? null,
            'body' => NoteHtml::fromPlainText((string) ($data['text'] ?? '')),
        ]);
        $note->user_id = $user->id;
        $note->save();

        return $this->ok('Notiz angelegt.', ['action' => 'open', 'type' => 'note', 'target_id' => $note->id, 'text' => null]);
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

        return $this->ok("Ordner „{$folder->name}“ angelegt.", $this->changed('folder', $folder->id));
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
