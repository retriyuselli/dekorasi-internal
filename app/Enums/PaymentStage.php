<?php

namespace App\Enums;

enum PaymentStage: string
{
    case DownPayment = 'dp';
    case Settlement = 'pelunasan';
    case Full = 'penuh';

    public function label(): string
    {
        return match ($this) {
            self::DownPayment => 'DP',
            self::Settlement => 'Pelunasan',
            self::Full => 'Bayar penuh',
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
