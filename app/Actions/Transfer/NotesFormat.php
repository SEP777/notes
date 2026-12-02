<?php

namespace App\Actions\Transfer;

/**
 * The export/import file format. Bump VERSION only with a new reader for
 * the old versions: files from earlier exports must stay importable.
 *
 * {
 *   "format": "sep7-notes", "version": 2, "exported_at": "…",
 *   "folders": [{"id": "f1", "parent": null, "name": "…", "color": "#rrggbb"|null,
 *                "template": "<p>…</p>"|null, "pinned": false}],
 *   "notes":   [{"id": "n1", "folder": "f1"|null, "title": "…"|null, "body": "<p>…</p>" or plain text,
 *                "pinned": false, "markdown": false,
 *                "type": "person"|"event"|"email"|null, "properties": {…}|null, "created_at": "…", "updated_at": "…"}],
 *   "boards":  [{"id": "b1", "folder": "f1"|null, "name": "…", "galaxy": false,
 *                "cards": [{"note": "n1", "x": 0, "y": 0, "width": 280, "height": 220}],
 *                "links": [["n1", "n2"]]}]
 * }
 *
 * Ids are only references inside the file; importing always creates new
 * records – except for the galaxy board ("galaxy": true): every account has
 * exactly one, so its cards and strings are added to the existing one.
 *
 * Versions: 1 = without "galaxy" (read as false), 2 = with "galaxy",
 * 3 = with folder "template" (missing = none), 4 = with note "markdown"
 * (missing = false), 5 = with note "type" and "properties" (see
 * App\Support\NoteTypes; references to notes as file ids "n12"),
 * 6 = with folder "pinned" (missing = false).
 * Note bodies may contain links `<a data-note="ID">` with the exported note
 * ids; the importer points them to the new notes (others become text).
 */
final class NotesFormat
{
    public const NAME = 'sep7-notes';

    public const VERSION = 6;

    /** Versions the importer can read. */
    public const READABLE = [1, 2, 3, 4, 5, 6];
}
