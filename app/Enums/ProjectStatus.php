<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Pending = 'pending';
    case InProgress = 'berjalan';
    case Done = 'selesai';
    case Cancelled = 'cancel';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::InProgress => 'Berjalan',
            self::Done => 'Selesai',
            self::Cancelled => 'Cancel',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'gray',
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
        return [self::Pending, self::InProgress];
    }

    /**
     * Proyek yang sedang aktif dikerjakan (sama dengan status terbuka).
     *
     * @return list<self>
     */
    public static function activeCases(): array
    {
        return self::openCases();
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
