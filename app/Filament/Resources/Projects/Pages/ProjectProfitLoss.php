<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;

class ProjectProfitLoss extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ProjectResource::class;

    protected static ?string $title = 'Laba rugi proyek';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected string $view = 'filament.projects.profit-loss';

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
            ProjectResource::createInvoiceAction(),
            Action::make('unduh_pdf')
                ->label('Unduh PDF')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->url(fn (): string => route('decora.print.project.profit-loss', $this->getRecord()))
                ->openUrlInNewTab(),
            Action::make('invoice_pdf')
                ->label('Invoice')
                ->icon(Heroicon::OutlinedDocumentText)
                ->url(fn (): string => route('decora.print.project.invoice.file', $this->getRecord()))
                ->visible(fn (): bool => Invoice::query()->where('project_id', $this->getRecord()->id)->exists()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'pl' => $this->getRecord()->profitLoss(),
            'payments' => $this->getRecord()->payments()->get(),
        ];
    }
}
