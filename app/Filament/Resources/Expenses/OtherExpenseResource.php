<?php

namespace App\Filament\Resources\Expenses;

use App\Enums\NotaDinasCategory;
use App\Filament\Resources\Expenses\Pages\ManageOtherExpenses;
use Filament\Support\Icons\Heroicon;

class OtherExpenseResource extends ExpenseResource
{
    protected static ?string $slug = 'pengeluaran-lain';

    protected static ?string $navigationLabel = 'Pengeluaran Lain';

    protected static ?string $modelLabel = 'pengeluaran lain';

    protected static ?string $pluralModelLabel = 'Pengeluaran Lain';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingDown;

    protected static ?int $navigationSort = 3;

    public static function type(): NotaDinasCategory
    {
        return NotaDinasCategory::Other;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageOtherExpenses::route('/'),
        ];
    }
}
