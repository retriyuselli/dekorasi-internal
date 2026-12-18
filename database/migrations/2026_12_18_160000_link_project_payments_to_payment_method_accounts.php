<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_payments', function (Blueprint $table) {
            $table->foreignId('payment_method_account_id')->nullable()->after('amount')->constrained('payment_method_accounts')->nullOnDelete();
            $table->dropColumn('bank');
        });
    }

    public function down(): void
    {
        Schema::table('project_payments', function (Blueprint $table) {
            $table->string('bank', 100)->nullable()->after('amount');
            $table->dropConstrainedForeignId('payment_method_account_id');
        });
    }
};
