<?php

declare(strict_types=1);

use App\Actions\Newsletter\SendNewsletter;
use App\Mail\Newsletter;
use App\Models\User;
use App\Support\Changelog;
use App\Support\MailSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

function newsletterAdmin(): User
{
    $admin = User::factory()->create(['is_admin' => true]);
    test()->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()]);

    return $admin;
}

it('is closed to non-admins', function () {
    $other = User::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.newsletter'))->assertForbidden();
    $this->get(route('admin.newsletter.preview'))->assertForbidden();
    $this->patch(route('admin.newsletter.settings'), ['key' => 'mail_enabled', 'on' => false])->assertForbidden();
    $this->post(route('admin.newsletter.test'), ['emails' => 'a@example.com'])->assertForbidden();
    $this->post(route('admin.newsletter.send'))->assertForbidden();
    $this->patch(route('admin.newsletter.account', $other), ['newsletter' => false])->assertForbidden();

    expect(MailSettings::on('mail_enabled'))->toBeTrue()->and($other->fresh()->newsletter)->toBeTrue();
});

it('reads the changelog from the ticked steps of the roadmap', function () {
    $file = tempnam(sys_get_temp_dir(), 'roadmap');
    file_put_contents($file, implode("\n", [
        '- [ ] **Step 5 – Geplant:** kommt noch',
        '- [x] **Step 3 – Alt:** schon verschickt',
        '- [x] **Step 4 – Neu:** Mit `code` und [Link](https://example.com) (siehe `X`). _Gebaut:_ Interna',
    ]));

    expect(Changelog::since(3, $file))->toBe([['step' => 4, 'title' => 'Neu', 'text' => 'Mit code und Link.', 'admin' => false]])
        ->and(Changelog::since(4, $file))->toBe([]);
});

it('shows the page with the pending items', function () {
    newsletterAdmin();
    DB::table('settings')->updateOrInsert(['key' => 'newsletter_last_step'], ['value' => '0']);

    $this->get(route('admin.newsletter'))->assertOk()->assertInertia(fn ($page) => $page
        ->component('admin/Newsletter')
        ->where('settings.mail_enabled', true)
        ->has('items.0.title')
        ->where('recipients', 1));
});

it('sends to opted-in, verified, non-demo accounts and remembers the last step', function () {
    Mail::fake();
    newsletterAdmin();
    DB::table('settings')->updateOrInsert(['key' => 'newsletter_last_step'], ['value' => '0']);
    $wants = User::factory()->create();
    $optedOut = User::factory()->create(['newsletter' => false]);
    $unverified = User::factory()->unverified()->create();
    $demo = User::factory()->create();
    $demo->forceFill(['is_demo' => true])->save();

    $this->post(route('admin.newsletter.send'))->assertRedirect(route('admin.newsletter'));

    Mail::assertQueued(Newsletter::class, 2);
    Mail::assertQueued(Newsletter::class, fn (Newsletter $m) => $m->hasTo($wants->email));
    foreach ([$optedOut, $unverified, $demo] as $user) {
        Mail::assertNotQueued(Newsletter::class, fn (Newsletter $m) => $m->hasTo($user->email));
    }
    expect(SendNewsletter::lastStep())->toBe(Changelog::latest())
        ->and(SendNewsletter::sentAt())->not->toBeNull();

    // Nothing new since then: nothing goes out.
    $this->post(route('admin.newsletter.send'));
    Mail::assertQueued(Newsletter::class, 2);
});

it('sends nothing while mail is switched off', function () {
    Mail::fake();
    newsletterAdmin();
    DB::table('settings')->updateOrInsert(['key' => 'newsletter_last_step'], ['value' => '0']);
    MailSettings::set('mail_enabled', false);

    $this->post(route('admin.newsletter.send'));

    Mail::assertNothingQueued();
    expect(SendNewsletter::lastStep())->toBe(0);
});

it('cancels every mail when mail is switched off', function () {
    MailSettings::set('mail_enabled', false);

    Mail::raw('Hallo', fn ($m) => $m->to('a@example.com'));

    expect(app('mailer')->getSymfonyTransport()->messages())->toHaveCount(0);

    MailSettings::set('mail_enabled', true);
    Mail::raw('Hallo', fn ($m) => $m->to('a@example.com'));

    expect(app('mailer')->getSymfonyTransport()->messages())->toHaveCount(1);
});

