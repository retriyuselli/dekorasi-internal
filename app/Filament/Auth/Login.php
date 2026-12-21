<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\Login as BaseLogin;

/**
 * Halaman login Filament tidak dipakai lagi. Semua login lewat /masuk (modal di landing dan halaman login DECORA).
 */
class Login extends BaseLogin
{
    public function mount(): void
    {
        $this->redirect(route('decora.login'), navigate: false);
    }
}
