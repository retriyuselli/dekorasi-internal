<?php

namespace App\Filament\Resources\Invoices;

use App\Enums\InvoiceStatus;
use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Filament\Resources\Invoices\RelationManagers\PaymentsRelationManager;
use App\Filament\Resources\Quotations\QuotationResource;
use App\Models\Invoice;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static ?string $navigationLabel = 'Invoice';

    protected static ?string $modelLabel = 'invoice';

    protected static ?string $pluralModelLabel = 'Invoice';

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan & Proyek';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'number';

    /**
     * Invoice dibuat dari penawaran yang disetujui, bukan dari menu ini.
     */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data invoice')->icon(Heroicon::OutlinedReceiptPercent)
                    ->schema([
                        TextEntry::make('number')->label('Nomor'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (InvoiceStatus $state): string => $state->label())
                            ->color(fn (InvoiceStatus $state): string => $state->color()),
                        TextEntry::make('project.name')->label('Proyek'),
                        TextEntry::make('project.customer.name')->label('Pelanggan'),
                        TextEntry::make('quotation.number')
                            ->label('Dari penawaran')
                            ->placeholder('—')
                            ->url(fn (Invoice $record): ?string => $record->quotation
                                ? QuotationResource::getUrl('view', ['record' => $record->quotation])
                                : null),
                        TextEntry::make('issue_date')->label('Tanggal invoice')->date('d M Y'),
                        TextEntry::make('due_date')->label('Jatuh tempo')->date('d M Y')->placeholder('—'),
                        TextEntry::make('terms')->label('Syarat & ketentuan')->placeholder('—')->columnSpanFull(),
                        TextEntry::make('notes')->label('Catatan internal')->placeholder('—')->columnSpanFull(),
                    ])
                    ->columns(['default' => 1, 'md' => 2]),

                Section::make('Rincian tagihan')->icon(Heroicon::OutlinedListBullet)
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('')
                            ->schema([
                                TextEntry::make('description')->label('Uraian'),
                                TextEntry::make('quantity')->label('Jumlah')->formatStateUsing(fn ($state): string => Money::quantity($state)),
                                TextEntry::make('unit_price')->label('Harga')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                                TextEntry::make('line_total')->label('Jumlah harga')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                            ])
                            ->columns(4),
                        TextEntry::make('subtotal')->label('Subtotal')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                        TextEntry::make('discount')->label('Diskon')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                        TextEntry::make('tax_amount')->label('PPN')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                        TextEntry::make('total')->label('Total tagihan')->weight('bold')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                        TextEntry::make('paid_amount')->label('Sudah dibayar')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                        TextEntry::make('balance')
                            ->label('Sisa tagihan')
                            ->state(fn (Invoice $record): float => $record->balance())
                            ->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                    ])
                    ->columns(2),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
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
