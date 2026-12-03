<?php

namespace Addons\Hello;

use App\Addons\Addon;
use App\Support\NoteTypes;

class HelloAddon extends Addon
{
    public function boot(): void
    {
        NoteTypes::register('hello', ['label' => 'Gruß', 'selectable' => true, 'fields' => []]);
    }
}
