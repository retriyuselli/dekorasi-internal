<?php

namespace App\Filament\Resources\Quotations;

use App\Enums\QuotationStatus;
use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Quotations\Pages\CreateQuotation;
use App\Filament\Resources\Quotations\Pages\EditQuotation;
use App\Filament\Resources\Quotations\Pages\ListQuotations;
use App\Filament\Resources\Quotations\Pages\ViewQuotation;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\VendorItem;
use App\Modules\Sales\Actions\CalculateDocumentTotals;
use App\Modules\Sales\Actions\CreateInvoiceFromQuotation;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class QuotationResource extends Resource
{
    protected static ?string $model = Quotation::class;

    protected static ?string $navigationLabel = 'Penawaran';

    protected static ?string $modelLabel = 'penawaran';

    protected static ?string $pluralModelLabel = 'Penawaran';

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan & Proyek';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'number';

    public static function canEdit(Model $record): bool
    {
        return $record instanceof Quotation
            && $record->status->isEditable()
            && parent::canEdit($record);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data penawaran')
                    ->description('Pilih proyek, status, dan masa berlaku. Nomor dibuat otomatis setelah disimpan.')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->schema([
                        Select::make('project_id')
                            ->label('Proyek')
                            ->relationship('project', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->native(false),
                        Select::make('status')
                            ->label('Status')
                            ->options(QuotationStatus::options())
                            ->default(QuotationStatus::Draft->value)
                            ->required()
                            ->native(false)
                            ->helperText('Setelah disetujui, penawaran tidak bisa diubah lagi.'),
                        DatePicker::make('issue_date')
                            ->label('Tanggal penawaran')
                            ->default(now())
                            ->required()
                            ->native(false)
                            ->displayFormat('d M Y'),
                        DatePicker::make('valid_until')
                            ->label('Berlaku sampai')
                            ->native(false)
                            ->displayFormat('d M Y'),
                        TextInput::make('discount')
                            ->label('Diskon')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->prefix('Rp')
                            ->live(onBlur: true),
                        TextInput::make('tax_percent')
                            ->label('PPN')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->default(0)
                            ->suffix('%')
                            ->live(onBlur: true),
                        Textarea::make('terms')
                            ->label('Syarat & ketentuan')
                            ->rows(3)
                            ->columnSpanFull(),
                        Textarea::make('notes')
                            ->label('Catatan internal')
                            ->helperText('Tidak ikut tercetak pada penawaran.')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])
                    ->columns(['default' => 1, 'md' => 2]),

                Section::make('Rincian harga')
                    ->description('Pilih dari harga vendor agar harga jual dan modal terisi otomatis, lalu sesuaikan bila perlu.')
                    ->icon(Heroicon::OutlinedListBullet)
                    ->schema([
                        Repeater::make('items')
                            ->label('Baris')
                            ->live()
                            ->defaultItems(1)
                            ->addActionLabel('Tambah baris')
                            ->reorderable(false)
                            ->columns(['default' => 1, 'sm' => 2, 'xl' => 6])
                            ->schema([
                                Select::make('vendor_item_id')
                                    ->label('Dari harga vendor')
                                    ->options(fn (): array => VendorItem::query()->orderBy('name')->pluck('name', 'id')->all())
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(function (Set $set, $state): void {
                                        $vendorItem = filled($state) ? VendorItem::query()->find($state) : null;

                                        if ($vendorItem) {
                                            $set('description', $vendorItem->name);
                                            $set('unit_price', (float) $vendorItem->sell_price);
                                            $set('cost_price', (float) $vendorItem->cost_price);
                                        }
                                    })
                                    ->columnSpan(['default' => 1, 'sm' => 2, 'xl' => 2]),
                                TextInput::make('description')
                                    ->label('Uraian')
                                    ->maxLength(255)
                                    ->columnSpan(['default' => 1, 'sm' => 2, 'xl' => 2]),
                                TextInput::make('quantity')
                                    ->label('Jumlah')
                                    ->numeric()
                                    ->minValue(0.01)
                                    ->default(1)
                                    ->live(onBlur: true),
                                TextInput::make('unit_price')
                                    ->label('Harga jual')
                                    ->numeric()
                                    ->minValue(0)
                                    ->default(0)
                                    ->prefix('Rp')
                                    ->live(onBlur: true),
                                TextInput::make('cost_price')
                                    ->label('Harga modal')
                                    ->helperText('Internal')
                                    ->numeric()
                                    ->minValue(0)
                                    ->default(0)
                                    ->prefix('Rp'),
                            ]),
                        Placeholder::make('summary')
                            ->label('Ringkasan')
                            ->content(fn (Get $get): HtmlString => self::summaryHtml($get)),
                    ]),
            ])
            ->columns(1);
    }

    /**
     * Ringkasan total yang ikut berubah saat baris atau diskon diubah.
     */
    public static function summaryHtml(Get $get): HtmlString
    {
        $totals = CalculateDocumentTotals::execute(
            $get('items') ?? [],
            $get('discount'),
            $get('tax_percent'),
        );

        $row = fn (string $label, string $value): string => '<div class="decora-summary-row"><span>'.e($label).'</span><strong>'.e($value).'</strong></div>';

        return new HtmlString(
            '<div class="decora-summary">'
            .$row('Subtotal', Money::rupiah($totals['subtotal']))
            .$row('Diskon', Money::rupiah($totals['discount']))
            .$row('PPN', Money::rupiah($totals['tax_amount']))
            .'<div class="decora-summary-row decora-summary-total"><span>Total</span><strong>'.e(Money::rupiah($totals['total'])).'</strong></div>'
            .'</div>'
        );
    }

    /**
     * Menghitung ulang total dan menyiapkan baris agar disimpan terpisah.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: array<string, mixed>, 1: list<array<string, mixed>>}
     */
    public static function splitForSave(array $data): array
    {
        $totals = CalculateDocumentTotals::execute(
            $data['items'] ?? [],
            $data['discount'] ?? 0,
            $data['tax_percent'] ?? 0,
        );

        unset($data['items']);

        $data['discount'] = $totals['discount'];
        $data['subtotal'] = $totals['subtotal'];
        $data['tax_amount'] = $totals['tax_amount'];
        $data['total'] = $totals['total'];

        return [$data, $totals['lines']];
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data penawaran')
                    ->schema([
                        TextEntry::make('number')->label('Nomor'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (QuotationStatus $state): string => $state->label())
                            ->color(fn (QuotationStatus $state): string => $state->color()),
                        TextEntry::make('project.name')
                            ->label('Proyek')
                            ->url(fn (Quotation $record): string => ProjectResource::getUrl('view', ['record' => $record->project_id])),
                        TextEntry::make('project.customer.name')->label('Pelanggan'),
                        TextEntry::make('issue_date')->label('Tanggal')->date('d M Y'),
                        TextEntry::make('valid_until')->label('Berlaku sampai')->date('d M Y')->placeholder('—'),
                        TextEntry::make('terms')->label('Syarat & ketentuan')->placeholder('—')->columnSpanFull(),
                        TextEntry::make('notes')->label('Catatan internal')->placeholder('—')->columnSpanFull(),
                    ])
                    ->columns(['default' => 1, 'md' => 2]),

                Section::make('Rincian harga')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('')
                            ->schema([
                                TextEntry::make('description')->label('Uraian'),
                                TextEntry::make('quantity')->label('Jumlah')->formatStateUsing(fn ($state): string => Money::quantity($state)),
                                TextEntry::make('unit_price')->label('Harga jual')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                                TextEntry::make('line_total')->label('Jumlah harga')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                                TextEntry::make('cost_price')->label('Harga modal (internal)')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                            ])
                            ->columns(5),
                        TextEntry::make('subtotal')->label('Subtotal')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                        TextEntry::make('discount')->label('Diskon')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                        TextEntry::make('tax_percent')->label('PPN')->formatStateUsing(fn ($state): string => Money::quantity($state).'%'),
                        TextEntry::make('tax_amount')->label('Nilai PPN')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                        TextEntry::make('total')->label('Total')->weight('bold')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                        TextEntry::make('gross_profit')
                            ->label('Laba kotor (internal)')
                            ->state(fn (Quotation $record): float => $record->grossProfit())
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
                    ->formatStateUsing(fn (QuotationStatus $state): string => $state->label())
                    ->color(fn (QuotationStatus $state): string => $state->color()),
                TextColumn::make('issue_date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('total')->label('Total')->formatStateUsing(fn ($state): string => Money::rupiah($state))->sortable(),
            ])
            ->defaultSort('issue_date', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Status')->options(QuotationStatus::options()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make(),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function printAction(): Action
    {
        return Action::make('print')
            ->label('Cetak')
            ->icon(Heroicon::OutlinedPrinter)
            ->url(fn (Quotation $record): string => route('decora.print.quotation', $record))
            ->openUrlInNewTab();
    }

    public static function invoiceAction(): Action
    {
        return Action::make('createInvoice')
            ->label('Buat invoice')
            ->icon(Heroicon::OutlinedReceiptPercent)
            ->requiresConfirmation()
            ->modalHeading('Buat invoice dari penawaran')
            ->modalDescription('Isi dan total penawaran disalin ke invoice baru. Penawaran yang sudah diinvoice tidak bisa diinvoice lagi.')
            ->visible(fn (Quotation $record): bool => self::canCreateInvoice($record))
            ->action(function (Quotation $record) {
                $invoice = app(CreateInvoiceFromQuotation::class)->execute($record);

                return redirect(InvoiceResource::getUrl('view', ['record' => $invoice]));
            });
    }

    public static function canCreateInvoice(Quotation $record): bool
    {
        $user = auth()->user();

        return $record->status === QuotationStatus::Approved
            && ! Invoice::query()->where('quotation_id', $record->id)->exists()
            && (bool) $user?->can('create', Invoice::class);
    }

    public static function getRelations(): array
    {
        return [
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuotations::route('/'),
            'create' => CreateQuotation::route('/create'),
            'view' => ViewQuotation::route('/{record}'),
            'edit' => EditQuotation::route('/{record}/edit'),
        ];
    }
}
