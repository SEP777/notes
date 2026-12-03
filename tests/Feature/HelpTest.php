<?php

declare(strict_types=1);

use App\Actions\Help\LoadHandbook;
use App\Models\User;
use Illuminate\Support\Facades\File;

it('requires a login', function () {
    $this->get(route('help.index'))->assertRedirect(route('login'));
    $this->get(route('help.show', 'notizen'))->assertRedirect(route('login'));
});

it('shows admin chapters only to admins', function () {
    $adminChapters = collect(LoadHandbook::CHAPTERS)->filter(fn (array $chapter) => $chapter[2])->count();
    $userChapters = count(LoadHandbook::CHAPTERS) - $adminChapters;

    $this->actingAs(User::factory()->create())->get(route('help.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('help/Index')
            ->has('chapters', $userChapters)
            ->where('chapters.0.slug', 'erste-schritte')
            ->where('chapters', fn ($chapters) => collect($chapters)->doesntContain('slug', 'administration')));

    $this->get(route('help.show', 'administration'))->assertForbidden();
    $this->get(route('help.show', 'architektur'))->assertForbidden();

    $this->actingAs(User::factory()->create(['is_admin' => true]))->get(route('help.index'))
        ->assertInertia(fn ($page) => $page->has('chapters', $userChapters + $adminChapters));

    $this->get(route('help.show', 'administration'))->assertOk();
    $this->get(route('help.show', 'architektur'))->assertOk();
});

it('renders a chapter with sections and neighbours', function () {
    $this->actingAs(User::factory()->create())->get(route('help.show', 'notizen'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('help/Show')
            ->where('chapter.title', 'Notizen schreiben')
            ->where('chapter.sections.0', ['id' => 'titel', 'title' => 'Titel'])
            ->where('chapter.html', fn (string $html) => str_contains($html, '<h2 id="werkzeugleiste">') && ! str_contains($html, '<h1'))
            ->where('previous.slug', 'erste-schritte')
            ->where('next.slug', 'ordner'));

    $this->get(route('help.show', 'gibt-es-nicht'))->assertNotFound();
    $this->get('/anleitung/..%2F..%2F.env')->assertNotFound();
});

it('has a file and search text for every chapter', function () {
    foreach (array_keys(LoadHandbook::CHAPTERS) as $slug) {
        expect(resource_path("handbook/{$slug}.md"))->toBeFile();
    }

    $chapters = app(LoadHandbook::class)->chapters(User::factory()->make(['is_admin' => true]));

    expect(collect($chapters)->every(fn (array $chapter) => mb_strlen($chapter['text']) > 200))->toBeTrue();
});

it('has no chapter file that is missing from the chapter list', function () {
    $files = collect(File::files(resource_path('handbook')))->map(fn ($file) => $file->getFilenameWithoutExtension())->sort()->values();

    expect($files->all())->toEqual(collect(array_keys(LoadHandbook::CHAPTERS))->sort()->values()->all());
});

it('only links to existing chapters from the app', function () {
    foreach (File::allFiles(resource_path('js')) as $file) {
        preg_match_all('/help="([a-z-]+)"/', $file->getContents(), $matches);
        foreach ($matches[1] as $slug) {
            expect(LoadHandbook::CHAPTERS)->toHaveKey($slug);
        }
    }
});
