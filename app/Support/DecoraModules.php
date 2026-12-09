<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

final class DecoraModules
{
    public static function inventory(): bool
    {
        return Schema::hasTable('inventory_items');
    }
}
