<?php

namespace App\Mcp;

use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use App\Support\NoteHtml;
use App\Support\NoteTypes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Read-only view of one user's notes for the Claude connector. Every query
 * starts from the user, so another account's data is never reachable.
 */
class NotesKnowledge
{
    /** @var Collection<int, Folder>|null */
    private ?Collection $folders = null;

    public function __construct(private readonly User $user) {}

    /** @return Collection<int, Folder> */
    public function folders(): Collection
    {
        return $this->folders ??= $this->user->folders()->orderBy('name')->get()->keyBy('id');
    }

    /** "Audi 80 Coupé / Technik" – or "(ohne Ordner)". */
    public function path(?int $folderId): string
    {
        $names = [];
        $guard = 0;
        while ($folderId !== null && $guard++ < 50) {
            $folder = $this->folders()->get($folderId);
            if ($folder === null) {
                break;
            }
            array_unshift($names, $folder->name);
            $folderId = $folder->parent_id;
        }

        return $names === [] ? '(ohne Ordner)' : implode(' / ', $names);
    }

    public function folder(int $id): ?Folder
    {
        return $this->folders()->get($id);
    }

    /**
     * The folder and all its subfolders.
     *
     * @return list<int>
     */
    public function subtree(int $id): array
    {
        $ids = [$id];
        for ($i = 0; $i < count($ids); $i++) {
            foreach ($this->folders() as $folder) {
                if ($folder->parent_id === $ids[$i] && ! in_array($folder->id, $ids, true)) {
                    $ids[] = $folder->id;
                }
            }
        }

        return $ids;
    }

    /** @return Builder<Note> */
    public function notes(): Builder
    {
        return Note::query()->where('user_id', $this->user->id);
    }

    /** One line per note for lists and search results. */
    public function line(Note $note, ?string $snippet = null): string
    {
        $parts = [
            "[Notiz {$note->id}] ".($note->title !== '' ? $note->title : '(ohne Titel)'),
            'Ordner: '.$this->path($note->folder_id),
            'geändert: '.$note->updated_at?->timezone('Europe/Berlin')->format('d.m.Y H:i'),
        ];
        if ($note->pinned) {
            $parts[] = 'angeheftet';
        }
        if ($note->type !== null) {
            $parts[] = 'Typ: '.(NoteTypes::TYPES[$note->type]['label'] ?? $note->type);
        }
        $text = $snippet ?? Str::limit($note->excerpt(160), 160);
        if ($text !== '') {
            $parts[] = $text;
        }

        return '- '.implode(' · ', $parts);
    }

    /** The whole note as Markdown. */
    public function document(Note $note): string
    {
        $title = $note->title !== '' ? $note->title : '(ohne Titel)';
        $body = NoteHtml::toMarkdown($note->body);

        return implode("\n", array_filter([
            "# {$title}",
            '',
            "Notiz-ID: {$note->id}",
            'Ordner: '.$this->path($note->folder_id),
            'Erstellt: '.$note->created_at?->timezone('Europe/Berlin')->format('d.m.Y H:i'),
            'Geändert: '.$note->updated_at?->timezone('Europe/Berlin')->format('d.m.Y H:i'),
            $note->pinned ? 'Angeheftet: ja' : null,
            ...$this->typeLines($note),
            $note->markdown ? 'Markdown-Notiz: ja – der Text unten ist Markdown-Quelltext und wird in Notes gerendert angezeigt.' : null,
            '',
            $body !== '' ? $body : '(leer)',
        ], fn ($line) => $line !== null));
    }

    /**
     * Everything in the Claude folder (with subfolders) as one Markdown text:
     * the account's standing instructions for Claude. Created on first use.
     * At most $limit characters; the rest is named so Claude can read it.
     */
    public function claudeContext(int $limit = 20000): string
    {
        $folder = $this->user->claudeFolder();
        $this->folders = null; // it may have just been created
        $ids = $this->subtree($folder->id);
        $notes = $this->notes()->whereIn('folder_id', $ids)
            ->orderByDesc('pinned')->orderBy('folder_id')->orderBy('title')
            ->get();

        $text = "Claude-Ordner: „{$this->path($folder->id)}“ (Ordner-ID {$folder->id})";
        $subfolders = collect($ids)->skip(1)
            ->map(fn (int $id) => $this->path($id)." (ID {$id})")->implode(', ');
        if ($subfolders !== '') {
            $text .= "\nUnterordner: {$subfolders}";
        }
        if ($notes->isEmpty()) {
            return $text."\n\n(Noch keine Notizen darin.)";
        }

        $skipped = [];
        foreach ($notes as $note) {
            $document = $this->document($note);
            if (mb_strlen($text) + mb_strlen($document) > $limit) {
                $skipped[] = "[Notiz {$note->id}] {$note->title}";

                continue;
            }
            $text .= "\n\n---\n\n".$document;
        }
        if ($skipped !== []) {
            $text .= "\n\n---\n\nZu lang für hier, bei Bedarf mit get-note lesen: ".implode(', ', $skipped);
        }

        return $text;
    }

    /**
     * "Typ: Person (person)" plus the properties – readable and as JSON
     * (the form update-note expects), so Claude can change them exactly.
     *
     * @return list<string>
     */
    private function typeLines(Note $note): array
    {
        if ($note->type === null) {
            return [];
        }
        $lines = ['Typ: '.(NoteTypes::TYPES[$note->type]['label'] ?? $note->type)." ({$note->type})"];
        foreach (NoteTypes::lines($note->type, $note->properties ?? [], $this->user->id) as $line) {
            $lines[] = "- {$line}";
        }
        $lines[] = 'Eigenschaften (JSON): '.json_encode((object) ($note->properties ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $lines;
    }

    /** Short piece of text around the first match. */
    public static function snippet(string $text, string $term, int $length = 180): string
    {
        $flat = trim((string) preg_replace('/\s+/u', ' ', $text));
        $position = mb_stripos($flat, $term);
        if ($position === false) {
            return Str::limit($flat, $length);
        }
        $start = max(0, $position - 60);

        return ($start > 0 ? '…' : '').mb_substr($flat, $start, $length).(mb_strlen($flat) > $start + $length ? '…' : '');
    }
}
