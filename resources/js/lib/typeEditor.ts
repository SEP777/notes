/**
 * Editing note type definitions in the browser (own types, the admin's
 * system types and extra fields). The server (App\Support\CustomTypes)
 * makes keys for new fields and keeps the keys of existing ones.
 */

/** A field as the server stores it. */
export type TypeField = {
    label: string;
    kind: string;
    options?: string[];
};

/** A field in the form; key is empty for new fields. Options as typed. */
export type DraftField = {
    key: string;
    label: string;
    kind: string;
    options: string;
};

/** What the forms send for each field. */
export type FieldPayload = {
    key: string | null;
    label: string;
    kind: string;
    options: string[];
};

export const MAX_FIELDS = 30;

export const hasOptions = (kind: string) =>
    kind === 'choice' || kind === 'choices';

export const newField = (): DraftField => ({
    key: '',
    label: '',
    kind: 'text',
    options: '',
});

export const toDrafts = (fields: Record<string, TypeField>): DraftField[] =>
    Object.entries(fields).map(([key, f]) => ({
        key,
        label: f.label,
        kind: f.kind,
        options: (f.options ?? []).join(', '),
    }));

export const toPayload = (drafts: DraftField[]): FieldPayload[] =>
    drafts.map((f) => ({
        key: f.key || null,
        label: f.label,
        kind: f.kind,
        options: hasOptions(f.kind)
            ? f.options
                  .split(',')
                  .map((o) => o.trim())
                  .filter(Boolean)
            : [],
    }));

/** "Zutaten, Küche, Vegetarisch" – for lists of types. */
export const fieldNames = (fields: Record<string, TypeField>) =>
    Object.values(fields)
        .map((f) => f.label)
        .join(', ');
