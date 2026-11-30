<?php

declare(strict_types=1);

use App\Support\NoteHtml;

it('keeps paragraphs, line breaks and the four marks', function () {
    $html = '<p>a <strong>b</strong> <em>c</em> <u>d</u> <s>e</s><br>f</p><p></p>';

    expect(NoteHtml::sanitize($html))->toBe($html);
});

it('maps browser synonyms and nests marks', function () {
    expect(NoteHtml::sanitize('<p><b>x <i>y</i></b> <del>z</del> <strike>w</strike></p>'))
        ->toBe('<p><strong>x </strong><strong><em>y</em></strong> <s>z</s> <s>w</s></p>');
});

it('drops attributes, scripts and unknown tags but keeps their text', function () {
    expect(NoteHtml::sanitize('<p class="a" style="b">x<span onclick="y">z</span></p><script>bad()</script><style>p{}</style>'))
        ->toBe('<p>xz</p>');
});

it('turns block elements from pasted HTML into paragraphs', function () {
    expect(NoteHtml::sanitize('<div>eins</div><ul><li>zwei</li><li>drei</li></ul>lose'))
        ->toBe('<p>eins</p><p>zwei</p><p>drei</p><p>lose</p>');
});

it('ignores whitespace between paragraphs', function () {
    expect(NoteHtml::sanitize("<p>a</p>\n  <p>b</p>\n"))->toBe('<p>a</p><p>b</p>');
});

it('escapes text', function () {
    expect(NoteHtml::sanitize('<p>&lt;b&gt; &amp; "x"</p>'))->toBe('<p>&lt;b&gt; &amp; &quot;x&quot;</p>');
});

it('takes input without tags as plain text, one paragraph per line', function () {
    expect(NoteHtml::sanitize("Titel\nZeile 2 & mehr\n"))->toBe('<p>Titel</p><p>Zeile 2 &amp; mehr</p><p></p>')
        ->and(NoteHtml::sanitize(''))->toBe('');
});

it('converts HTML to plain text with one line per paragraph', function () {
    expect(NoteHtml::toPlainText('<p>a <strong>b</strong></p><p></p><p>c<br>d &amp; e</p>'))->toBe("a b\n\nc\nd & e");
});
