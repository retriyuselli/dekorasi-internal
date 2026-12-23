<?php

namespace App\Policies;

class ExpensePolicy extends ChecksShieldPermissions
{
    protected function subject(): string
    {
        return 'Expense';
    }
}
