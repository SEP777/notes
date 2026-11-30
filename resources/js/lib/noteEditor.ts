import type { Editor, Extensions } from '@tiptap/core';
import { Placeholder } from '@tiptap/extensions';
import StarterKit from '@tiptap/starter-kit';

/**
 * Editor setup for notes. Only paragraphs, line breaks and the marks bold,
 * italic, underline and strike exist – the same subset the server keeps
 * (App\Support\NoteHtml). Pasted headings, lists etc. become paragraphs.
 */
export function noteExtensions(placeholder: () => string): Extensions {
    return [
        StarterKit.configure({
            blockquote: false,
            bulletList: false,
            orderedList: false,
            listItem: false,
            listKeymap: false,
            code: false,
            codeBlock: false,
            heading: false,
            horizontalRule: false,
            link: false,
            trailingNode: false,
        }),
        Placeholder.configure({ placeholder }),
    ];
}

/** Plain text of the whole note, one line per paragraph. */
export function editorText(editor: Editor): string {
    return editor.state.doc.textBetween(
        0,
        editor.state.doc.content.size,
        '\n',
        '\n',
    );
}

export type Range = { from: number; to: number };

export type SmartRanges = {
    word: Range | null;
    sentence: Range | null;
    paragraph: Range | null;
};

const WORD_CHAR = /[\p{L}\p{N}_'’-]/u;
/** End of a sentence: . ! ? … (plus closing quotes/brackets) before a space, or a line break. */
const SENTENCE_END = /[.!?…]+["'“”„»«)\]]*(?=\s|$)|\n/gu;

/**
 * Word, sentence and paragraph around the cursor – null where there is
 * nothing to recognise (e.g. the cursor sits between two spaces).
 */
export function smartRanges(editor: Editor): SmartRanges {
    const { $from } = editor.state.selection;
    const block = $from.parent;

    if (!block.isTextblock) {
        return { word: null, sentence: null, paragraph: null };
    }

    const start = $from.start();
    // hardBreak counts as one character, so text offsets equal positions.
    const text = block.textBetween(0, block.content.size, undefined, '\n');
    const offset = $from.parentOffset;
    const at = (from: number, to: number): Range => ({
        from: start + from,
        to: start + to,
    });

    // Word: letters/digits touching the cursor.
    let wordFrom = offset;
    let wordTo = offset;
    while (wordFrom > 0 && WORD_CHAR.test(text[wordFrom - 1])) {
        wordFrom--;
    }
    while (wordTo < text.length && WORD_CHAR.test(text[wordTo])) {
        wordTo++;
    }
    const word = wordTo > wordFrom ? at(wordFrom, wordTo) : null;

    // Sentence: from the previous sentence end to the next one.
    let sentenceFrom = 0;
    let sentenceTo = text.length;
    for (const match of text.matchAll(SENTENCE_END)) {
        const index = match.index ?? 0;
        const end = index + match[0].length;
        if (end <= offset) {
            sentenceFrom = end;
        } else {
            sentenceTo = match[0] === '\n' ? index : end;
            break;
        }
    }
    while (sentenceFrom < sentenceTo && /\s/.test(text[sentenceFrom])) {
        sentenceFrom++;
    }
    while (sentenceTo > sentenceFrom && /\s/.test(text[sentenceTo - 1])) {
        sentenceTo--;
    }
    const sentenceText = text.slice(sentenceFrom, sentenceTo);
    const sentence = /[\p{L}\p{N}]/u.test(sentenceText)
        ? at(sentenceFrom, sentenceTo)
        : null;

    const paragraph = text.trim() !== '' ? at(0, text.length) : null;

    return { word, sentence, paragraph };
}

/** Selected text as plain text ('' when nothing is selected). */
export function selectedText(editor: Editor): string {
    const { from, to } = editor.state.selection;

    return editor.state.doc.textBetween(from, to, '\n', '\n');
}
