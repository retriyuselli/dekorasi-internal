<?php

namespace App\Filament\Resources\Products;

use App\Filament\Concerns\CountsNavigationBadge;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\Pages\ViewProduct;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Quotations\QuotationResource;
use App\Filament\Resources\Vendors\VendorResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\VendorItem;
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
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class ProductResource extends Resource
{
    use CountsNavigationBadge;

    protected static ?string $model = Product::class;

    protected static ?string $navigationLabel = 'Produk';

    protected static ?string $modelLabel = 'produk';

    protected static ?string $pluralModelLabel = 'Produk';

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan & Proyek';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Placeholder::make('ringkasan_produk')
                    ->hiddenLabel()
                    ->content(fn (Get $get): HtmlString => self::summaryHtml($get))
                    ->columnSpanFull(),

                Tabs::make('Produk')->tabs([
                    Tab::make('Data produk')->icon(Heroicon::OutlinedCube)
                        ->schema([
                            Placeholder::make('intro_produk')
                                ->hiddenLabel()
                                ->content(new HtmlString('<p class="decora-hint">Produk adalah paket yang dijual ke klien. Isinya diambil dari harga vendor di tab Komponen vendor.</p>'))
                                ->columnSpanFull(),
                            TextInput::make('name')
                                ->label('Nama produk')
                                ->required()
                                ->maxLength(255),
                            Select::make('category_id')
                                ->label('Kategori')
                                ->options(fn (): array => Category::query()->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()
                                ->native(false)
                                ->createOptionForm([
                                    TextInput::make('name')->label('Nama kategori')->required()->maxLength(255),
                                    Toggle::make('is_active')->label('Aktif')->default(true),
                                ])
                                ->createOptionUsing(fn (array $data): int => Category::query()->create($data)->getKey()),
                            Textarea::make('description')
                                ->label('Deskripsi')
                                ->helperText('Ditampilkan pada penawaran sebagai uraian produk.')
                                ->rows(3)
                                ->columnSpanFull(),
                            Textarea::make('notes')
                                ->label('Catatan internal')
                                ->rows(2)
                                ->columnSpanFull(),
                        ])
                        ->columns(['default' => 1, 'md' => 2]),

                    Tab::make('Komponen vendor')->icon(Heroicon::OutlinedSquares2x2)
                        ->schema([
                            Placeholder::make('intro_komponen')
                                ->hiddenLabel()
                                ->content(new HtmlString('<p class="decora-hint">Pilih harga vendor yang membentuk produk ini. Modal dan harga jual tiap komponen dihitung dari jumlahnya.</p>'))
                                ->columnSpanFull(),
                            Repeater::make('components')
                                ->relationship()
                                ->label('Komponen')
                                ->live()
                                ->defaultItems(1)
                                ->addActionLabel('Tambah komponen')
                                ->reorderable(false)
                                ->collapsible()
                                ->collapseAllAction(fn (Action $action): Action => $action->label('Ciutkan semua'))
                                ->expandAllAction(fn (Action $action): Action => $action->label('Perluas semua'))
                                ->columns(['default' => 1, 'md' => 6])
                                ->itemLabel(function (?array $state): HtmlString {
                                    $vendorItem = filled($state['vendor_item_id'] ?? null)
                                        ? VendorItem::query()->find($state['vendor_item_id'])
                                        : null;

                                    if (! $vendorItem) {
                                        return new HtmlString('<span class="text-sm text-gray-500">Pilih harga vendor</span>');
                                    }

                                    $quantity = Money::amount($state['quantity'] ?? 1);

                                    return new HtmlString(
                                        '<span class="text-sm">'.e($vendorItem->name).' · <strong>'.e(Money::rupiah(Money::amount($vendorItem->sell_price) * $quantity)).'</strong></span>'
                                    );
                                })
                                ->extraItemActions([
                                    Action::make('buka_vendor')
                                        ->label('Buka vendor')
                                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                                        ->iconButton()
                                        ->color('gray')
                                        ->tooltip('Buka vendor')
                                        ->url(function (array $arguments, Repeater $component): ?string {
                                            $itemState = $component->getRawItemState($arguments['item']);
                                            $vendorId = VendorItem::query()->whereKey($itemState['vendor_item_id'] ?? null)->value('vendor_id');

                                            return $vendorId ? VendorResource::getUrl('view', ['record' => $vendorId]) : null;
                                        })
                                        ->openUrlInNewTab(),
                                ])
                                ->schema([
                                    Select::make('vendor_item_id')
                                        ->label('Harga vendor')
                                        ->options(fn (): array => VendorItem::query()
                                            ->with('vendor')
                                            ->orderBy('name')
                                            ->get()
                                            ->mapWithKeys(fn (VendorItem $item): array => [
                                                $item->id => $item->name.' · '.($item->vendor?->name ?? '-').' · modal '.Money::rupiah($item->cost_price),
                                            ])
                                            ->all())
                                        ->searchable()
                                        ->native(false)
                                        ->required()
                                        ->live()
                                        ->columnSpan(['default' => 1, 'md' => 4]),
                                    TextInput::make('quantity')
                                        ->label('Jumlah')
                                        ->numeric()
                                        ->minValue(0.01)
                                        ->default(1)
                                        ->required()
                                        ->live(onBlur: true)
                                        ->columnSpan(['default' => 1, 'md' => 2]),
                                ]),
                        ]),
                    Tab::make('Dipakai di')->icon(Heroicon::OutlinedMapPin)
                        ->schema([
                            Placeholder::make('dipakai_di')
                                ->hiddenLabel()
                                ->content(fn (?Product $record): HtmlString => self::usageHtml($record))
                                ->columnSpanFull(),
                        ]),
                ])->columnSpanFull(),
            ])
            ->columns(1);
    }

    /**
     * Daftar penawaran yang memakai produk ini, dan proyek bila penawaran sudah jadi proyek.
     */
    private static function usageHtml(?Product $product): HtmlString
    {
        $quotations = $product
            ? Quotation::query()
                ->whereHas('items', fn ($query) => $query->where('product_id', $product->id))
                ->with(['project', 'prospect'])
                ->latest('id')
                ->get()
            : collect();

        if ($quotations->isEmpty()) {
            return new HtmlString('<p style="color:#6b7280;margin:0;">Produk ini belum dipakai penawaran mana pun.</p>');
        }

        $rows = $quotations->map(fn (Quotation $quotation): string => '<tr>'
            .'<td style="padding:8px;border-bottom:1px solid #e5e7eb;"><a href="'.e(QuotationResource::getUrl('view', ['record' => $quotation])).'">'.e($quotation->number).'</a></td>'
            .'<td style="padding:8px;border-bottom:1px solid #e5e7eb;">'.e($quotation->prospect?->name ?? '-').'</td>'
            .'<td style="padding:8px;border-bottom:1px solid #e5e7eb;">'.e($quotation->status->label()).'</td>'
            .'<td style="padding:8px;border-bottom:1px solid #e5e7eb;">'.($quotation->project
                ? '<a href="'.e(ProjectResource::getUrl('view', ['record' => $quotation->project])).'">'.e($quotation->project->name).'</a>'
                : '<span style="color:#6b7280;">Belum jadi proyek</span>').'</td>'
            .'</tr>')->implode('');

        return new HtmlString(
            '<table style="width:100%;border-collapse:collapse;font-size:14px;">'
            .'<thead><tr style="text-align:left;color:#6b7280;">'
            .'<th style="padding:8px;border-bottom:1px solid #e5e7eb;">Penawaran</th>'
            .'<th style="padding:8px;border-bottom:1px solid #e5e7eb;">Prospek</th>'
            .'<th style="padding:8px;border-bottom:1px solid #e5e7eb;">Status</th>'
            .'<th style="padding:8px;border-bottom:1px solid #e5e7eb;">Proyek</th>'
            .'</tr></thead><tbody>'.$rows.'</tbody></table>'
        );
    }

    /**
     * Kartu ringkasan harga di atas form: modal, harga jual komponen, harga paket, dan laba kotor.
     */
    private static function summaryHtml(Get $get): HtmlString
    {
        $components = $get('components') ?? [];
        $cost = (float) Product::totalsFor($components);
        $componentSell = (float) Product::totalsFor($components, 'sell');
        $profit = $componentSell - $cost;
        $margin = $componentSell > 0 ? number_format($profit / $componentSell * 100, 1, ',', '.').'%' : '-';

        $card = fn (string $label, string $value, string $note, string $background = '#ffffff', string $color = '#111827'): string => '<div style="border:1px solid #e5e7eb;border-radius:14px;padding:14px 16px;background:'.$background.';">'
            .'<div style="font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:#6b7280;">'.e($label).'</div>'
            .'<div style="font-size:20px;font-weight:700;margin-top:4px;font-variant-numeric:tabular-nums;color:'.$color.';">'.e($value).'</div>'
            .'<div style="font-size:12px;color:#6b7280;margin-top:2px;">'.e($note).'</div>'
            .'</div>';

        $profitPositive = $profit >= 0;

        return new HtmlString(
            '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;">'
            .$card('Total modal', Money::rupiah($cost), 'Harga modal × jumlah, semua komponen')
            .$card('Total harga jual', Money::rupiah($componentSell), 'Harga jual × jumlah, semua komponen')
            .$card(
                'Laba kotor paket',
                Money::rupiah($profit),
                $componentSell > 0 ? 'Total jual − total modal · margin '.$margin : 'Isi harga komponen',
                $profitPositive ? '#ecfdf5' : '#fef2f2',
                $profitPositive ? '#065f46' : '#991b1b',
            )
            .'</div>'
        );
    }

    /**
     * Preview paket dari data yang tersimpan: komponen dan ringkasan harga.
     */
    public static function previewHtml(Product $record): HtmlString
    {
        $record->loadMissing('components.vendorItem.vendor');

        if ($record->components->isEmpty()) {
            return new HtmlString('<p style="color:#6b7280;">Belum ada komponen vendor.</p>');
        }

        $cell = 'padding:7px 8px;border-bottom:1px solid #e5e7eb;';
        $right = $cell.'text-align:right;white-space:nowrap;';
        $head = 'padding:7px 8px;background:#f3f4f6;text-align:left;font-size:12px;text-transform:uppercase;color:#374151;';
        $headRight = $head.'text-align:right;';

        $rows = $record->components->map(function ($component) use ($cell, $right): string {
            $vendorItem = $component->vendorItem;
            $quantity = Money::amount($component->quantity);
            $costUnit = Money::amount($vendorItem?->cost_price);
            $sellUnit = Money::amount($vendorItem?->sell_price);

            return '<tr>'
                .'<td style="'.$cell.'">'.e($vendorItem?->name ?? '-').'<div style="color:#6b7280;font-size:12px;">'.e($vendorItem?->vendor?->name ?? '').'</div></td>'
                .'<td style="'.$right.'">'.e(rtrim(rtrim(number_format($quantity, 2, ',', '.'), '0'), ',')).'</td>'
                .'<td style="'.$right.'">'.e(Money::rupiah($costUnit * $quantity)).'</td>'
                .'<td style="'.$right.'">'.e(Money::rupiah($sellUnit * $quantity)).'</td>'
                .'</tr>';
        })->implode('');

        $cost = (float) Product::totalsFor($record->components->map(fn ($c): array => [
            'vendor_item_id' => $c->vendor_item_id,
            'quantity' => $c->quantity,
        ]));
        $componentSell = (float) Product::totalsFor($record->components->map(fn ($c): array => [
            'vendor_item_id' => $c->vendor_item_id,
            'quantity' => $c->quantity,
        ]), 'sell');
        $profit = $componentSell - $cost;

        $summary = fn (string $label, string $value, string $style = ''): string => '<tr>'
            .'<td style="padding:6px 8px;border-bottom:1px solid #e5e7eb;'.$style.'">'.e($label).'</td>'
            .'<td style="padding:6px 8px;border-bottom:1px solid #e5e7eb;text-align:right;white-space:nowrap;'.$style.'">'.e($value).'</td>'
            .'</tr>';

        return new HtmlString('<div style="overflow-x:auto;">'
            .'<table style="width:100%;border-collapse:collapse;font-size:14px;">'
            .'<thead><tr>'
            .'<th style="'.$head.'">Barang atau jasa</th>'
            .'<th style="'.$headRight.'">Jumlah</th>'
            .'<th style="'.$headRight.'">Total modal</th>'
            .'<th style="'.$headRight.'">Total harga jual</th>'
            .'</tr></thead><tbody>'.$rows.'</tbody></table>'
            .'<table style="width:100%;border-collapse:collapse;font-size:14px;margin-top:14px;">'
            .$summary('Total modal', Money::rupiah($cost))
            .$summary('Total harga jual', Money::rupiah($componentSell))
            .$summary('Laba kotor (total harga jual − total modal)', Money::rupiah($profit), 'font-weight:700;')
            .'</table></div>');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->filtersLayout(FiltersLayout::Modal)
            ->stackedOnMobile()
            ->defaultSort('name')
            ->modifyQueryUsing(fn ($query) => $query->with('components.vendorItem')->withCount('components'))
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->toggleable(),
                TextColumn::make('name')->label('Produk')->searchable()->sortable()->wrap(),
                TextColumn::make('category.name')->label('Kategori')->placeholder('—')->toggleable(),
                TextColumn::make('components_count')->label('Komponen')->sortable(),
                TextColumn::make('cost')
                    ->label('Harga modal')
                    ->getStateUsing(fn (Product $record): string => Money::rupiah($record->costTotal())),
                TextColumn::make('sell_price')
                    ->label('Harga jual')
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state))
                    ->sortable(),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make()
                        ->disabled(fn (Product $record): bool => self::deleteBlockedReason($record) !== null)
                        ->tooltip(fn (Product $record): ?string => self::deleteBlockedReason($record)),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->accessSelectedRecords()
                        ->before(function (DeleteBulkAction $action): void {
                            $lines = $action->getSelectedRecords()
                                ->filter(fn (Product $product): bool => self::deleteBlockedReason($product) !== null)
                                ->map(fn (Product $product): string => e($product->name).': '.e(self::deleteBlockedReason($product)))
                                ->values();

                            if ($lines->isNotEmpty()) {
                                Notification::make()->warning()->title('Sebagian produk tidak bisa dihapus')
                                    ->body(new HtmlString($lines->implode('<br>')))->persistent()->send();
                            }
                        })
                        ->authorizeIndividualRecords(fn (Model $record): bool => ! $record instanceof Product || self::deleteBlockedReason($record) === null),
                    ForceDeleteBulkAction::make()
                        ->visible(fn ($livewire): bool => ($livewire->getTableFilterState('trashed')['value'] ?? null) === '0')
                        ->accessSelectedRecords()
                        ->before(function (ForceDeleteBulkAction $action): void {
                            $lines = $action->getSelectedRecords()
                                ->filter(fn (Product $product): bool => self::deleteBlockedReason($product) !== null)
                                ->map(fn (Product $product): string => e($product->name).': '.e(self::deleteBlockedReason($product)))
                                ->values();

                            if ($lines->isNotEmpty()) {
                                Notification::make()->warning()->title('Sebagian produk tidak bisa dihapus permanen')
                                    ->body(new HtmlString($lines->implode('<br>')))->persistent()->send();
                            }
                        })
                        ->authorizeIndividualRecords(fn (Model $record): bool => ! $record instanceof Product || self::deleteBlockedReason($record) === null),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Alasan produk tidak bisa dihapus; null berarti boleh dihapus.
     * Paket yang sudah masuk penawaran (termasuk yang sudah jadi proyek) tidak boleh dihapus.
     */
    public static function deleteBlockedReason(Product $product): ?string
    {
        return QuotationItem::query()->where('product_id', $product->id)->exists()
            ? 'Tidak bisa dihapus: paket ini sudah dipakai penawaran atau proyek.'
            : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'view' => ViewProduct::route('/{record}'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
