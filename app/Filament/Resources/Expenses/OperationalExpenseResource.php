<?php

namespace App\Filament\Resources\Expenses;

use App\Enums\NotaDinasCategory;
use App\Filament\Resources\Expenses\Pages\ManageOperationalExpenses;
use Filament\Support\Icons\Heroicon;

class OperationalExpenseResource extends ExpenseResource
{
    protected static ?string $slug = 'pengeluaran-operasional';

    protected static ?string $navigationLabel = 'Pengeluaran Operasional';

    protected static ?string $modelLabel = 'pengeluaran operasional';

    protected static ?string $pluralModelLabel = 'Pengeluaran Operasional';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 2;

    public static function type(): NotaDinasCategory
    {
        return NotaDinasCategory::Operational;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageOperationalExpenses::route('/'),
        ];
    }
}
