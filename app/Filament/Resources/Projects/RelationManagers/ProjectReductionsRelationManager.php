<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Filament\Forms\MoneyInput;
use App\Support\Money;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProjectReductionsRelationManager extends RelationManager
{
    protected static string $relationship = 'reductions';

    protected static ?string $title = 'Pengurangan';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedMinusCircle;

    public function isReadOnly(): bool
    {
        return ! (auth()->user()?->can('update', $this->getOwnerRecord()) ?? false);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 2])
            ->components([
                TextInput::make('description')
                    ->label('Uraian')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                MoneyInput::make('amount')
                    ->label('Nominal')
                    ->default(0)
                    ->required(),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->emptyStateHeading('Belum ada pengurangan')
            ->emptyStateDescription('Catat potongan atau pengurangan nilai untuk proyek ini secara manual.')
            ->columns([
                TextColumn::make('description')->label('Uraian')->searchable()->wrap(),
                TextColumn::make('amount')->label('Nominal')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                TextColumn::make('notes')->label('Catatan')->placeholder('—')->wrap()->toggleable(),
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah')->modalHeading('Tambah pengurangan'),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->modalHeading('Ubah pengurangan'),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
