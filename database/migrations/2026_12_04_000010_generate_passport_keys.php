<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Laravel\Passport\Passport;

return new class extends Migration
{
    /**
     * The Claude connector (OAuth via Passport) signs its tokens with a key
     * pair in storage/. The update button only runs fixed steps (composer,
     * build, migrate …), so the keys are created here on the first update.
     * Existing keys are never replaced: that would log every client out.
     */
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        if (! is_file(Passport::keyPath('oauth-private.key')) || ! is_file(Passport::keyPath('oauth-public.key'))) {
            Artisan::call('passport:keys', ['--force' => true]);
        }
    }

    public function down(): void
    {
        // Keys stay: removing them would invalidate every connection.
    }
};
