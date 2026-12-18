<?php

namespace App\Filament\Resources\Vendors\RelationManagers;

use App\Filament\Forms\MoneyInput;
use App\Models\Unit;
use App\Models\Vendor;
use App\Models\VendorItem;
use App\Support\Money;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Harga';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedBanknotes;

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        if (! $ownerRecord instanceof Vendor) {
            return null;
        }

        $count = $ownerRecord->items()->count();

        return $count > 0 ? (string) $count : null;
    }

    public function isReadOnly(): bool
    {
        $owner = $this->getOwnerRecord();

        return ! ($owner instanceof Vendor && (auth()->user()?->can('update', $owner) ?? false));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('barang')->tabs([
                    Tab::make('Detail')->schema([
                        Grid::make(['default' => 1, 'md' => 2])->schema([
                            TextInput::make('name')
                                ->label('Barang atau jasa')
                                ->required()
                                ->maxLength(255)
                                ->columnSpanFull(),
                            FileUpload::make('image_path')
                                ->label('Gambar')
                                ->image()
                                ->disk('public')
                                ->directory('vendor-items')
                                ->visibility('public')
                                ->maxSize(2048)
                                ->columnSpanFull(),
                            Select::make('unit_id')
                                ->label('Satuan')
                                ->relationship('unit', 'name')
                                ->getOptionLabelFromRecordUsing(fn (Unit $record): string => $record->name.' ('.$record->symbol.')')
                                ->searchable()
                                ->preload()
                                ->native(false),
                            TextInput::make('quantity')
                                ->label('Jumlah')
                                ->numeric()
                                ->required()
                                ->minValue(0)
                                ->default(1)
                                ->live(onBlur: true),
                            MoneyInput::make('cost_price')
                                ->label('Harga modal')
                                ->required()
                                ->live(onBlur: true),
                            MoneyInput::make('sell_price')
                                ->label('Harga jual')
                                ->required()
                                ->live(onBlur: true),
                            Placeholder::make('gross_profit_preview')
                                ->label('Laba kotor')
                                ->content(fn (Get $get): string => Money::rupiah(VendorItem::calculateGrossProfit(
                                    $get('sell_price'),
                                    $get('cost_price'),
                                    $get('quantity'),
                                )))
                                ->columnSpanFull(),
                            Textarea::make('notes')
                                ->label('Catatan')
                                ->rows(2)
                                ->columnSpanFull(),
                        ]),
                    ]),
                    Tab::make('Dipakai di')->schema([
                        Placeholder::make('usage')
                            ->hiddenLabel()
                            ->content(fn (?VendorItem $record): HtmlString => self::usageList($record)),
                    ]),
                ])->columnSpanFull(),
            ]);
    }

    private static function usageList(?VendorItem $record): HtmlString
    {
        if (! $record) {
            return new HtmlString('<span>Simpan barang ini dulu.</span>');
        }

        $sections = [
            'Paket produk' => $record->productItems()->with('product')->get()
                ->map(fn ($item): ?string => $item->product?->name.' ('.$item->product?->code.')'),
            'Penawaran' => $record->quotationNumbers(),
            'Invoice' => $record->invoiceNumbers(),
        ];

        $html = '';
        foreach ($sections as $title => $names) {
            $names = $names->filter()->unique()->values();
            $items = $names->isEmpty()
                ? '<li class="text-gray-500">Belum dipakai.</li>'
                : $names->map(fn (string $name): string => '<li>'.e($name).'</li>')->implode('');
            $html .= '<div style="margin-bottom:12px"><strong>'.e($title).'</strong><ul style="margin:4px 0 0 18px;list-style:disc">'.$items.'</ul></div>';
        }

        return new HtmlString($html);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->modelLabel('harga')
            ->pluralModelLabel('harga')
            ->stackedOnMobile()
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Gambar')
                    ->getStateUsing(fn (VendorItem $record): ?string => filled($record->image_path) ? request()->getSchemeAndHttpHost().'/storage/'.$record->image_path : null)
                    ->square()
                    ->imageSize(40),
                TextColumn::make('name')->label('Barang atau jasa')->searchable()->wrap(),
                TextColumn::make('quantity')->label('Jumlah')->formatStateUsing(fn (VendorItem $record): string => self::quantityLabel($record)),
                TextColumn::make('cost_price')->label('Harga modal')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                TextColumn::make('sell_price')->label('Harga jual')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                TextColumn::make('gross_profit')->label('Laba kotor')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }

    private static function quantityLabel(VendorItem $record): string
    {
        $quantity = rtrim(rtrim(number_format((float) $record->quantity, 2, ',', '.'), '0'), ',');
        $symbol = $record->unit?->symbol;

        return $symbol ? $quantity.' '.$symbol : $quantity;
    }
}
