<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrower_id')->constrained('tbl_borrower');
            $table->foreignId('collector_id')->nullable()->constrained('tbl_collector');
            $table->decimal('amount', 12, 2);
            $table->decimal('interest_rate', 5, 2);
            $table->unsignedSmallInteger('term_weeks');
            $table->decimal('weekly_fee', 12, 2);
            $table->date('due_date')->nullable()->index();
            $table->integer('renewal_count')->default(0);
            $table->date('start_date');
            $table->decimal('balance', 12, 2);
            $table->string('status', 250)->default('Active');
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('archived_by')->nullable()->constrained('tbl_user');
            $table->timestamps();
        });

        Schema::create('tbl_loan_request', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->nullable()->constrained('tbl_loans');
            $table->foreignId('borrower_id')->constrained('tbl_borrower');
            $table->foreignId('user_id')->constrained('tbl_user');
            $table->decimal('amount', 12, 2);
            $table->decimal('interest_rate', 5, 2);
            $table->unsignedSmallInteger('term_weeks');
            $table->decimal('weekly_fee', 12, 2)->nullable();
            $table->string('status', 250)->default('Pending');
            $table->integer('renewal_count')->default(0);
            $table->date('start_date')->nullable();
            $table->string('remarks', 250)->nullable();
            $table->timestamps();
        });

        Schema::create('tbl_payment_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('tbl_loans');
            $table->unsignedSmallInteger('week_no');
            $table->date('due_date')->index();
            $table->decimal('amount_due', 12, 2);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->string('status', 20)->default('Pending');
            $table->timestamps();
            $table->unique(['loan_id', 'week_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_payment_schedules');
        Schema::dropIfExists('tbl_loan_request');
        Schema::dropIfExists('tbl_loans');
    }
};
