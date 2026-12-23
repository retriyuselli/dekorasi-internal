<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('other_incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('number', 30)->unique();
            $table->date('received_on');
            $table->decimal('amount', 15, 2);
            $table->foreignId('payment_method_account_id')->constrained()->restrictOnDelete();
            $table->string('category', 30);
            $table->string('description', 255);
            $table->string('proof_path')->nullable();
            $table->string('proof_name')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('received_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('other_incomes');
    }
};
