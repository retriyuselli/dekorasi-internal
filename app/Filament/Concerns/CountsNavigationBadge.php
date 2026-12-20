<?php

namespace App\Filament\Concerns;

use Illuminate\Support\Facades\Cache;

/**
 * Badge menu sidebar berisi jumlah data. Hasilnya di-cache 60 detik agar sidebar tidak menghitung ulang tiap halaman.
 */
trait CountsNavigationBadge
{
    public static function getNavigationBadge(): ?string
    {
        $modelClass = static::getModel();
        $table = (new $modelClass)->getTable();

        return (string) Cache::remember(
            'nav:'.$table.':count',
            60,
            fn (): int => (int) $modelClass::query()->count()
        );
    }
}
