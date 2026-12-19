<?php

namespace App\Filament\Resources\Quotations\Pages;

use App\Filament\Resources\Quotations\QuotationResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;

class PrintQuotation extends Page
{
    use InteractsWithRecord;

    protected static string $resource = QuotationResource::class;

    protected static ?string $title = 'Cetak penawaran';

    protected string $view = 'filament.quotations.print';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('buka_tab_baru')
                ->label('Buka di tab baru')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->url(fn (): string => route('decora.print.quotation', $this->getRecord()))
                ->openUrlInNewTab(),
        ];
    }
}
