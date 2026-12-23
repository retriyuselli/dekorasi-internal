<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Mutasi rekening (hanya baca): pemasukan (IncomeEntry) dan pengeluaran dalam satu daftar.
 * amount bertanda: positif masuk, negatif keluar, ditambah saldo awal tiap rekening; jumlahnya = saldo.
 */
class AccountMutation extends Model
{
    public const IN = 'masuk';

    public const OUT = 'keluar';

    public const OPENING = 'awal';

    protected $table = 'account_mutations';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function newQuery(): Builder
    {
        return parent::newQuery()->fromSub(self::unionQuery(), $this->getTable());
    }

    public static function unionQuery(): QueryBuilder
    {
        $incomes = DB::query()->fromSub(IncomeEntry::unionQuery(), 'i')
            ->selectRaw("i.id as id, '".self::IN."' as direction, i.source as source, i.date as date, i.amount as amount, i.payment_method_account_id as payment_method_account_id, i.reference as reference, i.title as title");

        $expenses = DB::table('expenses')
            ->join('nota_dinas_details', 'nota_dinas_details.id', '=', 'expenses.nota_dinas_detail_id')
            ->whereNull('expenses.deleted_at')
            ->selectRaw("expenses.id as id, '".self::OUT."' as direction, expenses.type as source, expenses.paid_on as date, -expenses.amount as amount, expenses.payment_method_account_id as payment_method_account_id, expenses.number as reference, nota_dinas_details.description as title");

        $openings = DB::table('payment_method_accounts')
            ->where('opening_balance', '<>', 0)
            ->selectRaw("id as id, '".self::OPENING."' as direction, 'rekening' as source, DATE(created_at) as date, opening_balance as amount, id as payment_method_account_id, NULL as reference, 'Saldo awal' as title");

        return $incomes->unionAll($expenses)->unionAll($openings);
    }

    /**
     * @return BelongsTo<PaymentMethodAccount, $this>
     */
    public function paymentMethodAccount(): BelongsTo
    {
        return $this->belongsTo(PaymentMethodAccount::class);
    }
}
