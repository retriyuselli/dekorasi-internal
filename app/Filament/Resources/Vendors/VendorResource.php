<?php

namespace App\Filament\Resources\Vendors;

use App\Enums\VendorCategory;
use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Vendors\Pages\CreateVendor;
use App\Filament\Resources\Vendors\Pages\EditVendor;
use App\Filament\Resources\Vendors\Pages\ListVendors;
use App\Filament\Resources\Vendors\Pages\ViewVendor;
use App\Filament\Resources\Vendors\RelationManagers\DocumentsRelationManager;
use App\Filament\Resources\Vendors\RelationManagers\ItemsRelationManager;
use App\Models\Vendor;
use App\Models\VendorItem;
use App\Support\Money;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

class VendorResource extends Resource
{
    protected static ?string $model = Vendor::class;

    protected static ?string $navigationLabel = 'Vendor';

    protected static ?string $modelLabel = 'vendor';

    protected static ?string $pluralModelLabel = 'Vendor';

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan & Proyek';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?int $navigationSort = 7;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data vendor')->icon(Heroicon::OutlinedBuildingStorefront)->description('Pemasok atau rekanan. Harga barang dan jasa dicatat di tab Harga.')
                    ->schema([
                        TextInput::make('name')->label('Nama (Perusahaan / Perorangan)')->required()->maxLength(255),
                        Select::make('category')->label('Kategori')->options(VendorCategory::options())->required()->native(false),
                        TextInput::make('contact_person')->label('Narahubung')->maxLength(255),
                        TextInput::make('phone')->label('Telepon')->tel()->maxLength(50),
                        TextInput::make('email')->label('Email')->email()->maxLength(255),
                        Textarea::make('address')->label('Alamat')->rows(3)->columnSpanFull(),
                    ])
                    ->columns(['default' => 1, 'md' => 2]),
            ])
            ->columns(1);
    }

    public static function pricePreviewHtml(?Vendor $record): HtmlString
    {
        if ($record === null) {
            return new HtmlString('');
        }

        $items = $record->items()->with('unit')->orderBy('name')->get();

        if ($items->isEmpty()) {
            return new HtmlString('<p style="color:#6b7280;">Belum ada barang atau jasa.</p>');
        }

        $cell = 'padding:7px 8px;border-bottom:1px solid #e5e7eb;';
        $right = $cell.'text-align:right;white-space:nowrap;';
        $head = 'padding:7px 8px;background:#f3f4f6;text-align:left;font-size:12px;text-transform:uppercase;color:#374151;';
        $headRight = $head.'text-align:right;';

        $rows = $items->map(fn (VendorItem $item): string => '<tr>'
            .'<td style="'.$cell.'">'.e($item->name).'</td>'
            .'<td style="'.$right.'">'.e(rtrim(rtrim(number_format((float) $item->quantity, 2, ',', '.'), '0'), ',')).' '.e($item->unit?->symbol ?? '').'</td>'
            .'<td style="'.$right.'">'.e(Money::rupiah($item->cost_price)).'</td>'
            .'<td style="'.$right.'">'.e(Money::rupiah($item->sell_price)).'</td>'
            .'<td style="'.$right.'">'.e(Money::rupiah($item->gross_profit)).'</td>'
            .'</tr>')->implode('');

        return new HtmlString('<div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;font-size:14px;">'
            .'<thead><tr>'
            .'<th style="'.$head.'">Barang atau jasa</th>'
            .'<th style="'.$headRight.'">Jumlah</th>'
            .'<th style="'.$headRight.'">Harga modal</th>'
            .'<th style="'.$headRight.'">Harga jual</th>'
            .'<th style="'.$headRight.'">Laba kotor</th>'
            .'</tr></thead><tbody>'.$rows.'</tbody>'
            .'</table></div>');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withSum('items as gross_profit_total', 'gross_profit'))
            ->columns([
                TextColumn::make('name')->label('Nama (Perusahaan / Perorangan)')->searchable()->wrap(),
                TextColumn::make('category')->label('Kategori')->badge()->formatStateUsing(fn (VendorCategory $state): string => $state->label()),
                TextColumn::make('contact_person')->label('Narahubung')->searchable()->wrap()->toggleable(),
                TextColumn::make('phone')->label('Telepon')->searchable()->toggleable(),
                TextColumn::make('email')->label('Email')->searchable()->wrap()->toggleable(),
                TextColumn::make('gross_profit_total')->label('Laba kotor')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
            ])
            ->filters([
                SelectFilter::make('category')->label('Kategori')->options(VendorCategory::options()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make()->before(function (Vendor $record, DeleteAction $action): void {
                        if ($record->isUsedByProducts()) {
                            Notification::make()->title('Vendor sudah dipakai produk.')->danger()->send();
                            $action->halt();
                        }
                    }),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->before(function (Collection $records, DeleteBulkAction $action): void {
                        if ($records->contains(fn (Vendor $vendor): bool => $vendor->isUsedByProducts())) {
                            Notification::make()->title('Ada vendor yang sudah dipakai produk.')->danger()->send();
                            $action->halt();
                        }
                    }),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
            DocumentsRelationManager::class,
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVendors::route('/'),
            'create' => CreateVendor::route('/create'),
            'view' => ViewVendor::route('/{record}'),
            'edit' => EditVendor::route('/{record}/edit'),
        ];
    }
}
