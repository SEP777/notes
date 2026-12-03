<?php

namespace Addons\Hello;

use App\Actions\Help\LoadHandbook;
use App\Actions\Transfer\NotesFormat;
use App\Addons\Addon;
use App\Models\Folder;
use App\Models\User;
use App\Support\NoteTypes;
use App\Support\Themes;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HelloAddon extends Addon
{
    public function boot(): void
    {
        NoteTypes::register('hello', ['label' => 'Gruß', 'selectable' => true, 'fields' => []]);
        LoadHandbook::register('hallo', 'Hallo', 'Das Test-Addon', $this->manifest->path.'/resources/handbook/hallo.md');

        $this->slot('sidebar', ['label' => 'Hallo', 'href' => '/hallo/seite']);
        $this->slot('palette', ['label' => 'Hallo öffnen', 'href' => '/hallo/seite']);
        $this->slot('settings', ['label' => 'Hallo-Einstellungen', 'href' => '/hallo/seite']);
        $this->slot('note-menu', ['component' => 'NoteGreeting']);
        $this->slot('galaxy-card', ['label' => 'Grüßen', 'href' => '/hallo']);
        $this->voice('hallo', '/hallo/seite', 'Hallo');
        $this->feature('Grüße', 'Sagt Hallo.');
        Themes::register('hallo-theme', 'Hallo-Theme', 'Grün wie Hallo');

        NotesFormat::register(
            'hello',
            fn (User $user, ?Folder $root, array $refs) => ['texts' => DB::table('hello_greetings')->orderBy('id')->pluck('text')->all(), 'notes' => array_values($refs)],
            function (User $user, mixed $block, array $notes) {
                if (! is_array($block) || ! is_array($block['texts'] ?? null)) {
                    throw ValidationException::withMessages(['file' => 'Der Hallo-Block ist kaputt.']);
                }
                foreach ($block['texts'] as $text) {
                    DB::table('hello_greetings')->insert(['text' => (string) $text]);
                }
                DB::table('hello_greetings')->insert(['text' => 'Notizen: '.count($notes)]);
            },
        );
    }
}
