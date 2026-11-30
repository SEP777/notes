<?php

namespace App\Http\Controllers;

use App\Actions\Help\LoadHandbook;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Handbuch: Übersicht mit Suche und einzelne Kapitel.
 */
class HelpController extends Controller
{
    public function __construct(private LoadHandbook $loadHandbook) {}

    /**
     * Alle Kapitel, die der Nutzer sehen darf.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('help/Index', [
            'chapters' => $this->loadHandbook->chapters($request->user()),
        ]);
    }

    /**
     * Ein Kapitel mit Inhaltsverzeichnis und Nachbarkapiteln.
     */
    public function show(Request $request, string $chapter): Response
    {
        abort_unless(isset(LoadHandbook::CHAPTERS[$chapter]), 404);

        $content = $this->loadHandbook->chapter($request->user(), $chapter);

        // Das Kapitel gibt es, es ist aber Admins vorbehalten.
        abort_if($content === null, 403);

        $visible = array_column($this->loadHandbook->chapters($request->user()), 'title', 'slug');
        $slugs = array_keys($visible);
        $position = array_search($chapter, $slugs, true);
        $neighbour = fn (int|false $index): ?array => $index !== false && isset($slugs[$index])
            ? ['slug' => $slugs[$index], 'title' => $visible[$slugs[$index]]]
            : null;

        return Inertia::render('help/Show', [
            'chapter' => $content,
            'previous' => $neighbour($position === 0 ? false : $position - 1),
            'next' => $neighbour($position + 1),
            'chapters' => array_map(fn (string $slug): array => ['slug' => $slug, 'title' => $visible[$slug]], $slugs),
        ]);
    }
}
