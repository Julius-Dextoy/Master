<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Only the choices of a generated report are stored. Its figures are always read from the lending records.
     */
    public function up(): void
    {
        Schema::create('tbl_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('tbl_user');
            $table->string('type', 50);
            $table->date('date_from');
            $table->date('date_to');
            $table->string('loan_status', 20)->nullable();
            $table->string('channel', 20)->nullable();
            $table->foreignId('collector_id')->nullable()->constrained('tbl_collector');
            $table->string('format', 10);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_reports');
    }
};
