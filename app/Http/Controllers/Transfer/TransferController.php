<?php

namespace App\Http\Controllers\Transfer;

use App\Actions\Transfer\ExportNotes;
use App\Actions\Transfer\ImportNotes;
use App\Http\Controllers\Controller;
use App\Models\Folder;
use App\Models\Note;
use App\Support\NoteMarkdown;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransferController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('transfer/Index', [
            'counts' => [
                'folders' => $user->folders()->count(),
                'notes' => $user->notes()->count(),
                'boards' => $user->boards()->count(),
            ],
            'target' => $request->integer('folder') ?: null,
        ]);
    }

    /** Download as JSON: everything, or ?folder= one folder with its subfolders. */
    public function export(Request $request, ExportNotes $export): StreamedResponse
    {
        $folder = null;
        if ($request->filled('folder')) {
            $folder = Folder::query()->findOrFail($request->integer('folder'));
            Gate::authorize('view', $folder);
        }

        $data = $export->handle($request->user(), $folder);
        $name = 'notizen-'.($folder ? Str::slug($folder->name).'-' : '').now()->format('Y-m-d').'.json';

        return response()->streamDownload(
            function () use ($data) {
                echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            },
            $name,
            ['Content-Type' => 'application/json; charset=utf-8'],
        );
    }

    /** One note as Markdown, plain text or JSON (sep7-notes, importable). */
    public function note(Note $note, string $format, ExportNotes $export): StreamedResponse
    {
        Gate::authorize('view', $note);

        [$content, $type] = match ($format) {
            'md' => [NoteMarkdown::file($note), 'text/markdown'],
            'txt' => [implode("\n\n", array_filter([$note->custom_title, $note->properties_text, $note->body_text], fn ($part) => $part !== null && $part !== '')), 'text/plain'],
            default => [
                json_encode($export->note($note), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'application/json',
            ],
        };
        $name = (Str::slug($note->title) ?: 'notiz').'.'.$format;

        return response()->streamDownload(
            function () use ($content) {
                echo $content;
            },
            $name,
            ['Content-Type' => "{$type}; charset=utf-8"],
        );
    }

    public function import(Request $request, ImportNotes $import): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'folder_id' => ['nullable', 'integer', Rule::exists('folders', 'id')->where('user_id', $request->user()->id)],
        ], [], ['file' => 'Datei', 'folder_id' => 'Zielordner']);

        try {
            $data = json_decode((string) $request->file('file')?->get(), true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw ValidationException::withMessages(['file' => 'Die Datei ist keine gültige Notes-Exportdatei (kein JSON).']);
        }
        if (! is_array($data)) {
            throw ValidationException::withMessages(['file' => 'Die Datei ist keine gültige Notes-Exportdatei.']);
        }

        $target = $request->filled('folder_id') ? Folder::query()->find($request->integer('folder_id')) : null;
        $result = $import->handle($request->user(), $data, $target);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf(
                'Importiert: %d Ordner, %d %s, %d %s.',
                $result['folders'],
                $result['notes'], $result['notes'] === 1 ? 'Notiz' : 'Notizen',
                $result['boards'], $result['boards'] === 1 ? 'Pinwand' : 'Pinwände',
            ).($result['skipped'] !== []
                ? ' Übersprungen (Erweiterung nicht eingeschaltet): '.implode(', ', $result['skipped']).'.'
                : ''),
        ]);

        return $target ? to_route('folders.show', $target) : to_route('notes.index');
    }
}
