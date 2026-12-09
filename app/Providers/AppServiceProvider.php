<?php

namespace App\Providers;

use App\Addons\Addons;
use App\Support\MailSettings;
use App\System\ServerTasks;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ServerTasks::class, fn () => new ServerTasks((string) config('notes.tasks_dir')));
        $this->app->singleton(Addons::class, fn ($app) => new Addons($app, (string) config('notes.addons_path')));

        // Load the route cache (php artisan optimize) right when the routing provider
        // boots. Laravel would otherwise load it in a booted callback after
        // Addons::load, and setCompiledRoutes would drop every addon route (404).
        RouteServiceProvider::loadCachedRoutesUsing(fn () => require $this->app->getCachedRoutesPath());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureConnector();
        // The admin's switch for all e-mail (MailSettings): false cancels the message.
        Event::listen(MessageSending::class, fn () => MailSettings::on('mail_enabled') ? null : false);
        // After all providers booted: an addon's provider then boots right away.
        $this->app->booted(fn () => $this->app->make(Addons::class)->load());
    }

    /**
     * Claude connector (MCP over OAuth): the approval page in German, short
     * lived access tokens that Claude renews with its refresh token.
     */
    protected function configureConnector(): void
    {
        Passport::authorizationView('mcp.authorize');
        Passport::tokensExpireIn(CarbonInterval::days(1));
        Passport::refreshTokensExpireIn(CarbonInterval::days(90));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
