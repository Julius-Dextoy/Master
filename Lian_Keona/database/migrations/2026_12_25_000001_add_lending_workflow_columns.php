<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ARCHIVABLE_TABLES = ['tbl_borrower', 'tbl_collector', 'tbl_loans'];

    public function up(): void
    {
        foreach (self::ARCHIVABLE_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('archive_reason', 250)->nullable();
            });
        }

        Schema::table('tbl_loan_request', function (Blueprint $table) {
            $table->foreignId('collector_id')->nullable()->constrained('tbl_collector');
        });

        Schema::table('tbl_transactions', function (Blueprint $table) {
            $table->string('remarks', 250)->nullable();
            $table->uuid('submission_key')->nullable()->unique();
        });

        Schema::table('tbl_borrower_documents', function (Blueprint $table) {
            $table->string('original_name', 250)->nullable();
            $table->unsignedInteger('file_size')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('tbl_borrower_documents', function (Blueprint $table) {
            $table->dropColumn(['original_name', 'file_size']);
        });

        Schema::table('tbl_transactions', function (Blueprint $table) {
            $table->dropUnique(['submission_key']);
            $table->dropColumn(['remarks', 'submission_key']);
        });

        Schema::table('tbl_loan_request', function (Blueprint $table) {
            $table->dropConstrainedForeignId('collector_id');
        });

        foreach (self::ARCHIVABLE_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('archive_reason');
            });
        }
    }
};
