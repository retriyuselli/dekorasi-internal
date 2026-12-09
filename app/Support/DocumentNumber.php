<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

final class DocumentNumber
{
    /**
     * Nomor berurutan per bulan, misalnya PNW-202612-0001.
     *
     * @param  class-string<Model>  $modelClass
     */
    public static function next(string $modelClass, string $column, string $prefix): string
    {
        $stem = $prefix.'-'.now()->format('Ym').'-';

        $last = $modelClass::query()
            ->withTrashed()
            ->where($column, 'like', $stem.'%')
            ->orderByDesc($column)
            ->value($column);

        $next = $last ? ((int) substr((string) $last, -4)) + 1 : 1;

        return $stem.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
