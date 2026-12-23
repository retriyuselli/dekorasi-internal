<?php

namespace App\Filament\Resources\Expenses;

use App\Enums\NotaDinasCategory;
use App\Filament\Resources\Expenses\Pages\ManageProjectExpenses;
use Filament\Support\Icons\Heroicon;

class ProjectExpenseResource extends ExpenseResource
{
    protected static ?string $slug = 'pengeluaran-proyek';

    protected static ?string $navigationLabel = 'Pengeluaran Proyek';

    protected static ?string $modelLabel = 'pengeluaran proyek';

    protected static ?string $pluralModelLabel = 'Pengeluaran Proyek';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptRefund;

    protected static ?int $navigationSort = 1;

    public static function type(): NotaDinasCategory
    {
        return NotaDinasCategory::Project;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageProjectExpenses::route('/'),
        ];
    }
}
