import type { SharedFolder } from '@/types';

export type FolderNode = SharedFolder & { children: FolderNode[] };

export function buildFolderTree(folders: SharedFolder[]): FolderNode[] {
    const nodes = new Map<number, FolderNode>();
    folders.forEach((f) => nodes.set(f.id, { ...f, children: [] }));

    const roots: FolderNode[] = [];
    nodes.forEach((node) => {
        const parent = node.parent_id ? nodes.get(node.parent_id) : undefined;
        (parent ? parent.children : roots).push(node);
    });

    const sort = (list: FolderNode[]) => {
        list.sort((a, b) => a.name.localeCompare(b.name, 'de'));
        list.forEach((n) => sort(n.children));
    };
    sort(roots);

    return roots;
}

/** Depth-first list with indentation level, e.g. for pickers. */
export function flattenFolderTree(
    nodes: FolderNode[],
    depth = 0,
): Array<FolderNode & { depth: number }> {
    return nodes.flatMap((node) => [
        { ...node, depth },
        ...flattenFolderTree(node.children, depth + 1),
    ]);
}

/** Ids of the folder and everything below it. */
export function descendantIds(
    folders: SharedFolder[],
    id: number,
): Set<number> {
    const ids = new Set<number>([id]);
    let grew = true;
    while (grew) {
        grew = false;
        for (const f of folders) {
            if (
                f.parent_id !== null &&
                ids.has(f.parent_id) &&
                !ids.has(f.id)
            ) {
                ids.add(f.id);
                grew = true;
            }
        }
    }

    return ids;
}

/** Drop targets a dragged folder must avoid: itself, its subtree, its current place. */
export function folderDropBlockers(
    folders: SharedFolder[],
    id: number,
    parentId: number | null,
): Array<number | 'root'> {
    return [...descendantIds(folders, id), parentId ?? 'root'];
}
