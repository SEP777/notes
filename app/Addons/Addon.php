<?php

namespace App\Addons;

use App\Support\Registry;
use Illuminate\Support\ServiceProvider;

/**
 * Base class of an addon's provider (Addons\<Studly>\<Studly>Addon). It is a
 * normal Laravel service provider, registered only while the admin has the
 * addon switched on. In boot() it joins the core's registries – e.g.
 * NoteTypes::register(), LoadHandbook::register(), NotesServer::register()
 * or the helpers below – and listens to core events (App\Events\…).
 * What it adds is only shown to users who switched it on (note types stay
 * valid for everyone, so no data is lost).
 *
 * The loader already adds database/migrations and routes/web.php (behind
 * web, auth and the addon middleware: only users who have it switched on).
 */
abstract class Addon extends ServiceProvider
{
    /** Named places in the UI (see resources/js/components/AddonSlot.vue). */
    public const SLOTS = ['sidebar', 'palette', 'settings', 'note-menu', 'note-toolbar', 'galaxy-card'];

    public Manifest $manifest;

    /**
     * Add to a UI slot. Link slots (sidebar, palette, settings) take label
     * and href (a path in Notes, e.g. /hallo); every slot takes component =
     * a Vue file in resources/js/components of the addon (without .vue),
     * which gets the slot's context as prop `context`.
     *
     * @param  array{label?: string, href?: string, component?: string}  $entry
     */
    protected function slot(string $slot, array $entry): void
    {
        if (! in_array($slot, self::SLOTS, true)) {
            throw new \InvalidArgumentException("Unbekannter Slot {$slot}.");
        }
        if (isset($entry['href']) && ! preg_match('#^/(?!/)#', $entry['href'])) {
            throw new \InvalidArgumentException('href muss ein Pfad in Notes sein (/…).');
        }
        $name = $this->manifest->id.':'.$slot.':'.count(Registry::get('slots'));
        Registry::add('slots', $name, ['slot' => $slot] + $entry);
    }

    /** A voice command: „öffne <word>“ / „zeig <word>“ goes to $href (a path in Notes). */
    protected function voice(string $word, string $href, string $label): void
    {
        if (! preg_match('#^/(?!/)#', $href)) {
            throw new \InvalidArgumentException('href muss ein Pfad in Notes sein (/…).');
        }
        Registry::add('voice', mb_strtolower(trim($word)), ['href' => $href, 'label' => $label]);
    }

    /** A feature on the welcome page for guests (title + one or two sentences). */
    protected function feature(string $title, string $text): void
    {
        Registry::add('features', $this->manifest->id.':'.$title, ['title' => $title, 'text' => $text]);
    }
}
