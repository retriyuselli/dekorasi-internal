<?php

namespace App\Policies;

use App\Models\NotaDinas;
use App\Models\User;

class NotaDinasPolicy extends ChecksShieldPermissions
{
    protected function subject(): string
    {
        return 'NotaDinas';
    }

    public function delete(User $user, mixed $model): bool
    {
        return $model instanceof NotaDinas && $model->isDraft() && $this->allows($user, 'delete');
    }
}
