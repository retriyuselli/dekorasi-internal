<?php

namespace App\Policies;

use App\Models\User;

/**
 * Rincian hanya dibaca dari menu Detail Nota Dinas; diisi lewat form Nota Dinas.
 */
class NotaDinasDetailPolicy extends ChecksShieldPermissions
{
    protected function subject(): string
    {
        return 'NotaDinas';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, mixed $model): bool
    {
        return false;
    }

    public function delete(User $user, mixed $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
