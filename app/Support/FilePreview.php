<?php

namespace App\Support;

use App\Models\Attachment;
use Smalot\PdfParser\Parser;
use Throwable;
use ZipArchive;

/**
 * Small previews of attached files, built without external programs:
 * tables (CSV, XLSX: the first rows of the first sheet) and text (DOCX,
 * PPTX, ODT, ODP, TXT, MD: the beginning). content() gives Claude the
 * whole readable text (much larger limits, PDF text via smalot/pdfparser).
 * Office files are zip archives
 * with XML inside; every read is size-limited (no zip bombs), XML is
 * parsed without network access.
 */
final class FilePreview
{
    private const ROWS = 30;

    private const COLS = 12;

    private const CELL = 120;

    private const TEXT = 4000;

    /** Largest XML part read from an office file (bytes). */
    private const PART = 8 * 1024 * 1024;

    /** Limits of content() for Claude: rows, columns, characters per cell, characters, slides. */
    private const FULL = [2000, 50, 2000, 100000, 500];

    /** Largest PDF whose text is read (bytes); parsing needs memory. */
    private const PDF_MAX = 15 * 1024 * 1024;

    /** @var array{positive-int, positive-int, positive-int, positive-int, positive-int} limits of the current call: rows, columns, cell, text, slides */
    private static array $limits = [self::ROWS, self::COLS, self::CELL, self::TEXT, 30];

    /** @return array{kind: 'table', rows: list<list<string>>}|array{kind: 'text', text: string}|null */
    public static function for(Attachment $file, bool $preview = true): ?array
    {
        $path = $file->absolutePath();
        if (! is_file($path)) {
            return null;
        }

        if ($preview) {
            self::$limits = [self::ROWS, self::COLS, self::CELL, self::TEXT, 30];
        }
        try {
            return match ($file->extension()) {
                'csv' => self::table(self::csv($path)),
                'xlsx' => self::table(self::xlsx($path)),
                'docx' => self::text(self::xmlText(self::part($path, 'word/document.xml'), '</w:p>')),
                'pptx' => self::text(self::pptx($path)),
                'odt', 'odp' => self::text(self::xmlText(self::part($path, 'content.xml'), '</text:p>')),
                'txt', 'md' => self::text((string) file_get_contents($path, false, null, 0, self::$limits[3] * 4)),
                default => null,
            };
        } catch (Throwable) {
            return null; // broken file: no preview, still downloadable
        }
    }

    /**
     * Everything readable in the file as plain text, for Claude: text and
     * slides, tables as tab-separated lines, the text of a PDF. Null: no
     * text in it (images, old Office formats, scanned PDFs, broken files).
     */
    public static function content(Attachment $file): ?string
    {
        $path = $file->absolutePath();
        if (! is_file($path)) {
            return null;
        }
        self::$limits = self::FULL;
        try {
            $text = match ($file->extension()) {
                'pdf' => filesize($path) <= self::PDF_MAX
                    ? self::text((new Parser)->parseFile($path)->getText())
                    : null,
                'txt', 'md' => self::text((string) file_get_contents($path, false, null, 0, self::FULL[3] * 4)),
                default => self::for($file, false),
            };
        } catch (Throwable) {
            $text = null;
        } finally {
            self::$limits = [self::ROWS, self::COLS, self::CELL, self::TEXT, 30];
        }
        if ($text === null) {
            return null;
        }

        return $text['kind'] === 'table'
            ? implode("\n", array_map(fn (array $row) => implode("\t", $row), $text['rows']))
            : $text['text'];
    }

    /**
     * @param  list<list<string>>  $rows
     * @return array{kind: 'table', rows: list<list<string>>}|null
     */
    private static function table(array $rows): ?array
    {
        return $rows === [] ? null : ['kind' => 'table', 'rows' => $rows];
    }

    /** @return array{kind: 'text', text: string}|null */
    private static function text(string $text): ?array
    {
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        $text = trim((string) preg_replace("/\n{3,}/", "\n\n", str_replace(["\r\n", "\r"], "\n", $text)));
        if ($text === '') {
            return null;
        }

        return ['kind' => 'text', 'text' => mb_strlen($text) > self::$limits[3] ? mb_substr($text, 0, self::$limits[3]).' …' : $text];
    }

