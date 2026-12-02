<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Note text is stored as a small, fixed subset of HTML: paragraphs, line
 * breaks, checklist lines (`<p data-check="0|1">`), the marks bold, italic,
 * underline, strike, links to other
 * notes (`<a data-note="ID">Titel</a>`, nothing else on them – see
 * NoteLinks) and attached files as their own block
 * (`<figure data-file="ID" data-name="Name"></figure>`, see Attachment).
 * Access to a file is always checked when it is served, never here. Everything else is dropped (tags unwrapped, attributes
 * removed), so stored HTML is always safe to render.
 */
class NoteHtml
{
    /** Allowed inline marks; browser synonyms are mapped onto them. */
    private const MARKS = [
        'strong' => 'strong', 'b' => 'strong',
        'em' => 'em', 'i' => 'em',
        'u' => 'u',
        's' => 's', 'strike' => 's', 'del' => 's',
    ];

    /** Elements that start a new paragraph when found in pasted HTML. */
    private const BLOCKS = ['p', 'div', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'tr'];

    /**
     * Clean HTML from the editor. Input without any tag is taken as plain
     * text (one paragraph per line).
     */
    public static function sanitize(string $input): string
    {
        if ($input === '') {
            return '';
        }

        if (! str_contains($input, '<')) {
            return self::fromPlainText($input);
        }

        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><body>'.$input.'</body>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $dom->getElementsByTagName('body')->item(0);
        if ($body === null) {
            return '';
        }

        $cleaner = new self;
        $cleaner->walk($body, []);
        $cleaner->flush();

        return implode('', $cleaner->paragraphs);
    }

    /** @var list<string> Finished paragraphs. */
    private array $paragraphs = [];

    /** HTML of the paragraph being built. */
    private string $current = '';

    /** Whether a paragraph is open (also when it is still empty). */
    private bool $open = false;

    /** Checklist state of the open paragraph: "0", "1" or null. */
    private ?string $check = null;

