<?php

namespace Tests\Feature;

use App\Filament\Pages\ActivateLicense;
use App\Models\AppLicense;
use App\Models\User;
use App\Services\AppLicenseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AppLicenseTest extends TestCase
{
    use RefreshDatabase;

    private const CODE = 'ac15dc7f-6067-4f4a-b294-4344e44fcf59';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'dekorasi.license.enabled' => true,
            'dekorasi.license.server' => 'https://lisensi.test',
        ]);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'valid' => true,
            'status' => 'active',
            'message' => 'Item Purchase Code valid.',
            'code' => self::CODE,
            'company_name' => 'PT Dekorasi Contoh',
            'package' => 'ERP Dekorasi',
            'domain' => 'dekorasi.test',
            'starts_at' => now()->subDay()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
        ], $overrides);
    }

    public function test_activation_stores_license_from_server(): void
    {
        Http::fake(['lisensi.test/*' => Http::response($this->validPayload())]);

        $result = app(AppLicenseService::class)->activate(self::CODE, 'dekorasi.test');

        $this->assertTrue($result['valid']);
        $this->assertDatabaseHas('app_licenses', ['code' => self::CODE, 'status' => 'active']);
        Http::assertSent(fn ($request) => $request['code'] === self::CODE && $request['bind'] === true);
    }

    public function test_invalid_code_is_not_stored(): void
    {
        Http::fake(['lisensi.test/*' => Http::response([
            'valid' => false,
            'status' => 'invalid',
            'message' => 'Item Purchase Code tidak ditemukan.',
        ], 422)]);

        $result = app(AppLicenseService::class)->activate(self::CODE, 'dekorasi.test');

        $this->assertFalse($result['valid']);
        $this->assertDatabaseCount('app_licenses', 0);
    }

    public function test_unreachable_server_reports_unreachable(): void
    {
        Http::fake(fn () => throw new \RuntimeException('timeout'));

        $result = app(AppLicenseService::class)->activate(self::CODE, 'dekorasi.test');

        $this->assertFalse($result['valid']);
        $this->assertSame('unreachable', $result['status']);
    }

    public function test_license_within_grace_stays_valid_when_server_is_down(): void
    {
        AppLicense::query()->create([
            'code' => self::CODE,
            'status' => 'active',
            'starts_at' => now()->subDay()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
            'last_verified_at' => now()->subDays(2),
        ]);
        Http::fake(fn () => throw new \RuntimeException('timeout'));

        $this->assertTrue(app(AppLicenseService::class)->status(true, true)['valid']);
    }

    public function test_license_past_grace_is_blocked_when_server_is_down(): void
    {
        AppLicense::query()->create([
            'code' => self::CODE,
            'status' => 'active',
            'starts_at' => now()->subDay()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
            'last_verified_at' => now()->subDays(30),
        ]);
        Http::fake(fn () => throw new \RuntimeException('timeout'));

        $status = app(AppLicenseService::class)->status(true, true);

        $this->assertFalse($status['valid']);
        $this->assertSame('unverified', $status['status']);
    }

    public function test_revoked_license_is_blocked_after_reverify(): void
    {
        AppLicense::query()->create([
            'code' => self::CODE,
            'status' => 'active',
            'starts_at' => now()->subDay()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
            'last_verified_at' => now()->subDays(1),
        ]);
        Http::fake(['lisensi.test/*' => Http::response([
            'valid' => false,
            'status' => 'revoked',
            'message' => 'Item Purchase Code sudah dicabut.',
        ], 422)]);

        $this->assertFalse(app(AppLicenseService::class)->status(true, true)['valid']);
    }

    public function test_disabled_license_does_not_block_admin(): void
    {
        config(['dekorasi.license.enabled' => false]);

        $this->get('/admin/login')->assertRedirect(route('decora.login'));
    }

    public function test_admin_is_redirected_to_license_page_when_missing(): void
    {
        $this->seed();
        $user = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'Super Admin'))->firstOrFail();

        $this->actingAs($user)->get('/admin')->assertRedirect(route('filament.admin.pages.license'));
    }

    public function test_license_page_renders_and_activates(): void
    {
        $this->seed();
        $user = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'Super Admin'))->firstOrFail();

        Http::fake(['lisensi.test/*' => Http::response($this->validPayload())]);

        $this->actingAs($user)->get('/admin/license')
            ->assertOk()
            ->assertSee('Item Purchase Code')
            ->assertSee('Masa berlaku');

        Livewire::actingAs($user)
            ->test(ActivateLicense::class)
            ->set('data.code', self::CODE)
            ->call('activate')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('app_licenses', ['code' => self::CODE, 'status' => 'active']);
    }

    public function test_license_page_shows_nonaktif_when_check_is_off(): void
    {
        $this->seed();
        config(['dekorasi.license.enabled' => false]);
        $user = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'Super Admin'))->firstOrFail();

        $this->actingAs($user)->get('/admin/license')
            ->assertOk()
            ->assertSee('Nonaktif')
            ->assertDontSee('Tidak aktif');
    }

    public function test_form_is_disabled_once_license_is_active(): void
    {
        $this->seed();
        $user = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'Super Admin'))->firstOrFail();
        AppLicense::query()->create([
            'code' => self::CODE,
            'status' => 'active',
            'starts_at' => now()->subDay()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
            'last_verified_at' => now(),
        ]);
        Http::fake(['lisensi.test/*' => Http::response($this->validPayload())]);

        $html = $this->actingAs($user)->get('/admin/license')->assertOk()->getContent();

        preg_match('/<input[^>]*id="form\.code"[^>]*>/', $html, $input);
        $this->assertNotEmpty($input, 'Input kode tidak ditemukan.');
        $this->assertStringContainsString('disabled', $input[0]);
    }
}