    /** @return list<list<string>> */
    private static function csv(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return [];
        }
        $first = (string) fgets($handle);
        // German exports use ";", others ","; tabs happen too.
        $delimiter = collect([';', ',', "\t"])->sortByDesc(fn ($d) => substr_count($first, $d))->first();
        rewind($handle);
        $rows = [];
        while (count($rows) < self::$limits[0] && ($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $rows[] = self::cells(array_map(fn ($cell) => (string) $cell, $row));
        }
        fclose($handle);

        return $rows;
    }

    /** @return list<list<string>> */
    private static function xlsx(string $path): array
    {
        $strings = [];
        $shared = self::xml(self::part($path, 'xl/sharedStrings.xml'));
        foreach ($shared->si ?? [] as $si) {
            $strings[] = isset($si->t) ? (string) $si->t : implode('', array_map(fn ($r) => (string) $r->t, iterator_to_array($si->r, false)));
        }
        $sheet = self::xml(self::part($path, 'xl/worksheets/sheet1.xml'));
        $rows = [];
        foreach ($sheet->sheetData->row ?? [] as $row) {
            if (count($rows) >= self::$limits[0]) {
                break;
            }
            $cells = [];
            foreach ($row->c as $c) {
                // Column from the reference ("C7" → 2), so gaps stay gaps.
                $col = self::column((string) $c['r']);
                if ($col >= self::$limits[1]) {
                    continue;
                }
                $value = (string) $c->v;
                $cells[$col] = match ((string) $c['t']) {
                    's' => $strings[(int) $value] ?? '',
                    'inlineStr' => (string) $c->is->t,
                    'b' => $value === '1' ? 'WAHR' : 'FALSCH',
                    default => $value,
                };
            }
            if ($cells !== []) {
                $line = array_fill(0, max(array_keys($cells)) + 1, '');
                $rows[] = self::cells(array_replace($line, $cells));
            }
        }

        return $rows;
    }

    private static function pptx(string $path): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            return '';
        }
        $slides = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (preg_match('#^ppt/slides/slide(\d+)\.xml$#', $name, $m) === 1) {
                $slides[(int) $m[1]] = $name;
            }
        }
        ksort($slides);
        $out = [];
        foreach (array_slice($slides, 0, self::$limits[4], true) as $number => $name) {
            $xml = (string) $zip->getFromName($name, self::PART);
            preg_match_all('#<a:t>(.*?)</a:t>#s', $xml, $m);
            $text = trim(html_entity_decode(implode(' ', $m[1]), ENT_QUOTES | ENT_XML1, 'UTF-8'));
            if ($text !== '') {
                $out[] = "Folie {$number}: {$text}";
            }
        }
        $zip->close();

        return implode("\n\n", $out);
    }

    /** One part of an office (zip) file, at most PART bytes. */
    private static function part(string $path, string $name): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            return '';
        }
        $content = $zip->getFromName($name, self::PART);
        $zip->close();

        return is_string($content) ? $content : '';
    }

    /** Text of an XML document, one line per paragraph end tag. */
    private static function xmlText(string $xml, string $paragraphEnd): string
    {
        $xml = str_replace([$paragraphEnd, '<w:tab/>', '<w:br/>'], ["\n", "\t", "\n"], $xml);

        return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private static function xml(string $content): ?\SimpleXMLElement
    {
        if ($content === '') {
            return null;
        }
        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($content, \SimpleXMLElement::class, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $xml === false ? null : $xml;
    }

    /** "C7" → 2 (zero-based). */
    private static function column(string $reference): int
    {
        $letters = (string) preg_replace('/\d+/', '', strtoupper($reference));
        $n = 0;
        foreach (str_split($letters) as $letter) {
            $n = $n * 26 + (ord($letter) - 64);
        }

        return max(0, $n - 1);
    }

    /**
     * @param  array<int, string>  $cells
     * @return list<string>
     */
    private static function cells(array $cells): array
    {
        return array_map(
            fn (string $cell) => mb_strlen($cell) > self::$limits[2] ? mb_substr($cell, 0, self::$limits[2]).'…' : $cell,
            array_slice(array_values($cells), 0, self::$limits[1]),
        );
    }
}
