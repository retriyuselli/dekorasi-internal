<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case New = 'baru';
    case Confirmed = 'dikonfirmasi';
    case InProgress = 'berjalan';
    case Done = 'selesai';
    case Cancelled = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Baru',
            self::Confirmed => 'Dikonfirmasi',
            self::InProgress => 'Berjalan',
            self::Done => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::New => 'gray',
            self::Confirmed => 'info',
            self::InProgress => 'warning',
            self::Done => 'success',
            self::Cancelled => 'danger',
        };
    }

    /**
     * Status yang acaranya belum selesai atau dibatalkan.
     *
     * @return list<self>
     */
    public static function openCases(): array
    {
        return [self::New, self::Confirmed, self::InProgress];
    }

    /**
     * Status yang sudah dikonfirmasi dan sedang dikerjakan.
     *
     * @return list<self>
     */
    public static function activeCases(): array
    {
        return [self::Confirmed, self::InProgress];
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
