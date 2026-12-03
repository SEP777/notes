<?php

namespace App\Addons;

use Illuminate\Support\ServiceProvider;

/**
 * Base class of an addon's provider (Addons\<Studly>\<Studly>Addon). It is a
 * normal Laravel service provider, registered only while the admin has the
 * addon switched on. In boot() it joins the core's registries, e.g.
 * NoteTypes::register(), LoadHandbook::register(), NotesServer::register(),
 * and listens to core events (App\Events\…).
 *
 * The loader already adds database/migrations and routes/web.php (behind
 * web, auth and the addon middleware: only users who have it switched on).
 */
abstract class Addon extends ServiceProvider
{
    public Manifest $manifest;
}
