<?php

namespace App\Policies;

class QuotationPolicy extends ChecksShieldPermissions
{
    protected function subject(): string
    {
        return 'Quotation';
    }
}
