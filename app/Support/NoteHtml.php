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
 * (`<figure data-file="ID" data-name="Name"></figure>`, see Attachment) and
 * Markdown blocks (`<pre data-markdown="1">Quelltext</pre>`: escaped source,
 * only note links inside, rendered by NoteMarkdown).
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

            // Markdown block: its source as text (lines kept), note links inside.
            if ($tag === 'pre' && $child->hasAttribute('data-markdown')) {
                $this->flush();
                $this->paragraphs[] = '<pre data-markdown="1">'.self::source($child).'</pre>';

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

    /** Escaped text of a Markdown block; only note links stay elements. */
    private static function source(DOMNode $node): string
    {
        $html = '';
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement && strtolower($child->tagName) === 'a' && preg_match('/^\d{1,12}$/', $child->getAttribute('data-note')) === 1) {
                $text = trim(str_replace(["\r", "\n"], ' ', $child->textContent));
                $html .= $text === '' ? '' : '<a data-note="'.$child->getAttribute('data-note').'">'.htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8').'</a>';
            } elseif ($child instanceof DOMElement && strtolower($child->tagName) === 'br') {
                $html .= "\n";
            } elseif ($child instanceof DOMElement) {
                $html .= self::source($child);
            } else {
                $html .= htmlspecialchars(str_replace(["\r\n", "\r"], "\n", $child->textContent), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }

        return $html;
    }

    /** A Markdown block with this source ([[Titel]] is linked when saved). */
    public static function markdownBlock(string $source): string
    {
        return '<pre data-markdown="1">'.htmlspecialchars(str_replace(["\r\n", "\r"], "\n", $source), ENT_QUOTES | ENT_HTML5, 'UTF-8').'</pre>';
    }

    /**
     * Note HTML as one Markdown block (old "ganze Notiz als Markdown"):
     * lines become source lines, note links stay links.
     */
    public static function asMarkdownBlock(string $html): string
    {
        $links = [];
        $html = (string) preg_replace_callback('#<a data-note="\d+">.*?</a>#s', function (array $m) use (&$links) {
            $links[] = $m[0];

            return "\u{E000}".(count($links) - 1)."\u{E001}";
        }, $html);
        $block = self::markdownBlock(self::toMarkdown($html, fences: false));

        return (string) preg_replace_callback("/\u{E000}(\d+)\u{E001}/u", fn (array $m) => $links[(int) $m[1]], $block);
    }

    /** Markdown blocks as single lines ("<p>…</p>"), for the text helpers. */
    private static function blockLines(string $html, bool $fences): string
    {
        return (string) preg_replace_callback('#<pre data-markdown="1">(.*?)</pre>#s', function (array $m) use ($fences) {
            $lines = explode("\n", $m[1]);
            if ($fences) {
                $lines = [':::markdown', ...$lines, ':::'];
            }

            return '<p>'.implode('</p><p>', $lines).'</p>';
        }, $html);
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

        // ":::markdown" … ":::" is a Markdown block (see toMarkdown).
        $html = '';
        $block = null;
        foreach ($lines as $line) {
            if ($block === null && preg_match('/^\s*:::\s*markdown\s*$/iu', $line) === 1) {
                $block = [];
            } elseif ($block !== null && trim($line) === ':::') {
                $html .= self::markdownBlock(implode("\n", $block));
                $block = null;
            } elseif ($block !== null) {
                $block[] = $line;
            } else {
                $html .= self::markdownLine($line);
            }
        }
        if ($block !== null) {
            $html .= self::markdownBlock(implode("\n", $block));
        }

        return self::sanitize($html);
    }

    /** One line of Claude's text as a paragraph (see fromMarkdown). */
    private static function markdownLine(string $line): string
    {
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
    }

    /** Plain text for titles, excerpts and search: one line per paragraph. */
    public static function toPlainText(string $html): string
    {
        if ($html === '') {
            return '';
        }

        // Files count as a line with their name (found by search).
        $html = self::blockLines($html, false);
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
     * Markdown blocks between ":::markdown" and ":::" (without fences: just
     * their source, e.g. for a .md file).
     */
    public static function toMarkdown(string $html, bool $fences = true): string
    {
        if ($html === '') {
            return '';
        }

        $html = self::blockLines($html, $fences);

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
