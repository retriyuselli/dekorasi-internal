<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Enums\ProjectStatus;
use App\Filament\Resources\Projects\ProjectResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProjectsRelationManager extends RelationManager
{
    protected static string $relationship = 'projects';

    protected static ?string $title = 'Proyek';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedCalendarDays;

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('event_date', 'desc')
            ->emptyStateHeading('Belum ada proyek')
            ->emptyStateDescription('Proyek dibuat dari menu Proyek untuk pelanggan ini.')
            ->columns([
                TextColumn::make('event_date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('name')->label('Acara')->searchable()->wrap(),
                TextColumn::make('venue')->label('Lokasi')->wrap()->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ProjectStatus $state): string => $state->label())
                    ->color(fn (ProjectStatus $state): string => $state->color()),
            ])
            ->recordUrl(fn ($record): string => ProjectResource::getUrl('view', ['record' => $record]));
    }
}
