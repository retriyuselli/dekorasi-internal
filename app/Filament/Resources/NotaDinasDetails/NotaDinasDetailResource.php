<?php

namespace App\Filament\Resources\NotaDinasDetails;

use App\Enums\NotaDinasCategory;
use App\Enums\NotaDinasStatus;
use App\Enums\PaymentStage;
use App\Filament\Resources\NotaDinas\NotaDinasResource;
use App\Filament\Resources\NotaDinasDetails\Pages\ListNotaDinasDetails;
use App\Models\NotaDinasDetail;
use App\Support\Money;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Semua baris Nota Dinas dalam satu daftar, agar Finance tahu apa yang perlu dibayar.
 */
class NotaDinasDetailResource extends Resource
{
    protected static ?string $model = NotaDinasDetail::class;

    protected static ?string $slug = 'detail-nota-dinas';

    protected static ?string $navigationLabel = 'Detail Nota Dinas';

    protected static ?string $modelLabel = 'detail Nota Dinas';

    protected static ?string $pluralModelLabel = 'Detail Nota Dinas';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengeluaran';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static ?int $navigationSort = 5;

    public static function getEloquentQuery(): Builder
    {
        // Rincian ND yang dihapus (soft delete) tidak ikut tampil.
        return parent::getEloquentQuery()->whereHas('notaDinas')->with(['notaDinas', 'project', 'vendor']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('Belum ada rincian Nota Dinas')
            ->columns([
                TextColumn::make('notaDinas.number')->label('Nomor ND')->searchable(),
                TextColumn::make('notaDinas.status')->label('Status ND')->badge()
                    ->formatStateUsing(fn (NotaDinasStatus $state): string => $state->label())
                    ->color(fn (NotaDinasStatus $state): string => $state->color()),
                TextColumn::make('notaDinas.category')->label('Kategori')->formatStateUsing(fn (NotaDinasCategory $state): string => $state->label()),
                TextColumn::make('description')->label('Keperluan')->searchable()->wrap()
                    ->description(fn (NotaDinasDetail $record): ?string => $record->project ? $record->project->code.' · '.$record->project->name : null),
                TextColumn::make('vendor.name')->label('Vendor')->placeholder('—'),
                TextColumn::make('stage')->label('Tahap')->formatStateUsing(fn (?PaymentStage $state): string => $state?->label() ?? '—')->placeholder('—'),
                TextColumn::make('amount')->label('Jumlah')->alignEnd()
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state))
                    ->summarize(Sum::make()->label('Total')->formatStateUsing(fn ($state): string => Money::rupiah($state))),
                TextColumn::make('paid_amount')->label('Dibayar')->alignEnd()
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state))
                    ->summarize(Sum::make()->label('Total')->formatStateUsing(fn ($state): string => Money::rupiah($state))),
                TextColumn::make('pembayaran')->label('Pembayaran')->badge()
                    ->state(fn (NotaDinasDetail $record): string => $record->paymentLabel())
                    ->color(fn (string $state): string => match ($state) {
                        'Lunas' => 'success',
                        'Sebagian' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status ND')->options(NotaDinasStatus::options())
                    ->query(fn (Builder $query, array $data): Builder => $query->when($data['value'] ?? null, fn (Builder $q, $value) => $q->whereHas('notaDinas', fn (Builder $n) => $n->where('status', $value)))),
                SelectFilter::make('category')->label('Kategori')->options(NotaDinasCategory::options())
                    ->query(fn (Builder $query, array $data): Builder => $query->when($data['value'] ?? null, fn (Builder $q, $value) => $q->whereHas('notaDinas', fn (Builder $n) => $n->where('category', $value)))),
                TernaryFilter::make('lunas')->label('Sudah lunas')
                    ->queries(
                        true: fn (Builder $query) => $query->whereColumn('paid_amount', '>=', 'amount'),
                        false: fn (Builder $query) => $query->whereColumn('paid_amount', '<', 'amount'),
                    ),
            ])
            ->recordUrl(fn (NotaDinasDetail $record): string => NotaDinasResource::getUrl('edit', ['record' => $record->nota_dinas_id]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNotaDinasDetails::route('/'),
        ];
    }
}
