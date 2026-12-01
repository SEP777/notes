<?php

namespace Tests\Feature\Auth;

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_the_first_user_can_register_and_becomes_admin()
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertTrue(User::query()->where('email', 'test@example.com')->firstOrFail()->is_admin);
    }

    public function test_registration_is_closed_once_an_account_exists()
    {
        User::factory()->create();

        $this->get(route('register'))->assertRedirect(route('login'));

        $this->post(route('register.store'), [
            'name' => 'Second User',
            'email' => 'second@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'second@example.com']);
    }

    public function test_registration_can_be_reopened_by_the_admin_switch()
    {
        CreateNewUser::setRegistrationOpen(true);
        User::factory()->create();

        $this->post(route('register.store'), [
            'name' => 'Second User',
            'email' => 'second@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $this->assertFalse(User::query()->where('email', 'second@example.com')->firstOrFail()->is_admin);
    }

    public function test_login_and_welcome_offer_registration_only_while_it_is_open()
    {
        $this->get(route('login'))->assertInertia(fn ($page) => $page->where('canRegister', true));
        $this->get(route('home'))->assertInertia(fn ($page) => $page->where('canRegister', true));

        User::factory()->create();

        $this->get(route('login'))->assertInertia(fn ($page) => $page->where('canRegister', false));
        $this->get(route('home'))->assertInertia(fn ($page) => $page->where('canRegister', false));
    }
}
