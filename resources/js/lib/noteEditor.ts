import { Extension, Node, mergeAttributes } from '@tiptap/core';
import type { Editor, Extensions, JSONContent } from '@tiptap/core';
import { Placeholder } from '@tiptap/extensions';
import type { Node as PMNode } from '@tiptap/pm/model';
import { Plugin } from '@tiptap/pm/state';
import { Decoration, DecorationSet } from '@tiptap/pm/view';
import StarterKit from '@tiptap/starter-kit';
import { VueNodeViewRenderer } from '@tiptap/vue-3';
import FileBlockView from '@/components/notes/FileBlockView.vue';
import MarkdownBlockView from '@/components/notes/MarkdownBlockView.vue';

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
        ParagraphMarks,
        NoteLink,
        Checklist,
        FileBlock,
        MarkdownBlock,
    ];
}

declare module '@tiptap/core' {
    interface Commands<ReturnType> {
        checklist: {
            /** Lines in the selection become checklist items (or plain again). */
            toggleChecklist: () => ReturnType;
            /** Tick or untick the checklist item at the cursor. */
            toggleChecked: () => ReturnType;
        };
    }
}

/**
 * Checklists: a line stays a paragraph, with data-check="0" (open) or "1"
 * (done) – so lines, paragraphs and reordering keep working. The box is
 * drawn by CSS; tapping it (left edge of the line) ticks it.
 */
export const Checklist = Extension.create({
    name: 'checklist',
    priority: 1000,
    addGlobalAttributes() {
        return [
            {
                types: ['paragraph'],
                attributes: {
                    check: {
                        default: null,
                        keepOnSplit: false,
                        parseHTML: (el: HTMLElement) => {
                            const value = el.getAttribute('data-check');

                            return value === '1'
                                ? true
                                : value === '0'
                                  ? false
                                  : null;
                        },
                        renderHTML: (attrs: { check?: boolean | null }) =>
                            attrs.check === null || attrs.check === undefined
                                ? {}
                                : {
                                      'data-check': attrs.check ? '1' : '0',
                                      role: 'checkbox',
                                      'aria-checked': attrs.check
                                          ? 'true'
                                          : 'false',
                                  },
                    },
                },
            },
        ];
    },
    addCommands() {
        return {
            toggleChecklist:
                () =>
                ({ state, tr, dispatch }) => {
                    const { from, to } = state.selection;
                    const lines: Array<{ pos: number; node: PMNode }> = [];
                    state.doc.nodesBetween(from, to, (node, pos) => {
                        if (node.type.name === 'paragraph') {
                            lines.push({ pos, node });
                        }
                    });
                    const allChecklist = lines.every(
                        (l) => l.node.attrs.check !== null,
                    );
                    if (dispatch) {
                        for (const { pos, node } of lines) {
                            tr.setNodeMarkup(pos, undefined, {
                                ...node.attrs,
                                check: allChecklist
                                    ? null
                                    : (node.attrs.check ?? false),
                            });
                        }
                    }

                    return lines.length > 0;
                },
            toggleChecked:
                () =>
                ({ state, tr, dispatch }) => {
                    const { $from } = state.selection;
                    const node = $from.parent;
                    if (
                        node.type.name !== 'paragraph' ||
                        node.attrs.check === null
                    ) {
                        return false;
                    }
                    if (dispatch) {
                        tr.setNodeMarkup($from.before(), undefined, {
                            ...node.attrs,
                            check: !node.attrs.check,
                        });
                    }

                    return true;
                },
        };
    },
    addKeyboardShortcuts() {
        return {
            // Next item; Enter on an empty item ends the list.
            Enter: ({ editor }) => {
                const node = editor.state.selection.$from.parent;
                if (
                    node.type.name !== 'paragraph' ||
                    node.attrs.check === null
                ) {
                    return false;
                }
                if (node.textContent === '') {
                    return editor.commands.updateAttributes('paragraph', {
                        check: null,
                    });
                }

                return editor
                    .chain()
                    .splitBlock()
                    .updateAttributes('paragraph', { check: false })
                    .run();
            },
            // Backspace at the start of an item removes the box first.
            Backspace: ({ editor }) => {
                const { $from, empty } = editor.state.selection;
                const node = $from.parent;
                if (
                    !empty ||
                    $from.parentOffset !== 0 ||
                    node.attrs.check === null ||
                    node.attrs.check === undefined
                ) {
                    return false;
                }

                return editor.commands.updateAttributes('paragraph', {
                    check: null,
                });
            },
            'Mod-Enter': ({ editor }) => editor.commands.toggleChecked(),
            'Mod-Shift-9': ({ editor }) => editor.commands.toggleChecklist(),
        };
    },
    addProseMirrorPlugins() {
        return [
            new Plugin({
                props: {
                    // Tapping the box (left edge of the line) ticks it.
                    handleClickOn: (
                        view,
                        _pos,
                        node,
                        nodePos,
                        event,
                        direct,
                    ) => {
                        if (
                            !direct ||
                            node.type.name !== 'paragraph' ||
                            node.attrs.check === null
                        ) {
                            return false;
                        }
                        const dom = view.nodeDOM(nodePos) as HTMLElement | null;
                        if (
                            !dom ||
                            event.clientX - dom.getBoundingClientRect().left >
                                32
                        ) {
                            return false;
                        }
                        view.dispatch(
                            view.state.tr.setNodeMarkup(nodePos, undefined, {
                                ...node.attrs,
                                check: !node.attrs.check,
                            }),
                        );

                        return true;
                    },
                },
            }),
        ];
    },
});

