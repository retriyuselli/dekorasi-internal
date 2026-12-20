<?php

namespace App\Filament\Resources\Invoices;

use App\Enums\InvoiceStatus;
use App\Filament\Concerns\CountsNavigationBadge;
use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Filament\Resources\Invoices\RelationManagers\PaymentsRelationManager;
use App\Models\Invoice;
use App\Models\Project;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class InvoiceResource extends Resource
{
    use CountsNavigationBadge;

    protected static ?string $model = Invoice::class;

    protected static ?string $navigationLabel = 'Invoice';

    protected static ?string $modelLabel = 'invoice';

    protected static ?string $pluralModelLabel = 'Invoice';

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan & Proyek';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'number';

    /**
     * Invoice dibuat dari penawaran yang disetujui, bukan dari menu ini.
     */
    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * Daftar invoice dihapus dari menu; invoice dibuka dari halaman proyek.
     */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data invoice')->icon(Heroicon::OutlinedReceiptPercent)
                    ->schema([
                        Placeholder::make('number')->label('Nomor')->content(fn (?Invoice $record): string => (string) $record?->number),
                        Placeholder::make('status')->label('Status')->content(fn (?Invoice $record): string => $record?->status?->label() ?? '-'),
                        Placeholder::make('project')->label('Proyek')->content(fn (?Invoice $record): string => (string) $record?->project?->name),
                        Placeholder::make('prospect')->label('Prospek')->content(fn (?Invoice $record): string => (string) $record?->project?->prospect?->name),
                        Placeholder::make('quotation')->label('Dari penawaran')->content(fn (?Invoice $record): string => (string) $record?->quotation?->number ?: '—'),
                        Placeholder::make('issue_date')->label('Tanggal invoice')->content(fn (?Invoice $record): string => $record?->issue_date?->format('d M Y') ?? '-'),
                        Placeholder::make('due_date')->label('Jatuh tempo')->content(fn (?Invoice $record): string => $record?->due_date?->format('d M Y') ?? '—'),
                        Placeholder::make('terms')->label('Syarat & ketentuan')->content(fn (?Invoice $record): string => (string) ($record?->terms ?: '—'))->columnSpanFull(),
                        Placeholder::make('notes')->label('Catatan internal')->content(fn (?Invoice $record): string => (string) ($record?->notes ?: '—'))->columnSpanFull(),
                    ])
                    ->columns(['default' => 1, 'md' => 2]),

                Section::make('Rincian tagihan')->icon(Heroicon::OutlinedListBullet)
                    ->schema([
                        Repeater::make('items')
                            ->label('Baris')
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['description'] ?? null)
                            ->collapseAllAction(fn (Action $action): Action => $action->label('Ciutkan semua'))
                            ->expandAllAction(fn (Action $action): Action => $action->label('Perluas semua'))
                            ->schema([
                                TextInput::make('description')->label('Uraian'),
                                TextInput::make('quantity')->label('Jumlah')->formatStateUsing(fn ($state): string => Money::quantity($state)),
                                TextInput::make('unit_price')->label('Harga')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                                TextInput::make('line_total')->label('Jumlah harga')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                            ])
                            ->columns(4),
                        Placeholder::make('totals')
                            ->label('Ringkasan')
                            ->content(fn (?Invoice $record): HtmlString => new HtmlString(
                                '<div class="text-sm leading-7">'
                                .'Subtotal: <strong>'.e(Money::rupiah($record?->subtotal)).'</strong><br>'
                                .'Diskon: <strong>'.e(Money::rupiah($record?->discount)).'</strong><br>'
                                .'PPN: <strong>'.e(Money::rupiah($record?->tax_amount)).'</strong><br>'
                                .'Total tagihan: <strong>'.e(Money::rupiah($record?->total)).'</strong><br>'
                                .'Sudah dibayar: <strong>'.e(Money::rupiah($record?->paid_amount)).'</strong><br>'
                                .'Sisa tagihan: <strong>'.e(Money::rupiah($record?->balance())).'</strong>'
                                .'</div>'
                            )),
                    ]),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->filtersLayout(FiltersLayout::Modal)
            ->stackedOnMobile()
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable(),
                TextColumn::make('project.name')->label('Proyek')->searchable()->wrap(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (InvoiceStatus $state): string => $state->label())
                    ->color(fn (InvoiceStatus $state): string => $state->color()),
                TextColumn::make('issue_date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('due_date')->label('Jatuh tempo')->date('d M Y')->placeholder('—')->sortable(),
                TextColumn::make('total')->label('Total')->formatStateUsing(fn ($state): string => Money::rupiah($state))->sortable(),
            ])
            ->defaultSort('issue_date', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Status')->options(InvoiceStatus::options()),
                SelectFilter::make('project_id')->label('Proyek')->options(fn (): array => Project::query()->orderBy('name')->pluck('name', 'id')->all()),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                ]),
            ]);
    }

    public static function printAction(): Action
    {
        return Action::make('print')
            ->label('Cetak')
            ->icon(Heroicon::OutlinedPrinter)
            ->url(fn (Invoice $record): string => route('decora.print.invoice', $record))
            ->openUrlInNewTab();
    }

    public static function getRelations(): array
    {
        return [
            PaymentsRelationManager::class,
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoices::route('/'),
            'view' => ViewInvoice::route('/{record}'),
        ];
    }
}
