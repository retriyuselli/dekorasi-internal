<?php

namespace App\Policies;

class PaymentMethodAccountPolicy extends ChecksShieldPermissions
{
    protected function subject(): string
    {
        return 'PaymentMethodAccount';
    }
}