/**
 * Link to another own note, typed as [[Titel]]: `<a data-note="ID">Titel</a>`
 * (server: App\Support\NoteLinks). It is one unit in the text (deleted as a
 * whole) and opens the note when tapped.
 */
export const NoteLink = Node.create({
    name: 'noteLink',
    group: 'inline',
    inline: true,
    atom: true,
    selectable: true,
    addAttributes() {
        return {
            id: {
                default: null,
                parseHTML: (el: HTMLElement) =>
                    Number(el.getAttribute('data-note')) || null,
                renderHTML: (attrs: { id: number | null }) => ({
                    'data-note': String(attrs.id),
                }),
            },
            title: {
                default: '',
                parseHTML: (el: HTMLElement) => el.textContent ?? '',
                renderHTML: () => ({}),
            },
        };
    },
    parseHTML() {
        return [{ tag: 'a[data-note]' }];
    },
    renderHTML({ node, HTMLAttributes }) {
        return ['a', mergeAttributes(HTMLAttributes), node.attrs.title];
    },
    renderText({ node }) {
        return node.attrs.title;
    },
});

/**
 * A file in the note: `<figure data-file="ID" data-name="Name"></figure>`
 * (server: App\Support\NoteHtml, App\Models\Attachment). A block of its
 * own, deleted as a whole; the preview is FileBlockView.
 */
export const FileBlock = Node.create({
    name: 'fileBlock',
    group: 'block',
    atom: true,
    selectable: true,
    draggable: true,
    addAttributes() {
        return {
            id: {
                default: null,
                parseHTML: (el: HTMLElement) =>
                    Number(el.getAttribute('data-file')) || null,
                renderHTML: (attrs: { id: number | null }) => ({
                    'data-file': String(attrs.id),
                }),
            },
            name: {
                default: '',
                parseHTML: (el: HTMLElement) =>
                    el.getAttribute('data-name') ?? '',
                renderHTML: (attrs: { name: string }) => ({
                    'data-name': attrs.name,
                }),
            },
        };
    },
    parseHTML() {
        return [{ tag: 'figure[data-file]' }];
    },
    renderHTML({ HTMLAttributes }) {
        return ['figure', mergeAttributes(HTMLAttributes)];
    },
    renderText({ node }) {
        return `📎 ${node.attrs.name}`;
    },
    addNodeView() {
        return VueNodeViewRenderer(FileBlockView);
    },
});

/** Source of a stored Markdown block: text, note links as [[Titel]]. */
function markdownSource(el: HTMLElement): string {
    return Array.from(el.childNodes)
        .map((child) =>
            child instanceof HTMLElement && child.matches('a[data-note]')
                ? `[[${child.textContent ?? ''}]]`
                : (child.textContent ?? ''),
        )
        .join('');
}

/**
 * Markdown block (`<pre data-markdown="1">Quelltext</pre>`): an atom with its
 * source as attribute, shown rendered by the server (MarkdownBlockView,
 * App\Support\NoteMarkdown), edited as plain text. [[Titel]] in the source
 * becomes a note link when saved.
 */
export const MarkdownBlock = Node.create({
    name: 'markdownBlock',
    group: 'block',
    atom: true,
    selectable: true,
    draggable: true,
    addAttributes() {
        return {
            source: {
                default: '',
                parseHTML: (el: HTMLElement) => markdownSource(el),
                renderHTML: () => ({}),
            },
        };
    },
    parseHTML() {
        return [{ tag: 'pre[data-markdown]', priority: 60 }];
    },
    renderHTML({ node }) {
        return ['pre', { 'data-markdown': '1' }, node.attrs.source as string];
    },
    renderText({ node }) {
        return node.attrs.source as string;
    },
    addNodeView() {
        return VueNodeViewRenderer(MarkdownBlockView);
    },
});

