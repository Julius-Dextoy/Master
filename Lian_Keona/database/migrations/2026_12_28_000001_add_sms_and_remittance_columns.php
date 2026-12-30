<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An SMS goes to a borrower, who may not have a mobile app account.
     */
    public function up(): void
    {
        Schema::table('tbl_notifications', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreignId('borrower_id')->nullable()->constrained('tbl_borrower');
            $table->string('contact_no', 20)->nullable();
            $table->string('gateway_id', 50)->nullable();
            $table->index(['channel', 'status']);
        });

        Schema::table('tbl_remittances', function (Blueprint $table) {
            $table->uuid('submission_key')->nullable()->unique();
        });

        Schema::create('tbl_payment_confirmations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('tbl_loans');
            $table->decimal('amount', 12, 2);
            $table->date('payment_date')->index();
            $table->dateTime('received_at');
            $table->foreignId('recorded_by')->constrained('tbl_user');
            $table->timestamps();
            $table->unique(['loan_id', 'payment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_payment_confirmations');

        Schema::table('tbl_remittances', function (Blueprint $table) {
            $table->dropUnique(['submission_key']);
            $table->dropColumn('submission_key');
        });

        Schema::table('tbl_notifications', function (Blueprint $table) {
            $table->dropIndex(['channel', 'status']);
            $table->dropConstrainedForeignId('borrower_id');
            $table->dropColumn(['contact_no', 'gateway_id']);
        });
    }
};