    /** @param  list<string>  $marks  Marks around the current node. */
    private function walk(DOMNode $node, array $marks): void
    {
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                $text = str_replace(["\r\n", "\r", "\n"], ' ', $child->textContent);
                // Formatting whitespace between blocks is not content.
                if ($text === '' || (! $this->open && trim($text) === '')) {
                    continue;
                }
                $this->open = true;
                $this->current .= self::wrap(htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $marks);

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, ['script', 'style', 'template', 'iframe', 'object', 'svg', 'math', 'head', 'title'], true)) {
                continue;
            }

            if ($tag === 'br') {
                $this->open = true;
                $this->current .= '<br>';

                continue;
            }

            // Attached file: a block of its own, only id and name survive.
            if ($tag === 'figure') {
                $id = $child->getAttribute('data-file');
                if (preg_match('/^\d{1,12}$/', $id) === 1) {
                    $this->flush();
                    $this->paragraphs[] = self::figure((int) $id, $child->getAttribute('data-name'));
                }

                continue;
            }

            if (in_array($tag, self::BLOCKS, true)) {
                $this->flush();
                $this->open = true;
                $check = $child->getAttribute('data-check');
                $this->check = $tag === 'p' && in_array($check, ['0', '1'], true) ? $check : null;
                $this->walk($child, $marks);
                $this->flush();

                continue;
            }

            // Link to another note: only the numeric id survives, text only.
            if ($tag === 'a' && preg_match('/^\d{1,12}$/', $child->getAttribute('data-note')) === 1) {
                $text = trim(str_replace(["\r\n", "\r", "\n"], ' ', $child->textContent));
                if ($text !== '') {
                    $this->open = true;
                    $this->current .= self::wrap(
                        '<a data-note="'.$child->getAttribute('data-note').'">'.htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8').'</a>',
                        $marks,
                    );
                }

                continue;
            }

            $mark = self::MARKS[$tag] ?? null;
            $this->walk($child, $mark !== null && ! in_array($mark, $marks, true) ? [...$marks, $mark] : $marks);
        }
    }

    private function flush(): void
    {
        if ($this->open) {
            $this->paragraphs[] = ($this->check !== null ? '<p data-check="'.$this->check.'">' : '<p>').$this->current.'</p>';
        }
        $this->current = '';
        $this->open = false;
        $this->check = null;
    }

    /** The block for an attached file. */
    public static function figure(int $id, string $name): string
    {
        $name = mb_substr(trim(str_replace(["\r", "\n"], ' ', $name)), 0, 200);

        return '<figure data-file="'.$id.'" data-name="'.htmlspecialchars($name, ENT_QUOTES | ENT_HTML5, 'UTF-8').'"></figure>';
    }

    /** Plain text (e.g. notes from before formatting existed) as paragraphs. */
    public static function fromPlainText(string $text): string
    {
        $lines = preg_split('/\R/u', $text) ?: [];

        return implode('', array_map(
            fn (string $line): string => '<p>'.htmlspecialchars($line, ENT_QUOTES | ENT_HTML5, 'UTF-8').'</p>',
            $lines,
        ));
    }

    /**
     * Text from Claude: one line per line, with the Markdown that toMarkdown()
     * produces (**fett**, *kursiv*, ~~durchgestrichen~~) plus <u>unterstrichen</u>.
     * Headings ("# Titel") become bold lines. Everything else stays plain text.
     */
    public static function fromMarkdown(string $text): string
    {
        $lines = preg_split('/\R/u', $text) ?: [];

        return self::sanitize(implode('', array_map(function (string $line): string {
            // "📎 [Datei 12: Rechnung.pdf]": an attached file (see toMarkdown).
            if (preg_match('/^\s*📎\s*\[Datei (\d{1,12}): (.*)\]\s*$/u', $line, $m) === 1) {
                return self::figure((int) $m[1], $m[2]);
            }
            // "- [ ] …" / "- [x] …": checklist lines.
            $check = null;
            if (preg_match('/^\s*[-*]\s+\[([ xX])\]\s?(.*)$/u', $line, $m) === 1) {
                $check = $m[1] === ' ' ? '0' : '1';
                $line = $m[2];
            }
            $line = (string) preg_replace('/^\s{0,3}#{1,6}\s+(.+)$/u', '**$1**', $line);
            $html = htmlspecialchars($line, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $html = (string) preg_replace(
                ['/\*\*(?=\S)(.+?)(?<=\S)\*\*/u', '/~~(?=\S)(.+?)(?<=\S)~~/u', '/(?<![\*\w])\*(?=[^\s\*])(.+?)(?<=[^\s\*])\*(?![\*\w])/u', '/&lt;u&gt;(.+?)&lt;\/u&gt;/u'],
                ['<strong>$1</strong>', '<s>$1</s>', '<em>$1</em>', '<u>$1</u>'],
                $html,
            );

            return ($check !== null ? '<p data-check="'.$check.'">' : '<p>').$html.'</p>';
        }, $lines)));
    }

    /** Plain text for titles, excerpts and search: one line per paragraph. */
    public static function toPlainText(string $html): string
    {
        if ($html === '') {
            return '';
        }

        // Files count as a line with their name (found by search).
        $text = preg_replace(
            ['#<figure data-file="\d+" data-name="([^"]*)"></figure>#', '#<br\s*/?>#i', '#</p>\s*<p[^>]*>#i'],
            ['<p>📎 $1</p>', "\n", "\n"],
            $html,
        ) ?? $html;
        $text = preg_replace('#</p>\s*<p[^>]*>#i', "\n", $text) ?? $text;

        return html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * The note as Markdown for Claude: **fett**, *kursiv*, ~~durchgestrichen~~
     * (unterstrichen has no Markdown, it stays plain), one line per line.
     */
    public static function toMarkdown(string $html): string
    {
        if ($html === '') {
            return '';
        }

        // Files: "📎 [Datei 12: Name]" – fromMarkdown() turns it back into the block.
        $html = preg_replace('#<figure data-file="(\d+)" data-name="([^"]*)"></figure>#', '<p>📎 [Datei $1: $2]</p>', $html) ?? $html;
        $text = preg_replace(
            ['#<a data-note="\d+">(.*?)</a>#s', '#<p data-check="0">#', '#<p data-check="1">#', '#<br\s*/?>#i', '#</p>\s*<p[^>]*>#i', '#</?strong>#i', '#</?em>#i', '#</?s>#i'],
            ['[[$1]]', '<p>- [ ] ', '<p>- [x] ', "  \n", "\n", '**', '*', '~~'],
            $html,
        ) ?? $html;

        return html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /** @param  list<string>  $marks */
    private static function wrap(string $html, array $marks): string
    {
        foreach (array_reverse($marks) as $mark) {
            $html = "<{$mark}>{$html}</{$mark}>";
        }

        return $html;
    }
}
