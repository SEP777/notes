<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user. The very first account
     * owns the installation and becomes admin; afterwards registration is
     * closed unless the admin opens it under "System".
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        if (! self::registrationOpen()) {
            throw ValidationException::withMessages([
                'email' => 'Die Registrierung ist geschlossen.',
            ]);
        }

        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        $isFirstUser = ! User::query()->where('is_demo', false)->exists();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);

        if ($isFirstUser) {
            $user->forceFill(['is_admin' => true])->save();
        }

        return $user;
    }

    public static function registrationOpen(): bool
    {
        return ! User::query()->where('is_demo', false)->exists()
            || DB::table('settings')->where('key', 'open_registration')->value('value') === '1';
    }

    public static function setRegistrationOpen(bool $open): void
    {
        DB::table('settings')->updateOrInsert(
            ['key' => 'open_registration'],
            ['value' => $open ? '1' : '0', 'updated_at' => now()],
        );
    }
}
