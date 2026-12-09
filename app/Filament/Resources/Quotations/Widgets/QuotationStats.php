<?php

namespace App\Filament\Resources\Quotations\Widgets;

use App\Enums\QuotationStatus;
use App\Models\Quotation;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class QuotationStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total penawaran', (string) Quotation::query()->count()),
            Stat::make('Draf', (string) Quotation::query()->where('status', QuotationStatus::Draft)->count()),
            Stat::make('Menunggu keputusan', (string) Quotation::query()->where('status', QuotationStatus::Sent)->count()),
            Stat::make('Disetujui', (string) Quotation::query()->where('status', QuotationStatus::Approved)->count()),
        ];
    }
}
