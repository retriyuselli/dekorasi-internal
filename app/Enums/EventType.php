<?php

namespace App\Enums;

enum EventType: string
{
    case Pernikahan = 'pernikahan';
    case Gathering = 'gathering';
    case Pameran = 'pameran';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Pernikahan => 'Pernikahan',
            self::Gathering => 'Gathering',
            self::Pameran => 'Pameran',
            self::Lainnya => 'Lainnya',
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
