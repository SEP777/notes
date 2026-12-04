<?php

namespace App\Support;

use App\Models\Note;
use Illuminate\Support\Str;

/**
 * Markdown blocks in notes (`<pre data-markdown="1">`): their text is the
 * Markdown source, rendered with CommonMark + GitHub extras (tables, task
 * lists, strikethrough). Raw HTML in the source is escaped and unsafe links
 * (javascript: …) are dropped, so the output is safe to show.
 */
final class NoteMarkdown
{
    /** The note body with every Markdown block rendered (for display). */
    public static function expand(string $body): string
    {
        return (string) preg_replace_callback(
            '#<pre data-markdown="1">(.*?)</pre>#s',
            fn (array $m) => '<div class="note-markdown" data-markdown-view>'.self::render($m[1]).'</div>',
            $body,
        );
    }

    /** Render the stored (escaped) source of one block. */
    public static function render(string $block): string
    {
        // Keep the targets of note links: [Titel](note:ID) while rendering.
        $source = (string) preg_replace('#<a data-note="(\d+)">(.*?)</a>#s', '[$2](note:$1)', $block);
        $source = html_entity_decode($source, ENT_QUOTES | ENT_HTML5, 'UTF-8');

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
        $source = NoteHtml::toMarkdown($note->body, fences: false);
        // Typed notes: their properties as a list above the text.
        if ($note->properties_text !== null) {
            $list = '- '.str_replace("\n", "\n- ", $note->properties_text);
            $source = $source === '' ? $list : "{$list}\n\n{$source}";
        }
        if ($note->custom_title === null) {
            return $source;
        }

        return "# {$note->custom_title}\n\n{$source}";
    }
}
