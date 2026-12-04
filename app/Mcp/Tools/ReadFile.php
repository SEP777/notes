<?php

namespace App\Mcp\Tools;

use App\Models\Attachment;
use App\Models\User;
use App\Support\FilePreview;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/** Step 81: what is in a file of the user – text, table, PDF text, or the picture itself. */
#[Name('read-file')]
#[Description('Liest den Inhalt einer Datei aus einer Notiz (die ID steht in der Zeile „📎 [Datei 12: Name]“): Text-, Markdown-, Word-, PowerPoint- und OpenOffice-Dateien als Text, CSV/Excel als Tabelle (Tab-getrennt), PDFs als Text, Bilder als Bild zum Ansehen. Gescannte PDFs und alte Office-Formate (doc, xls, ppt, ods) haben keinen lesbaren Text.')]
#[IsReadOnly]
class ReadFile extends Tool
{
    /** Pictures larger than this (bytes) are scaled down before Claude gets them. */
    private const IMAGE_MAX = 3 * 1024 * 1024;

    /** Longest side of a scaled-down picture (pixels). */
    private const IMAGE_SIDE = 1600;

    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate(['id' => ['required', 'integer']]);

        /** @var User $user */
        $user = $request->user();
        $file = $user->attachments()->with('note:id,title')->find((int) $data['id']);
        if (! $file instanceof Attachment || ! is_file($file->absolutePath())) {
            return Response::error("Datei {$data['id']} gibt es nicht.");
        }
        $about = "Datei {$file->id}: {$file->name} (".self::size($file->size).')'
            .($file->note !== null ? " in Notiz {$file->note->id} „{$file->note->title}“" : '');

        if ($file->kind() === 'image') {
            $image = self::image($file);

            return $image === null
                ? Response::error("{$about} – das Bild ließ sich nicht lesen.")
                : Response::make([Response::text($about), Response::image($image[0], $image[1])]);
        }

        $text = FilePreview::content($file);

        return Response::text($text === null
            ? "{$about}\n\nKein lesbarer Text darin (z. B. eine gescannte PDF, ein altes Office-Format oder eine beschädigte Datei)."
            : "{$about}\n\n{$text}");
    }

    /**
     * The picture's bytes and type; big ones scaled down as JPEG (GD).
     *
     * @return array{0: string, 1: string}|null
     */
    private static function image(Attachment $file): ?array
    {
        $bytes = (string) file_get_contents($file->absolutePath());
        if (strlen($bytes) <= self::IMAGE_MAX) {
            return [$bytes, $file->mime];
        }
        $source = @imagecreatefromstring($bytes);
        if ($source === false) {
            return null;
        }
        $scale = min(1, self::IMAGE_SIDE / max(imagesx($source), imagesy($source)));
        $scaled = imagescale($source, max(1, (int) (imagesx($source) * $scale)), max(1, (int) (imagesy($source) * $scale)));
        if ($scaled === false) {
            return null;
        }
        ob_start();
        imagejpeg($scaled, null, 82);

        return [(string) ob_get_clean(), 'image/jpeg'];
    }

    private static function size(int $bytes): string
    {
        return $bytes >= 1048576 ? round($bytes / 1048576, 1).' MB' : max(1, (int) round($bytes / 1024)).' KB';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Datei-ID aus der Zeile „📎 [Datei ID: Name]“ einer Notiz.')->required(),
        ];
    }
}
