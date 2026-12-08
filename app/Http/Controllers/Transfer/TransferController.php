<?php

namespace App\Http\Controllers\Transfer;

use App\Actions\Transfer\ExportNotes;
use App\Actions\Transfer\ImportNotes;
use App\Actions\Transfer\NotesFormat;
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
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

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

    /**
     * Download everything, or ?folder= one folder with its subfolders: as
     * JSON, or as ZIP with notizen.json and the files if notes have some.
     */
    public function export(Request $request, ExportNotes $export): StreamedResponse|BinaryFileResponse
    {
        $folder = null;
        if ($request->filled('folder')) {
            $folder = Folder::query()->findOrFail($request->integer('folder'));
            Gate::authorize('view', $folder);
        }

        $data = $export->handle($request->user(), $folder);
        $name = 'notizen-'.($folder ? Str::slug($folder->name).'-' : '').now()->format('Y-m-d');

        $files = $export->attachments($request->user(), $data);
        if ($files->isNotEmpty()) {
            return response()->download($export->zip($data, $files), $name.'.zip', ['Content-Type' => 'application/zip'])
                ->deleteFileAfterSend();
        }
        $name .= '.json';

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
            // Fits the server's request limit (deploy/php-fpm: post_max_size 25M).
            'file' => ['required', 'file', 'max:24576'],
            'folder_id' => ['nullable', 'integer', Rule::exists('folders', 'id')->where('user_id', $request->user()->id)],
        ], [], ['file' => 'Datei', 'folder_id' => 'Zielordner']);

        $path = (string) $request->file('file')?->getRealPath();
        $zip = null;
        if (file_get_contents($path, false, null, 0, 4) === "PK\x03\x04") {
            $zip = new ZipArchive;
            $json = $zip->open($path, ZipArchive::RDONLY) === true ? $this->zipJson($zip) : null;
            if ($json === null) {
                throw ValidationException::withMessages(['file' => 'Die ZIP-Datei ist keine Notes-Exportdatei (notizen.json fehlt oder ist zu groß).']);
            }
        } else {
            $json = (string) file_get_contents($path);
        }

        try {
            $data = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw ValidationException::withMessages(['file' => 'Die Datei ist keine gültige Notes-Exportdatei (kein JSON).']);
        }
        if (! is_array($data)) {
            throw ValidationException::withMessages(['file' => 'Die Datei ist keine gültige Notes-Exportdatei.']);
        }

        $target = $request->filled('folder_id') ? Folder::query()->find($request->integer('folder_id')) : null;
        try {
            $result = $import->handle($request->user(), $data, $target, $zip);
        } finally {
            $zip?->close();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf(
                'Importiert: %d Ordner, %d %s, %d %s.',
                $result['folders'],
                $result['notes'], $result['notes'] === 1 ? 'Notiz' : 'Notizen',
                $result['boards'], $result['boards'] === 1 ? 'Pinwand' : 'Pinwände',
            ).($result['files'] > 0 ? " Dazu {$result['files']} ".($result['files'] === 1 ? 'Datei.' : 'Dateien.') : '')
            .($result['skipped'] !== []
                ? ' Übersprungen (Erweiterung nicht eingeschaltet): '.implode(', ', $result['skipped']).'.'
                : '')
            .($result['untyped'] !== []
                ? ' Ohne Typ übernommen (eigene Typen nicht erlaubt): '.implode(', ', $result['untyped']).'.'
                : ''),
        ]);

        return $target ? to_route('folders.show', $target) : to_route('notes.index');
    }

    /** The JSON of an export ZIP, read with a size limit (null: missing or too big). */
    private function zipJson(ZipArchive $zip): ?string
    {
        $limit = 50 * 1024 * 1024;
        $stat = $zip->statName(NotesFormat::ZIP_JSON);
        if ($stat === false || $stat['size'] > $limit) {
            return null;
        }
        $json = $zip->getFromName(NotesFormat::ZIP_JSON, $limit);

        return $json === false ? null : $json;
    }
}
