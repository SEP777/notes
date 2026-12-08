<?php

declare(strict_types=1);

use App\Models\Attachment;
use App\Models\Note;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

function loginAsAdmin(): User
{
    $admin = User::factory()->create(['is_admin' => true, 'name' => 'Zora Admin']);
    test()->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()]);

    return $admin;
}

it('is closed to non-admins', function () {
    $other = User::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.users'))->assertForbidden();
    $this->patch(route('admin.users.verify', $other))->assertForbidden();
    $this->post(route('admin.users.password-reset', $other))->assertForbidden();
    $this->patch(route('admin.users.admin', $other), ['admin' => true])->assertForbidden();
    $this->delete(route('admin.users.destroy', $other))->assertForbidden();

    expect($other->fresh())->not->toBeNull()->and($other->fresh()->is_admin)->toBeFalse();
});

it('asks for the password first', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->get(route('admin.users'))->assertRedirect(route('password.confirm'));
});

it('lists accounts with note count and searches them', function () {
    $admin = loginAsAdmin();
    $anna = User::factory()->create(['name' => 'Anna 50%', 'email' => 'anna@example.com', 'email_verified_at' => null]);
    Note::factory()->for($anna)->count(3)->create();
    User::factory()->create(['name' => 'Bert']);

    $this->get(route('admin.users'))->assertOk()->assertInertia(fn ($page) => $page
        ->component('admin/Users')
        ->has('users', 3)
        ->where('users.0.name', 'Anna 50%')
        ->where('users.0.notes', 3)
        ->where('users.0.verified', false)
        ->missing('users.0.password'));

    $this->get(route('admin.users', ['q' => '50%']))->assertInertia(fn ($page) => $page
        ->has('users', 1)->where('users.0.id', $anna->id));
    expect($admin->is_admin)->toBeTrue();
});

it('needs no more queries for more accounts', function () {
    withoutAddons(); // installed addons add a query of their own
    loginAsAdmin();
    $count = function () {
        $n = 0;
        DB::listen(function () use (&$n) {
            $n++;
        });
        $this->get(route('admin.users'))->assertOk();
        app('events')->forget(QueryExecuted::class);

        return $n;
    };
    User::factory()->create();
    $small = $count();
    User::factory()->count(5)->create()->each(fn (User $u) => Note::factory()->for($u)->create());

    expect($count())->toBe($small);
});

it('marks an e-mail as verified', function () {
    loginAsAdmin();
    $user = User::factory()->create(['email_verified_at' => null]);

    $this->patch(route('admin.users.verify', $user))->assertRedirect();

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

it('sends a password reset mail and logs no secrets', function () {
    Notification::fake();
    $logged = [];
    Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$logged) {
        $logged[] = $e->message.json_encode($e->context);
    });
    loginAsAdmin();
    $user = User::factory()->create(['email' => 'geheim@example.com']);
    Note::factory()->for($user)->create(['body' => '<p>Tagebuch</p>']);

    $this->post(route('admin.users.password-reset', $user))->assertRedirect();
    $this->delete(route('admin.users.destroy', $user))->assertRedirect();

    Notification::assertSentTo($user, ResetPassword::class);
    expect($logged)->not->toBeEmpty()
        ->and(implode("\n", $logged))->not->toContain('geheim')->not->toContain('Tagebuch')->not->toContain($user->password);
});

it('gives and takes admin rights, but never from yourself or the last admin', function () {
    $admin = loginAsAdmin();
    $user = User::factory()->create();

    $this->patch(route('admin.users.admin', $user), ['admin' => true])->assertRedirect();
    expect($user->fresh()->is_admin)->toBeTrue();

    $this->patch(route('admin.users.admin', $admin), ['admin' => false])->assertForbidden();
    $this->patch(route('admin.users.admin', $user), ['admin' => false])->assertRedirect();
    expect($user->fresh()->is_admin)->toBeFalse()->and($admin->fresh()->is_admin)->toBeTrue();
});

it('deletes an account with its notes and files, never your own', function () {
    Storage::fake('local');
    $admin = loginAsAdmin();
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();
    Storage::disk('local')->put("attachments/{$user->id}/a.txt", 'x');
    $attachment = new Attachment;
    $attachment->forceFill(['user_id' => $user->id, 'note_id' => $note->id, 'name' => 'a.txt', 'path' => "attachments/{$user->id}/a.txt", 'mime' => 'text/plain', 'size' => 1])->save();

    $this->delete(route('admin.users.destroy', $admin))->assertForbidden();
    $this->delete(route('admin.users.destroy', $user))->assertRedirect();

    expect(User::find($user->id))->toBeNull()
        ->and(Note::find($note->id))->toBeNull()
        ->and(Storage::disk('local')->exists("attachments/{$user->id}/a.txt"))->toBeFalse()
        ->and($admin->fresh())->not->toBeNull();
});
