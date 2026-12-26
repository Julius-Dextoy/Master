<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('tbl_loans');
            $table->foreignId('user_id')->nullable()->constrained('tbl_user');
            $table->foreignId('collector_id')->nullable()->constrained('tbl_collector');
            $table->foreignId('received_by')->nullable()->constrained('tbl_user');
            $table->decimal('amount', 12, 2);
            $table->date('date')->index();
            $table->string('payment_method', 20);
            $table->string('reference_no', 50)->unique();
            $table->string('receipt_file', 250)->nullable();
            $table->string('status', 250)->default('posted');
            $table->string('void_reason', 250)->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('tbl_user');
            $table->foreignId('approved_by')->nullable()->constrained('tbl_user');
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('reversal_of')->nullable()->constrained('tbl_transactions');
            $table->timestamps();
        });

        Schema::create('tbl_remittances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collector_id')->constrained('tbl_collector');
            $table->date('remittance_date');
            $table->decimal('amount', 12, 2);
            $table->string('status', 20)->default('Pending');
            $table->string('remarks', 250)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('tbl_user');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_remittances');
        Schema::dropIfExists('tbl_transactions');
    }
};
