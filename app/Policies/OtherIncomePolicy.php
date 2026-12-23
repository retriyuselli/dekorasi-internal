<?php

namespace App\Policies;

class OtherIncomePolicy extends ChecksShieldPermissions
{
    protected function subject(): string
    {
        return 'OtherIncome';
    }
}
