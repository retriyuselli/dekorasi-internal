<?php

namespace App\Services;

use App\Models\AppLicense;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AppLicenseService
{
    private const BLOCKING_STATUSES = ['expired', 'revoked', 'invalid', 'domain_mismatch'];

    public function isEnabled(): bool
    {
        return (bool) config('dekorasi.license.enabled');
    }

    public function current(): ?AppLicense
    {
        if (! Schema::hasTable('app_licenses')) {
            return null;
        }

        return AppLicense::query()->latest('id')->first();
    }

    /**
     * @return array{valid: bool, status: string, message: string, license: ?AppLicense, days_remaining: ?int}
     */
    public function status(bool $reverify = true, bool $force = false): array
    {
        if (! $this->isEnabled()) {
            return [
                'valid' => true,
                'status' => 'disabled',
                'message' => 'Pemeriksaan lisensi nonaktif di lingkungan ini.',
                'license' => null,
                'days_remaining' => null,
            ];
        }

        $license = $this->current();

        if (! $license) {
            return [
                'valid' => false,
                'status' => 'missing',
                'message' => 'Aplikasi belum diaktivasi. Masukkan Item Purchase Code dari maknafinance.id.',
                'license' => null,
                'days_remaining' => null,
            ];
        }

        if ($reverify) {
            $license = $this->reverifyIfStale($license, $force) ?? $license;
        }

        if (in_array($license->status, self::BLOCKING_STATUSES, true)) {
            return $this->invalid($license, $license->last_message ?: 'Lisensi tidak valid.');
        }

        if (! $license->isWithinPeriod()) {
            return $this->invalid(
                $license,
                'Masa berlangganan telah berakhir pada '.$license->ends_at?->format('d M Y').'.',
                'expired',
            );
        }

        if ($this->isPastGrace($license)) {
            return $this->invalid(
                $license,
                'Lisensi belum bisa diverifikasi ulang ke maknafinance.id. Hubungi penyedia layanan.',
                'unverified',
            );
        }

        return [
            'valid' => true,
            'status' => $license->status ?: 'active',
            'message' => $license->last_message ?: 'Lisensi aktif.',
            'license' => $license,
            'days_remaining' => $license->daysRemaining(),
        ];
    }

    public function isValid(): bool
    {
        return $this->status()['valid'] === true;
    }

    /**
     * @return array{valid: bool, status: string, message: string, license: ?AppLicense, days_remaining: ?int}
     */
    public function activate(string $code, ?string $domain = null): array
    {
        try {
            $payload = $this->requestVerification($code, $domain, true);
        } catch (Throwable $e) {
            Log::warning('Gagal menghubungi server lisensi.', ['error' => $e->getMessage()]);

            return $this->unreachable();
        }

        if (! ($payload['valid'] ?? false)) {
            return [
                'valid' => false,
                'status' => (string) ($payload['status'] ?? 'invalid'),
                'message' => (string) ($payload['message'] ?? 'Item Purchase Code tidak valid.'),
                'license' => $this->current(),
                'days_remaining' => $this->current()?->daysRemaining(),
            ];
        }

        try {
            $license = $this->storeFromPayload($code, $payload, $domain);
        } catch (Throwable $e) {
            Log::error('Gagal menyimpan lisensi.', ['error' => $e->getMessage()]);

            return [
                'valid' => false,
                'status' => 'error',
                'message' => 'Aktivasi berhasil di server, tetapi gagal disimpan di aplikasi ini.',
                'license' => $this->current(),
                'days_remaining' => $this->current()?->daysRemaining(),
            ];
        }

        return [
            'valid' => true,
            'status' => (string) ($payload['status'] ?? 'active'),
            'message' => (string) ($payload['message'] ?? 'Aplikasi berhasil diaktivasi.'),
            'license' => $license,
            'days_remaining' => $license->daysRemaining(),
        ];
    }

    /**
     * @return array{valid: bool, status: string, message: string, license: ?AppLicense, days_remaining: ?int}
     */
    private function invalid(AppLicense $license, string $message, ?string $status = null): array
    {
        return [
            'valid' => false,
            'status' => $status ?? $license->status,
            'message' => $message,
            'license' => $license,
            'days_remaining' => $license->daysRemaining(),
        ];
    }

    /**
     * @return array{valid: bool, status: string, message: string, license: ?AppLicense, days_remaining: ?int}
     */
    private function unreachable(): array
    {
        $license = $this->current();

        return [
            'valid' => false,
            'status' => 'unreachable',
            'message' => 'Server lisensi tidak dapat dihubungi. Coba lagi beberapa saat.',
            'license' => $license,
            'days_remaining' => $license?->daysRemaining(),
        ];
    }

    private function isPastGrace(AppLicense $license): bool
    {
        if (! $license->last_verified_at) {
            return true;
        }

        $days = (int) config('dekorasi.license.grace_days', 7);

        return $license->last_verified_at->lt(now()->subDays($days));
    }

    private function reverifyIfStale(AppLicense $license, bool $force = false): ?AppLicense
    {
        if (! $force) {
            $hours = (int) config('dekorasi.license.reverify_hours', 6);
            $stale = ! $license->last_verified_at || $license->last_verified_at->lt(now()->subHours($hours));

            if (! $stale) {
                return $license;
            }
        }

        try {
            $payload = $this->requestVerification($license->code, $license->domain, false);
        } catch (Throwable $e) {
            Log::warning('Gagal verifikasi ulang lisensi.', ['error' => $e->getMessage()]);

            return $license;
        }

        if ($payload['valid'] ?? false) {
            return $this->storeFromPayload($license->code, $payload, $license->domain);
        }

        $status = (string) ($payload['status'] ?? 'invalid');

        if (in_array($status, self::BLOCKING_STATUSES, true)) {
            $license->forceFill([
                'status' => $status,
                'last_verified_at' => now(),
                'last_message' => $payload['message'] ?? $license->last_message,
            ])->save();

            return $license->refresh();
        }

        return $license;
    }

    /**
     * @return array<string, mixed>
     */
    private function requestVerification(string $code, ?string $domain, bool $bind): array
    {
        $url = config('dekorasi.license.server').config('dekorasi.license.verify_path');

        $response = Http::timeout(15)
            ->acceptJson()
            ->asJson()
            ->post($url, [
                'code' => trim($code),
                'domain' => $domain,
                'bind' => $bind,
            ]);

        $json = $response->json();

        if (! is_array($json)) {
            throw new \RuntimeException('Server lisensi tidak merespons JSON yang valid.');
        }

        return $json;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function storeFromPayload(string $code, array $payload, ?string $domain): AppLicense
    {
        $license = $this->current() ?? new AppLicense;

        $license->forceFill([
            'code' => $payload['code'] ?? $code,
            'company_name' => $payload['company_name'] ?? $license->company_name,
            'package' => $payload['package'] ?? $license->package,
            'domain' => $payload['domain'] ?? $domain,
            'starts_at' => $payload['starts_at'],
            'ends_at' => $payload['ends_at'],
            'status' => $payload['status'] ?? 'active',
            'activated_at' => $license->activated_at ?? now(),
            'last_verified_at' => now(),
            'last_message' => $payload['message'] ?? null,
        ])->save();

        return $license->refresh();
    }
}
