<?php

namespace App\Enums;

/**
 * Kategori Nota Dinas, sekaligus jenis pengeluaran yang membayarnya.
 */
enum NotaDinasCategory: string
{
    case Project = 'proyek';
    case Operational = 'operasional';
    case Other = 'lain';

    public function label(): string
    {
        return match ($this) {
            self::Project => 'Proyek',
            self::Operational => 'Operasional',
            self::Other => 'Lain-lain',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])
            ->all();
    }
}
