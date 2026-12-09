<?php

namespace App\Policies;

class ProjectPolicy extends ChecksShieldPermissions
{
    protected function subject(): string
    {
        return 'Project';
    }
}
