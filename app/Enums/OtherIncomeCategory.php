<?php

namespace App\Enums;

enum OtherIncomeCategory: string
{
    case Rental = 'sewa_barang';
    case Service = 'jasa';
    case BankInterest = 'bunga_bank';
    case Other = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Rental => 'Sewa barang',
            self::Service => 'Jasa tambahan',
            self::BankInterest => 'Bunga bank',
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
