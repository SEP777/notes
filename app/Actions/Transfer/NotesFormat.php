<?php

namespace App\Actions\Transfer;

use App\Addons\Addons;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use App\Support\Registry;

/**
 * The export/import file format. Bump VERSION only with a new reader for
 * the old versions: files from earlier exports must stay importable.
 *
 * {
 *   "format": "sep7-notes", "version": 2, "exported_at": "…",
 *   "folders": [{"id": "f1", "parent": null, "name": "…", "color": "#rrggbb"|null,
 *                "template": "<p>…</p>"|null, "pinned": false}],
 *   "notes":   [{"id": "n1", "folder": "f1"|null, "title": "…"|null, "body": "<p>…</p>" or plain text,
 *                "pinned": false,
 *                "type": "person"|"event"|"email"|null, "properties": {…}|null, "created_at": "…", "updated_at": "…"}],
 *   "boards":  [{"id": "b1", "folder": "f1"|null, "name": "…", "galaxy": false,
 *                "cards": [{"note": "n1", "x": 0, "y": 0, "width": 280, "height": 220}],
 *                "links": [["n1", "n2"]]}],
 *   "files":   [{"id": "a12", "name": "Foto.jpg", "path": "dateien/12-Foto.jpg"}],
 *   "types":   [{"id": "u3", "label": "Rezept", "fields": {"zutaten": {"label": "Zutaten", "kind": "list"}}}]
 * }
 *
 * Files (version 8): an export with attached files is a ZIP with this JSON
 * as notizen.json and the files under their "path". "a12" stands for the
 * file block <figure data-file="12"> in the exported note bodies; the
 * importer stores each file anew (same checks as an upload) and points the
 * blocks to it. A JSON without the ZIP keeps the blocks as they are.
 *
 * Ids are only references inside the file; importing always creates new
 * records – except for the galaxy board ("galaxy": true): every account has
 * exactly one, so its cards and strings are added to the existing one.
 *
 * Versions: 1 = without "galaxy" (read as false), 2 = with "galaxy",
 * 3 = with folder "template" (missing = none), 4 = with note "markdown"
 * (missing = false), 5 = with note "type" and "properties" (see
 * App\Support\NoteTypes; references to notes as file ids "n12"),
 * 6 = with folder "pinned" (missing = false), 7 = with "addons": {"<id>":
 * …} – one block per addon, written and read by the addon itself
 * (register(); missing = none; blocks of addons the user has not switched
 * on are skipped and named), 8 = with "files" (missing = none, see above),
 * 9 = without note "markdown": Markdown is a block in the body
 * (`<pre data-markdown="1">`); older notes with "markdown": true are read
 * as one such block, 10 = with "types": own types the notes use (note
 * "type": "u3"). The importer reuses an own type with the same name and
 * fields, else creates one; if the account may not, the notes come
 * without type (missing = none), 11 = "types" also holds the admin's
 * system types ("s3"); the importer takes a system type opened to the
 * account with the same name and fields, else treats it like an own type.
 * Extra fields of built-in types ("x_…", Step 98) are plain properties: a
 * server without that extra field drops them.
 * Note bodies may contain links `<a data-note="ID">` with the exported note
 * ids; the importer points them to the new notes (others become text).
 */
final class NotesFormat
{
    public const NAME = 'sep7-notes';

    public const VERSION = 11;

    /** Versions the importer can read. */
    public const READABLE = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];

    /** Name of the JSON inside an export ZIP. */
    public const ZIP_JSON = 'notizen.json';

    /**
     * An addon's own block in the file. $export(User $user, ?Folder $root,
     * array<int, string> $noteRefs): mixed – the data as JSON-able value
     * (null = nothing); $noteRefs maps note ids in the file to their file ids
     * ("n12"). $import(User $user, mixed $block, array<string, Note> $notes):
     * void – runs inside the import's transaction, with $notes = file id =>
     * new note; it checks the block itself (throw a ValidationException with
     * a German message to stop the whole import).
     */
    public static function register(string $addon, callable $export, callable $import): void
    {
        Registry::add('transfer', $addon, [$export, $import]);
    }

    /**
     * Blocks of the addons the user has switched on.
     *
     * @param  array<int, string>  $noteRefs
     * @return array<string, mixed>
     */
    public static function exportAddons(User $user, ?Folder $root, array $noteRefs): array
    {
        $blocks = [];
        foreach (self::handlers($user) as $addon => [$export]) {
            $block = $export($user, $root, $noteRefs);
            if ($block !== null) {
                $blocks[$addon] = $block;
            }
        }

        return $blocks;
    }

    /**
     * @param  array<mixed>  $blocks
     * @param  array<string, Note>  $notes
     * @return list<string> ids of blocks that were skipped (addon missing or not switched on)
     */
    public static function importAddons(User $user, array $blocks, array $notes): array
    {
        $handlers = self::handlers($user);
        $skipped = [];
        foreach ($blocks as $addon => $block) {
            if (! isset($handlers[$addon])) {
                $skipped[] = (string) $addon;

                continue;
            }
            $handlers[$addon][1]($user, $block, $notes);
        }

        return $skipped;
    }

    /** @return array<string, array{0: callable, 1: callable}> */
    private static function handlers(User $user): array
    {
        $addons = app(Addons::class);
        $handlers = [];
        foreach (Registry::get('transfer') as $addon => $pair) {
            if (is_array($pair) && $addons->allows($user, Registry::owner('transfer', $addon))) {
                /** @var array{0: callable, 1: callable} $pair */
                $handlers[$addon] = $pair;
            }
        }

        return $handlers;
    }
}