it('verifies new accounts right away without verification mails', function () {
    MailSettings::set('verification_mail', false);
    $user = User::factory()->unverified()->create();

    $user->sendEmailVerificationNotification();

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('sends test mails right away to at most five addresses', function () {
    Mail::fake();
    newsletterAdmin();

    $this->post(route('admin.newsletter.test'), ['emails' => 'a@example.com, b@example.com'])->assertRedirect();
    Mail::assertSent(Newsletter::class, fn (Newsletter $m) => $m->hasTo('a@example.com') && $m->hasTo('b@example.com'));

    $this->post(route('admin.newsletter.test'), ['emails' => 'kein-mail'])->assertSessionHasErrors('emails.0');
    $this->post(route('admin.newsletter.test'), ['emails' => 'a@x.de b@x.de c@x.de d@x.de e@x.de f@x.de'])->assertSessionHasErrors('emails');
    Mail::assertSent(Newsletter::class, 1);
    expect(SendNewsletter::sentAt())->toBeNull();
});

it('lets the admin switch settings and accounts', function () {
    newsletterAdmin();
    $other = User::factory()->create();

    $this->patch(route('admin.newsletter.settings'), ['key' => 'newsletter_auto', 'on' => true])->assertRedirect();
    $this->patch(route('admin.newsletter.settings'), ['key' => 'open_registration', 'on' => true])->assertSessionHasErrors('key');
    $this->patch(route('admin.newsletter.account', $other), ['newsletter' => false])->assertRedirect();

    expect(MailSettings::on('newsletter_auto'))->toBeTrue()->and($other->fresh()->newsletter)->toBeFalse();
});

it('lets users switch the newsletter in their profile', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('profile.newsletter'), ['newsletter' => false])->assertRedirect(route('profile.edit'));
    expect($user->fresh()->newsletter)->toBeFalse();

    $this->patch(route('profile.newsletter'), ['newsletter' => true]);
    expect($user->fresh()->newsletter)->toBeTrue();
});

it('unsubscribes only with a signed link and only on POST', function () {
    $user = User::factory()->create();
    $url = URL::signedRoute('newsletter.unsubscribe', ['user' => $user->id]);

    $this->get(route('newsletter.unsubscribe', ['user' => $user->id]))->assertForbidden();
    $this->get($url)->assertOk()->assertSee('Abbestellen');
    expect($user->fresh()->newsletter)->toBeTrue();

    $this->post($url)->assertOk()->assertSee('Abbestellt');
    expect($user->fresh()->newsletter)->toBeFalse();
});

it('puts a working unsubscribe link into the mail', function () {
    $user = User::factory()->create();

    $html = (new Newsletter([['step' => 1, 'title' => 'Neu', 'text' => 'Text', 'admin' => false]], $user))->render();

    expect($html)->toContain('Neu')->toContain('newsletter/abbestellen/'.$user->id);
});

it('sends weekly only when switched on', function () {
    Mail::fake();
    User::factory()->create();
    DB::table('settings')->updateOrInsert(['key' => 'newsletter_last_step'], ['value' => '0']);

    $this->artisan('notes:newsletter')->assertSuccessful();
    Mail::assertNothingQueued();

    MailSettings::set('newsletter_auto', true);
    $this->artisan('notes:newsletter')->assertSuccessful();
    Mail::assertQueued(Newsletter::class, 1);
});

it('keeps the newsletter flag out of mass assignment', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Neu', 'email' => $user->email, 'newsletter' => false]);

    expect($user->fresh()->newsletter)->toBeTrue();
});

it('sends admin items only to admins', function () {
    $file = tempnam(sys_get_temp_dir(), 'roadmap');
    file_put_contents($file, implode("\n", [
        '- [x] **Step 2 – Für alle:** Neu für jeden.',
        '- [x] **Step 3 – Schalter (Admin):** Nur im Admin-Bereich.',
    ]));
    $items = Changelog::since(0, $file);

    expect($items[1])->toBe(['step' => 3, 'title' => 'Schalter', 'text' => 'Nur im Admin-Bereich.', 'admin' => true])
        ->and(Changelog::for($items, false))->toHaveCount(1)
        ->and(Changelog::for($items, true))->toHaveCount(2)
        ->and(Changelog::for([$items[1]], false))->toBe([]);

    $user = User::factory()->create();
    $userMail = (new Newsletter(Changelog::for($items, false), $user))->render();
    $adminMail = (new Newsletter($items, $user))->render();

    expect($userMail)->toContain('Für alle')->not->toContain('Schalter')->not->toContain('Nur für Admins')
        ->and($adminMail)->toContain('Nur für Admins')->toContain('Schalter');
});

it('mails admins their admin items and skips accounts with nothing new for them', function () {
    Mail::fake();
    $admin = newsletterAdmin();
    $user = User::factory()->create();
    // Only admin items pending: Step 110 (Mail-Schalter) is marked „(Admin)“ in the roadmap.
    DB::table('settings')->updateOrInsert(['key' => 'newsletter_last_step'], ['value' => '109']);
    $pending = Changelog::since(109);
    $forUsers = Changelog::for($pending, false);

    $this->post(route('admin.newsletter.send'));

    Mail::assertQueued(Newsletter::class, fn (Newsletter $m) => $m->hasTo($admin->email) && count($m->items) === count($pending));
    if ($forUsers === []) {
        Mail::assertNotQueued(Newsletter::class, fn (Newsletter $m) => $m->hasTo($user->email));
    } else {
        Mail::assertQueued(Newsletter::class, fn (Newsletter $m) => $m->hasTo($user->email) && collect($m->items)->every(fn ($i) => ! $i['admin']));
    }
    expect(collect($pending)->contains('admin', true))->toBeTrue();
});
