<?php

namespace App\Filament\Resources\Prospects\RelationManagers;

use App\Enums\QuotationStatus;
use App\Filament\Resources\Quotations\QuotationResource;
use App\Support\Money;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class QuotationsRelationManager extends RelationManager
{
    protected static string $relationship = 'quotations';

    protected static ?string $title = 'Penawaran';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedDocumentText;

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('issue_date', 'desc')
            ->emptyStateHeading('Belum ada penawaran')
            ->emptyStateDescription('Penawaran dibuat dari menu Penawaran untuk prospek ini.')
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable(),
                TextColumn::make('project.name')->label('Proyek')->placeholder('Belum dibuat')->wrap(),
                TextColumn::make('issue_date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (QuotationStatus $state): string => $state->label())
                    ->color(fn (QuotationStatus $state): string => $state->color()),
                TextColumn::make('total')->label('Total')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
            ])
            ->recordUrl(fn ($record): string => QuotationResource::getUrl('view', ['record' => $record]));
    }
}
