<?php

namespace App\Http\Controllers\Notes;

use App\Actions\Notes\StoreAttachment;
use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Note;
use App\Support\FilePreview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Files in notes: upload into a note (checks in StoreAttachment), serve to
 * the owner only, preview. Images and PDFs are shown inline, the rest
 * downloads.
 */
class AttachmentController extends Controller
{
    public function store(Request $request, Note $note, StoreAttachment $store): JsonResponse
    {
        Gate::authorize('update', $note);
        $request->validate([
            'file' => ['required', 'file', 'max:'.Attachment::MAX_KB, 'extensions:'.implode(',', array_keys(Attachment::KINDS))],
        ], [
            'file.extensions' => StoreAttachment::KINDS_MESSAGE,
            'file.max' => 'Die Datei ist zu groß (höchstens 20 MB).',
        ], ['file' => 'Datei']);

        $upload = $request->file('file');
        $attachment = $store->handle($request->user(), $note, $upload->getClientOriginalName(), $upload->getRealPath());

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
