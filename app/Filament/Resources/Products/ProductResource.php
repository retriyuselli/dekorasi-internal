<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\Pages\ViewProduct;
use App\Filament\Resources\Vendors\VendorResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\VendorItem;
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
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class ProductResource extends Resource
{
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
                Tabs::make('Produk')->tabs([
                    Tab::make('Data produk')->icon(Heroicon::OutlinedCube)
                        ->schema([
                            Placeholder::make('intro_produk')
                                ->content('Produk adalah paket yang dijual ke klien. Isinya diambil dari harga vendor di tab Komponen vendor.')
                                ->columnSpanFull(),
                            TextInput::make('name')
                                ->label('Nama produk')
                                ->required()
                                ->maxLength(255),
                            Select::make('category_id')
                                ->label('Kategori')
                                ->options(fn (): array => Category::query()->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()
                                ->native(false),
                            TextInput::make('sell_price')
                                ->label('Harga jual paket')
                                ->numeric()
                                ->minValue(0)
                                ->default(0)
                                ->prefix('Rp')
                                ->required()
                                ->helperText(fn (Get $get): string => 'Total harga jual komponen: '.Money::rupiah(Product::totalsFor($get('components') ?? [], 'sell'))),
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
                                ->content('Pilih harga vendor yang membentuk produk ini. Harga modal dan harga jual komponen ikut dihitung.')
                                ->columnSpanFull(),
                            Placeholder::make('totals')
                                ->label('Ringkasan')
                                ->content(fn (Get $get): HtmlString => new HtmlString(
                                    '<div class="text-sm leading-7">Harga modal: <strong>'.e(Money::rupiah(Product::totalsFor($get('components') ?? []))).'</strong><br>'
                                    .'Total harga jual komponen: <strong>'.e(Money::rupiah(Product::totalsFor($get('components') ?? [], 'sell'))).'</strong></div>'
                                )),
                            Repeater::make('components')
                                ->relationship()
                                ->label('Komponen')
                                ->live()
                                ->defaultItems(1)
                                ->addActionLabel('Tambah komponen')
                                ->reorderable(false)
                                ->columns(['default' => 1, 'sm' => 2, 'xl' => 6])
                                ->itemLabel(function (?array $state): HtmlString {
                                    $vendorItem = filled($state['vendor_item_id'] ?? null)
                                        ? VendorItem::query()->find($state['vendor_item_id'])
                                        : null;

                                    if (! $vendorItem) {
                                        return new HtmlString('<span class="text-sm text-gray-500">Pilih harga vendor</span>');
                                    }

                                    $quantity = Money::amount($state['quantity'] ?? 1);

                                    return new HtmlString(
                                        '<span class="text-sm">Modal <strong>'.e(Money::rupiah(Money::amount($vendorItem->cost_price) * $quantity)).'</strong>'
                                        .' · Jual <strong>'.e(Money::rupiah(Money::amount($vendorItem->sell_price) * $quantity)).'</strong></span>'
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
                                        ->columnSpan(['default' => 1, 'sm' => 2, 'xl' => 4]),
                                    TextInput::make('quantity')
                                        ->label('Jumlah')
                                        ->numeric()
                                        ->minValue(0.01)
                                        ->default(1)
                                        ->required()
                                        ->live(onBlur: true)
                                        ->columnSpan(['default' => 1, 'sm' => 1, 'xl' => 2]),
                                ]),
                        ]),
                ])->columnSpanFull(),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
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
