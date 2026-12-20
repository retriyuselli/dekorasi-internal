<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DecoraProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_profile_page_outside_filament_shows_the_logged_in_user(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();

        $this->actingAs($admin)
            ->get('/profil')
            ->assertOk()
            ->assertSee($admin->name)
            ->assertSee($admin->email);
    }

    public function test_profile_page_requires_login(): void
    {
        $this->get('/profil')->assertRedirect();
    }
}
