<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DecoraLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_masuk_page_is_public_and_public_site_links_to_it(): void
    {
        $this->get('/masuk')->assertOk()->assertSee('Kata sandi');
        $this->get('/')->assertSee('href="'.url('/masuk').'"', false);
    }

    public function test_user_with_role_logs_in_and_lands_on_profil(): void
    {
        $this->post('/masuk', ['email' => 'admin@dekorasi.local', 'password' => 'password'])
            ->assertRedirect(route('decora.profil'));

        $this->assertAuthenticated();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->post('/masuk', ['email' => 'admin@dekorasi.local', 'password' => 'salah'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();
        $user->update(['is_active' => false]);

        $this->post('/masuk', ['email' => 'admin@dekorasi.local', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_without_role_is_logged_out_again(): void
    {
        User::query()->create([
            'name' => 'Tanpa Peran',
            'email' => 'tanpa-peran@dekorasi.local',
            'password' => Hash::make('rahasia-123'),
            'is_active' => true,
        ]);

        $this->post('/masuk', ['email' => 'tanpa-peran@dekorasi.local', 'password' => 'rahasia-123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_button_ends_the_session_and_returns_to_masuk(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();

        $this->actingAs($admin)
            ->withSession(['_token' => 'token'])
            ->post('/keluar', ['_token' => 'token'])
            ->assertRedirect(route('decora.login'));

        $this->assertGuest();
    }

    public function test_profil_sidebar_shows_the_logout_button(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();

        $this->actingAs($admin)->get('/profil')->assertSee('action="'.route('decora.logout').'"', false);
    }

    public function test_login_form_shows_placeholder_only_when_configured(): void
    {
        config(['dekorasi.login_placeholder.email' => 'contoh@dekorasi.local']);

        $this->get('/masuk')->assertSee('placeholder="contoh@dekorasi.local"', false);

        config(['dekorasi.login_placeholder.email' => null]);

        $this->get('/masuk')->assertDontSee('contoh@dekorasi.local');
    }
}
