<?php

namespace Tests\Feature;

use App\Enums\QuotationStatus;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DecoraAccountAndQuotationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_user_can_update_name_and_email_without_filament(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();

        $this->actingAs($admin)
            ->put('/profil', ['name' => 'Super Admin Baru', 'email' => 'admin@dekorasi.local'])
            ->assertRedirect('/profil');

        $this->assertSame('Super Admin Baru', $admin->fresh()->name);
    }

    public function test_password_change_requires_current_password(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();

        $this->actingAs($admin)
            ->from('/profil/edit')
            ->put('/profil', [
                'name' => $admin->name,
                'email' => $admin->email,
                'current_password' => 'salah-sekali',
                'password' => 'kata-sandi-baru',
                'password_confirmation' => 'kata-sandi-baru',
            ])
            ->assertSessionHasErrors('current_password');
    }

    public function test_quotation_list_and_detail_are_available_outside_filament(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();
        $quotation = Quotation::query()->firstOrFail();

        $this->actingAs($admin)->get('/penawaran')->assertOk()->assertSee($quotation->number);
        $this->actingAs($admin)->get('/penawaran/'.$quotation->id)->assertOk()->assertSee('Rincian');
    }

    public function test_quotation_status_moves_forward_only(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();
        $quotation = Quotation::query()->where('status', QuotationStatus::Sent)->firstOrFail();

        $this->actingAs($admin)
            ->post('/penawaran/'.$quotation->id.'/status', ['status' => 'disetujui'])
            ->assertSessionHas('status');

        $this->assertSame(QuotationStatus::Approved, $quotation->fresh()->status);

        $this->actingAs($admin)
            ->post('/penawaran/'.$quotation->id.'/status', ['status' => 'ditolak'])
            ->assertSessionHas('error');
    }
}
