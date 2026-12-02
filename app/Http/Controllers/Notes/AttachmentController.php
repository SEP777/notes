<?php

namespace App\Http\Controllers\Notes;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Note;
use App\Support\FilePreview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Files in notes: upload into a note, serve to the owner only, preview.
 * The type is decided by the extension (allowlist) and checked against
 * the real content; images and PDFs are shown inline, the rest downloads.
 */
class AttachmentController extends Controller
{
    /** Real content types we accept per kind (finfo, not the browser). */
    private const MIMES = [
        'image' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
        'pdf' => ['application/pdf'],
    ];

    public function store(Request $request, Note $note): JsonResponse
    {
        Gate::authorize('update', $note);
        $request->validate([
            'file' => ['required', 'file', 'max:'.Attachment::MAX_KB, 'extensions:'.implode(',', array_keys(Attachment::KINDS))],
        ], [
            'file.extensions' => 'Diese Dateiart geht nicht. Erlaubt: Bilder (JPG, PNG, GIF, WebP), PDF, CSV, Excel, Word, PowerPoint, OpenOffice, Text.',
            'file.max' => 'Die Datei ist zu groß (höchstens 20 MB).',
        ], ['file' => 'Datei']);

        $upload = $request->file('file');
        $user = $request->user();
        $name = Str::limit(trim(str_replace(['/', '\\', "\0"], '-', $upload->getClientOriginalName())), 190, '') ?: 'datei';
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $kind = Attachment::KINDS[$extension] ?? 'file';
        // Type from the real content, never from the browser or the name.
        $mime = (string) ((new \finfo(FILEINFO_MIME_TYPE))->file($upload->getRealPath()) ?: 'application/octet-stream');
        // An "image" or "PDF" must really be one (it is shown inline).
        if (isset(self::MIMES[$kind]) && ! in_array($mime, self::MIMES[$kind], true)) {
            throw ValidationException::withMessages(['file' => 'Der Inhalt der Datei passt nicht zu ihrer Endung.']);
        }
        if ($user->attachments()->sum('size') + $upload->getSize() > Attachment::QUOTA) {
            throw ValidationException::withMessages(['file' => 'Dein Speicher für Dateien ist voll (500 MB). Lösche alte Dateien aus Notizen.']);
        }

        $attachment = new Attachment;
        $attachment->user_id = $user->id;
        $attachment->note_id = $note->id;
        $attachment->name = $name;
        $attachment->mime = $mime;
        $attachment->size = (int) $upload->getSize();
        $attachment->path = (string) $upload->storeAs("attachments/{$user->id}", Str::uuid().'.'.$extension, 'local');
        $attachment->save();

        return response()->json($this->info($attachment), 201);
    }

    /** The file itself: inline for images and PDF, otherwise as download. */
    public function show(Request $request, Attachment $attachment): BinaryFileResponse
    {
        Gate::authorize('view', $attachment);
        abort_unless(is_file($attachment->absolutePath()), 404);

        $inline = in_array($attachment->kind(), ['image', 'pdf'], true) && ! $request->boolean('download');
        $response = response()->file($attachment->absolutePath(), [
            'Content-Type' => $inline ? $attachment->mime : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ]);
        $response->setContentDisposition($inline ? 'inline' : 'attachment', $attachment->name, Str::ascii($attachment->name) ?: 'datei');
        if (! $inline || $attachment->kind() === 'image') {
            // Never run anything from a served file.
            $response->headers->set('Content-Security-Policy', "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
        }

        return $response;
    }

    /** Name, size, kind and – if possible – a preview (table or text). */
    public function preview(Attachment $attachment): JsonResponse
    {
        Gate::authorize('view', $attachment);

        return response()->json([...$this->info($attachment), 'preview' => FilePreview::for($attachment)]);
    }

    /** @return array<string, mixed> */
    private function info(Attachment $attachment): array
    {
        return [
            'id' => $attachment->id,
            'name' => $attachment->name,
            'mime' => $attachment->mime,
            'size' => $attachment->size,
            'kind' => $attachment->kind(),
            'url' => route('attachments.show', $attachment, false),
            'download_url' => route('attachments.show', ['attachment' => $attachment, 'download' => 1], false),
        ];
    }
}
