<?php

namespace App\Filament\Resources\Quotations;

use App\Enums\QuotationStatus;
use App\Filament\Concerns\CountsNavigationBadge;
use App\Filament\Forms\MoneyInput;
use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Quotations\Pages\CreateQuotation;
use App\Filament\Resources\Quotations\Pages\EditQuotation;
use App\Filament\Resources\Quotations\Pages\ListQuotations;
use App\Filament\Resources\Quotations\Pages\PrintQuotation;
use App\Filament\Resources\Quotations\Pages\ViewQuotation;
use App\Models\EventType;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Project;
use App\Models\Prospect;
use App\Models\Quotation;
use App\Modules\Sales\Actions\CalculateDocumentTotals;
use App\Modules\Sales\Actions\CreateProjectFromQuotation;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class QuotationResource extends Resource
{
    use CountsNavigationBadge;

    protected static ?string $model = Quotation::class;

    protected static ?string $navigationLabel = 'Penawaran';

    protected static ?string $modelLabel = 'penawaran';

    protected static ?string $pluralModelLabel = 'Penawaran';

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan & Proyek';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'number';

    /**
     * Alasan penawaran tidak bisa dihapus; null berarti boleh dihapus.
     */
    public static function deleteBlockedReason(Quotation $quotation): ?string
    {
        return $quotation->project_id !== null
            ? 'Tidak bisa dihapus: penawaran sudah jadi proyek.'
            : null;
    }

    public static function canEdit(Model $record): bool
    {
        if (! $record instanceof Quotation || ! parent::canEdit($record)) {
            return false;
        }

        // Penawaran yang sudah disetujui hanya bisa diubah Super Admin.
        return $record->status->isEditable()
            || (bool) auth()->user()?->hasRole('Super Admin');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Penawaran')->tabs([
                    Tab::make('Data penawaran')
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->schema([
                            Select::make('prospect_id')
                                ->label('Prospek')
                                ->helperText('Hanya prospek yang belum punya penawaran. Penawaran yang sudah disetujui hanya bisa diubah Super Admin.')
                                // Hanya prospek yang belum punya penawaran, plus prospek penawaran ini sendiri.
                                ->options(fn (?Quotation $record): array => Prospect::query()
                                    ->whereDoesntHave('quotations')
                                    ->when($record?->prospect_id, fn ($query, $id) => $query->orWhere('id', $id))
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all())
                                ->searchable()
                                ->required()
                                ->native(false)
                                ->live(),
                            Select::make('status')
                                ->label('Status')
                                ->options(QuotationStatus::options())
                                ->default(QuotationStatus::Draft->value)
                                ->required()
                                ->native(false)
                                ->helperText('Setelah disetujui, penawaran tidak bisa diubah lagi.'),
                            DatePicker::make('issue_date')
                                ->label('Tanggal penawaran')
                                ->default(fn () => now('Asia/Jakarta')->toDateString())
                                ->required()
                                ->native(false)
                                ->displayFormat('d M Y'),
                            DatePicker::make('valid_until')
                                ->label('Berlaku sampai')
                                ->native(false)
                                ->displayFormat('d M Y'),
                            MoneyInput::make('discount')
                                ->label('Diskon')
                                ->default(0)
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

                    Tab::make('Rincian harga')
                        ->icon(Heroicon::OutlinedListBullet)
                        ->schema([
                            Repeater::make('items')
                                ->label('Baris')
                                ->live()
                                ->defaultItems(1)
                                ->addActionLabel('Tambah baris')
                                ->reorderable(false)
                                ->collapsible()
                                ->itemLabel(fn (array $state): ?string => $state['description'] ?? null)
                                ->collapseAllAction(fn (Action $action): Action => $action->label('Ciutkan semua'))
                                ->expandAllAction(fn (Action $action): Action => $action->label('Perluas semua'))
                                ->columns(['default' => 1, 'md' => 6])
                                ->schema([
                                    Select::make('product_id')
                                        ->label('Produk')
                                        ->options(fn (): array => Product::query()->orderBy('name')->get()
                                            ->mapWithKeys(fn (Product $product): array => [$product->id => $product->name.' · '.Money::rupiah($product->sell_price)])
                                            ->all())
                                        ->searchable()
                                        ->native(false)
                                        ->live()
                                        ->afterStateUpdated(function (Set $set, $state): void {
                                            $product = filled($state) ? Product::query()->with('components.vendorItem')->find($state) : null;

                                            if ($product) {
                                                $set('description', $product->name);
                                                $set('unit_price', (float) $product->sell_price);
                                                $set('cost_price', (float) $product->costTotal());
                                            }
                                        })
                                        ->columnSpanFull(),
                                    TextInput::make('description')
                                        ->label('Uraian')
                                        ->maxLength(255)
                                        ->columnSpan(['default' => 1, 'md' => 4]),
                                    TextInput::make('quantity')
                                        ->label('Jumlah')
                                        ->numeric()
                                        ->minValue(0.01)
                                        ->default(1)
                                        ->columnSpan(['default' => 1, 'md' => 2])
                                        ->live(onBlur: true),
                                    MoneyInput::make('cost_price')
                                        ->label('Harga modal')
                                        ->helperText('Internal')
                                        ->default(0)
                                        ->columnSpan(['default' => 1, 'md' => 3]),
                                    MoneyInput::make('unit_price')
                                        ->label('Harga jual')
                                        ->default(0)
                                        ->columnSpan(['default' => 1, 'md' => 3])
                                        ->live(onBlur: true),
                                ]),
                        ]),

                    Tab::make('Ringkasan')
                        ->icon(Heroicon::OutlinedCalculator)
                        ->schema([
                            Placeholder::make('summary')
                                ->label('Ringkasan')
                                ->content(fn (Get $get): HtmlString => self::summaryHtml($get)),
                            Placeholder::make('gross_profit')
                                ->label('Laba kotor (internal)')
                                ->helperText('Hanya untuk tim. Tidak ikut tercetak.')
                                ->content(fn (?Quotation $record): string => Money::rupiah($record?->grossProfit()))
                                ->visible(fn (?Quotation $record): bool => filled($record)),
                        ]),
                    Tab::make('Dipakai di')
                        ->icon(Heroicon::OutlinedMapPin)
                        ->schema([
                            Placeholder::make('dipakai_di')
                                ->hiddenLabel()
                                ->content(fn (?Quotation $record): HtmlString => self::usageHtml($record))
                                ->columnSpanFull(),
                        ]),
                ]),
            ])
            ->columns(1);
    }

    /**
     * Proyek, invoice, dan alasan penghapusan penawaran ini.
     */
    public static function usageHtml(?Quotation $quotation): HtmlString
    {
        if ($quotation === null) {
            return new HtmlString('<p style="color:#6b7280;margin:0;">Simpan penawaran dulu untuk melihat keterkaitannya.</p>');
        }

        $project = $quotation->project
            ? '<a href="'.e(ProjectResource::getUrl('view', ['record' => $quotation->project])).'">'.e($quotation->project->name).'</a>'
            : '<span style="color:#6b7280;">Belum jadi proyek</span>';

        $invoices = Invoice::query()->where('quotation_id', $quotation->id)->get();
        $invoiceHtml = $invoices->isEmpty()
            ? '<span style="color:#6b7280;">Belum ada invoice</span>'
            : $invoices->map(fn (Invoice $invoice): string => '<a href="'.e(InvoiceResource::getUrl('view', ['record' => $invoice])).'">'.e($invoice->number).'</a>')->implode(', ');

        $reason = self::deleteBlockedReason($quotation);
        $deleteHtml = $reason !== null
            ? '<span style="color:#b45309;">'.e($reason).'</span>'
            : '<span style="color:#6b7280;">Penawaran ini boleh dihapus.</span>';

        return new HtmlString(
            '<div style="display:grid;gap:12px;font-size:14px;">'
            .'<div><div style="color:#6b7280;">Proyek</div><div>'.$project.'</div></div>'
            .'<div><div style="color:#6b7280;">Invoice</div><div>'.$invoiceHtml.'</div></div>'
            .'<div><div style="color:#6b7280;">Penghapusan</div><div>'.$deleteHtml.'</div></div>'
            .'</div>'
        );
    }

    /**
     * Baris penawaran dalam bentuk yang dipakai repeater, dipakai halaman lihat dan ubah.
     *
     * @return list<array<string, mixed>>
     */
    public static function formItems(Quotation $quotation): array
    {
        return $quotation->items
            ->map(fn ($item): array => [
                'product_id' => $item->product_id,
                'vendor_item_id' => $item->vendor_item_id,
                'description' => $item->description,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'cost_price' => (float) $item->cost_price,
            ])
            ->values()
            ->all();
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

    public static function table(Table $table): Table
    {
        return $table
            ->filtersLayout(FiltersLayout::Modal)
            ->stackedOnMobile()
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable(),
                TextColumn::make('prospect.name')->label('Prospek')->searchable()->wrap(),
                TextColumn::make('project.name')->label('Proyek')->placeholder('Belum dibuat')->wrap(),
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
                    DeleteAction::make()
                        ->disabled(fn (Quotation $record): bool => self::deleteBlockedReason($record) !== null)
                        ->tooltip(fn (Quotation $record): ?string => self::deleteBlockedReason($record)),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->accessSelectedRecords()
                        ->before(function (DeleteBulkAction $action): void {
                            $lines = $action->getSelectedRecords()
                                ->filter(fn (Quotation $quotation): bool => self::deleteBlockedReason($quotation) !== null)
                                ->map(fn (Quotation $quotation): string => e($quotation->number).': '.e(self::deleteBlockedReason($quotation)))
                                ->values();

                            if ($lines->isNotEmpty()) {
                                Notification::make()->warning()->title('Sebagian penawaran tidak bisa dihapus')
                                    ->body(new HtmlString($lines->implode('<br>')))->persistent()->send();
                            }
                        })
                        ->authorizeIndividualRecords(fn (Model $record): bool => ! $record instanceof Quotation || self::deleteBlockedReason($record) === null),
                    ForceDeleteBulkAction::make()
                        ->visible(fn ($livewire): bool => ($livewire->getTableFilterState('trashed')['value'] ?? null) === '0')
                        ->accessSelectedRecords()
                        ->before(function (ForceDeleteBulkAction $action): void {
                            $lines = $action->getSelectedRecords()
                                ->filter(fn (Quotation $quotation): bool => self::deleteBlockedReason($quotation) !== null)
                                ->map(fn (Quotation $quotation): string => e($quotation->number).': '.e(self::deleteBlockedReason($quotation)))
                                ->values();

                            if ($lines->isNotEmpty()) {
                                Notification::make()->warning()->title('Sebagian penawaran tidak bisa dihapus permanen')
                                    ->body(new HtmlString($lines->implode('<br>')))->persistent()->send();
                            }
                        })
                        ->authorizeIndividualRecords(fn (Model $record): bool => ! $record instanceof Quotation || self::deleteBlockedReason($record) === null),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function printAction(): Action
    {
        return Action::make('print')
            ->label('Details')
            ->icon(Heroicon::OutlinedPrinter)
            ->url(fn (Quotation $record): string => self::getUrl('cetak', ['record' => $record]));
    }

    public static function createProjectAction(): Action
    {
        return Action::make('createProject')
            ->label('Buat proyek')
            ->icon(Heroicon::OutlinedFolderPlus)
            ->modalHeading('Buat proyek dari penawaran')
            ->modalDescription('Proyek dibuat untuk prospek ini dan dihubungkan ke penawaran. Prospek otomatis berstatus Deal.')
            ->visible(fn (Quotation $record): bool => self::canCreateProject($record))
            ->schema([
                TextInput::make('name')->label('Nama acara')->required()->maxLength(255)
                    ->default(fn (Quotation $record): string => 'Acara '.$record->prospect->name),
                Select::make('event_type')->label('Jenis acara')->options(fn (): array => EventType::options())
                    ->createOptionForm([TextInput::make('name')->label('Nama jenis acara')->required()->maxLength(100)->rule(Rule::unique('event_types', 'name'))])
                    ->createOptionUsing(fn (array $data): string => EventType::query()->create(['name' => $data['name'], 'slug' => Str::slug($data['name'])])->slug)
                    ->required()->native(false),
                DatePicker::make('event_date')->label('Tanggal acara')->required()->native(false)->displayFormat('d M Y'),
                TextInput::make('venue')->label('Lokasi')->maxLength(255),
            ])
            ->action(function (Quotation $record, array $data): void {
                app(CreateProjectFromQuotation::class)->execute($record, $data);
            });
    }

    public static function canCreateProject(Quotation $record): bool
    {
        return $record->status === QuotationStatus::Approved
            && $record->project_id === null
            && (bool) auth()->user()?->can('create', Project::class);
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
            'cetak' => PrintQuotation::route('/{record}/cetak'),
        ];
    }
}
