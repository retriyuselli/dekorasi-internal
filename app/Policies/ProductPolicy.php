<?php

namespace App\Policies;

class ProductPolicy extends ChecksShieldPermissions
{
    protected function subject(): string
    {
        return 'Product';
    }
}
