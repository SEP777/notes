<?php

namespace App\Actions\Transfer;

/**
 * The export/import file format. Bump VERSION only with a new reader for
 * the old versions: files from earlier exports must stay importable.
 *
 * {
 *   "format": "sep7-notes", "version": 1, "exported_at": "…",
 *   "folders": [{"id": "f1", "parent": null, "name": "…", "color": "#rrggbb"|null}],
 *   "notes":   [{"id": "n1", "folder": "f1"|null, "title": "…"|null, "body": "<p>…</p>" or plain text,
 *                "pinned": false, "created_at": "…", "updated_at": "…"}],
 *   "boards":  [{"id": "b1", "folder": "f1"|null, "name": "…",
 *                "cards": [{"note": "n1", "x": 0, "y": 0, "width": 280, "height": 220}],
 *                "links": [["n1", "n2"]]}]
 * }
 *
 * Ids are only references inside the file; importing always creates new
 * records.
 */
final class NotesFormat
{
    public const NAME = 'sep7-notes';

    public const VERSION = 1;
}
