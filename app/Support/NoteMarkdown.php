<?php

namespace App\Support;

use App\Models\Note;
use Illuminate\Support\Str;

/**
 * Notes shown "als Markdown": the text the person (or Claude) wrote is the
 * Markdown source, rendered with CommonMark + GitHub extras (tables, task
 * lists, strikethrough). Raw HTML in the source is escaped and unsafe links
 * (javascript: …) are dropped, so the output is safe to show.
 */
final class NoteMarkdown
{
    /** The Markdown source: one line per line, [[Titel]] for note links. */
    public static function source(Note $note): string
    {
        return NoteHtml::toMarkdown($note->body);
    }

    public static function render(Note $note): string
    {
        // Keep the targets of note links: [Titel](note:ID) while rendering.
        $html = (string) preg_replace('#<a data-note="(\d+)">(.*?)</a>#s', '[$2](note:$1)', $note->body);
        $source = NoteHtml::toMarkdown($html);

        $rendered = (string) Str::markdown($source, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);

        $rendered = (string) preg_replace_callback(
            '#<a href="note:(\d+)">#',
            fn (array $m) => '<a href="'.e(route('notes.show', (int) $m[1], false)).'" data-note="'.$m[1].'">',
            $rendered,
        );

        // Files ("📎 [Datei 12: Name]") become links; access is checked when opened.
        return (string) preg_replace_callback(
            '#📎 \[Datei (\d+): ([^\]<]*)\]#u',
            fn (array $m) => '<a href="'.e(route('attachments.show', (int) $m[1], false)).'" target="_blank" rel="noopener" data-file="'.$m[1].'">📎 '.$m[2].'</a>',
            $rendered,
        );
    }

    /** What a single-note export as .md contains. */
    public static function file(Note $note): string
    {
        $source = self::source($note);
        // Typed notes: their properties as a list above the text.
        if ($note->properties_text !== null) {
            $list = '- '.str_replace("\n", "\n- ", $note->properties_text);
            $source = $source === '' ? $list : "{$list}\n\n{$source}";
        }
        if ($note->markdown || $note->custom_title === null) {
            return $source;
        }

        return "# {$note->custom_title}\n\n{$source}";
    }
}
