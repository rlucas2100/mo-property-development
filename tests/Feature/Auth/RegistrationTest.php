<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Nobody can sign themselves up. The first owner is made on the setup page,
 * and after that owners add people on the Users page.
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_there_is_no_sign_up_page()
    {
        $this->assertFalse(Route::has('register'));
        $this->get('/'.trim((string) config('app.prefix'), '/').'/register')->assertNotFound();
    }

    public function test_the_first_owner_is_made_on_the_setup_page()
    {
        $this->withoutVite();
        config(['site.setup_code' => 'letmein']);

        $this->get(route('setup'))->assertOk();

        $this->post(route('setup.store'), [
            'code' => 'wrong',
            'name' => 'Ryan',
            'email' => 'owner@example.com',
            'password' => 'a-long-test-password',
            'password_confirmation' => 'a-long-test-password',
        ])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post(route('setup.store'), [
            'code' => 'letmein',
            'name' => 'Ryan',
            'email' => 'owner@example.com',
            'password' => 'a-long-test-password',
            'password_confirmation' => 'a-long-test-password',
            'content' => false,
            'sample' => false,
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
        $this->assertTrue(auth()->user()->hasRole('owner'));

        // Once someone exists, the page is closed.
        $this->get(route('setup'))->assertRedirect(route('login'));
    }
}
