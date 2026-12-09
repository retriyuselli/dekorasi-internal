<?php

namespace App\Policies;

class InvoicePolicy extends ChecksShieldPermissions
{
    protected function subject(): string
    {
        return 'Invoice';
    }
}