/*
 * What counts as a paragraph ("Absatz"): every Enter starts a new line
 * (a <p> in the editor), but only an empty line – Enter twice – ends a
 * paragraph. Several empty lines in a row are still one paragraph break;
 * the extra ones are just spacing. So a heading line stays with its text.
 */

const isBlankNode = (node: PMNode | JSONContent): boolean => {
    // An empty checklist item is an item, not an empty line.
    const check = (node.attrs as { check?: boolean | null } | undefined)?.check;
    if (check !== null && check !== undefined) {
        return false;
    }
    if ('textContent' in node && typeof node.textContent === 'string') {
        return node.textContent.trim() === '';
    }
    const json = node as JSONContent;

    return !(json.content ?? []).some(
        (child) => child.type === 'text' && (child.text ?? '').trim() !== '',
    );
};

/** Shows ¶ on the empty line that ends a paragraph. */
const ParagraphMarks = Extension.create({
    name: 'paragraphMarks',
    addProseMirrorPlugins() {
        return [
            new Plugin({
                props: {
                    decorations(state) {
                        const marks: Decoration[] = [];
                        let previousBlank = true;
                        state.doc.forEach((node, offset) => {
                            const blank = isBlankNode(node);
                            if (blank && !previousBlank) {
                                marks.push(
                                    Decoration.node(
                                        offset,
                                        offset + node.nodeSize,
                                        {
                                            class: 'paragraph-break',
                                        },
                                    ),
                                );
                            }
                            previousBlank = blank;
                        });

                        return DecorationSet.create(state.doc, marks);
                    },
                },
            }),
        ];
    },
});

export type ParagraphGroups = {
    /** Each paragraph: its lines (top-level blocks), never empty. */
    groups: JSONContent[][];
    /**
     * Empty lines around the paragraphs: gaps[0] before the first,
     * gaps[i] after paragraph i-1 (the last entry is trailing space).
     */
    gaps: JSONContent[][];
};

/** Splits the note's lines into paragraphs at empty lines. */
export function paragraphGroups(blocks: JSONContent[]): ParagraphGroups {
    const groups: JSONContent[][] = [];
    const gaps: JSONContent[][] = [[]];
    let inParagraph = false;
    for (const block of blocks) {
        if (isBlankNode(block)) {
            gaps[gaps.length - 1].push(block);
            inParagraph = false;
        } else if (inParagraph) {
            groups[groups.length - 1].push(block);
        } else {
            groups.push([block]);
            gaps.push([]);
            inParagraph = true;
        }
    }

    return { groups, gaps };
}

/**
 * Puts the paragraphs back together in a new order. The empty lines stay
 * where they were (spacing between slot 1 and 2 stays the same), so the
 * note keeps its look.
 */
export function joinParagraphs(
    order: JSONContent[][],
    gaps: JSONContent[][],
): JSONContent[] {
    const blocks: JSONContent[] = [...gaps[0]];
    order.forEach((group, i) => {
        blocks.push(...group);
        const gap = gaps[i + 1] ?? [];
        // Between two paragraphs there must be at least one empty line.
        blocks.push(
            ...(gap.length === 0 && i < order.length - 1
                ? [{ type: 'paragraph' }]
                : gap),
        );
    });

    return blocks;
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

    return { word, sentence, paragraph: paragraphAround(editor) };
}

/**
 * The paragraph around the cursor: all neighbouring non-empty lines up to
 * the next empty line in each direction. null on an empty line.
 */
function paragraphAround(editor: Editor): Range | null {
    const { doc, selection } = editor.state;
    const index = selection.$from.index(0);
    if (index >= doc.childCount || isBlankNode(doc.child(index))) {
        return null;
    }

    let first = index;
    let last = index;
    while (first > 0 && !isBlankNode(doc.child(first - 1))) {
        first--;
    }
    while (last < doc.childCount - 1 && !isBlankNode(doc.child(last + 1))) {
        last++;
    }

    let from = 0;
    let to = 0;
    doc.forEach((node, offset, i) => {
        if (i === first) {
            from = offset + 1;
        }
        if (i === last) {
            to = offset + node.nodeSize - 1;
        }
    });

    return { from, to };
}

/** Selected text as plain text ('' when nothing is selected). */
export function selectedText(editor: Editor): string {
    const { from, to } = editor.state.selection;

    return editor.state.doc.textBetween(from, to, '\n', '\n');
}
