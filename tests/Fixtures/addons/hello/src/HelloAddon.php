<?php

namespace Addons\Hello;

use App\Actions\Help\LoadHandbook;
use App\Addons\Addon;
use App\Support\NoteTypes;
use App\Support\Themes;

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
    }
}
