export type FolderRef = {
    id: number;
    name: string;
};

export type FolderSummary = FolderRef & {
    notes_count: number;
};

export type SharedFolder = FolderSummary & {
    parent_id: number | null;
};

export type CurrentFolder = FolderRef & {
    parent_id: number | null;
};

export type NoteListItem = {
    id: number;
    title: string;
    excerpt: string;
    pinned: boolean;
    folder_id: number | null;
    updated_at: string | null;
};

export type NoteDetail = {
    id: number;
    body: string;
    /** Own title; null = the first line is shown as title. */
    title: string | null;
    pinned: boolean;
    folder_id: number | null;
    created_at: string | null;
    updated_at: string | null;
};
