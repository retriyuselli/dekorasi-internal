<?php

namespace App\Policies;

class PaymentPolicy extends ChecksShieldPermissions
{
    protected function subject(): string
    {
        return 'Payment';
    }
}
