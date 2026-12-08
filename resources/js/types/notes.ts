export type FolderRef = {
    id: number;
    name: string;
};

export type FolderSummary = FolderRef & {
    color: string | null;
    notes_count: number;
    pinned?: boolean;
};

export type SharedFolder = FolderSummary & {
    parent_id: number | null;
};

export type CurrentFolder = FolderRef & {
    color: string | null;
    parent_id: number | null;
    /** New notes in this folder start with its template. */
    has_template?: boolean;
    pinned?: boolean;
};

/** Shared prop `pinned`: listed under "Ordner" in the sidebar. */
export type SharedPinned = {
    folders: (FolderRef & { color: string | null })[];
    notes: { id: number; title: string; type: string | null }[];
};

/** Shared prop `recent`: last opened notes/pinboards on this device ("Zuletzt"). */
export type SharedRecent = {
    kind: 'note' | 'board';
    id: number;
    title: string;
    type: string | null;
}[];

export type NoteListItem = {
    id: number;
    title: string;
    excerpt: string;
    pinned: boolean;
    type?: string | null;
    type_label?: string | null;
    folder_id: number | null;
    updated_at: string | null;
};

export type NoteDetail = {
    id: number;
    body: string;
    /** Own title; null = the first line is shown as title. */
    title: string | null;
    pinned: boolean;
    /** Type (person, event, email) and its properties, see App\Support\NoteTypes. */
    type: string | null;
    properties: Record<string, unknown>;
    folder_id: number | null;
    created_at: string | null;
    updated_at: string | null;
    /** Since when a secret read-aloud link exists (NoteReadLinkController), else null. */
    read_link_at: string | null;
};

/** A field of a note type (App\Support\NoteTypes). */
export type NoteTypeField = {
    label: string;
    kind:
        | 'text'
        | 'email'
        | 'date'
        | 'datetime'
        | 'bool'
        | 'choice'
        | 'choices'
        | 'list'
        | 'note'
        | 'notes';
    options?: string[];
    readonly?: boolean;
};

export type NoteTypeDefinition = {
    label: string;
    selectable: boolean;
    fields: Record<string, NoteTypeField>;
};
