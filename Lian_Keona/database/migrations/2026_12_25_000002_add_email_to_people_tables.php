<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['tbl_borrower', 'tbl_collector'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('email', 250)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['tbl_borrower', 'tbl_collector'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('email');
            });
        }
    }
};
