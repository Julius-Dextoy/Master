<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('tbl_user');
            $table->foreignId('loan_id')->nullable()->constrained('tbl_loans');
            $table->string('type', 30);
            $table->string('channel', 20);
            $table->string('message', 250);
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tbl_concern_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collector_id')->constrained('tbl_collector');
            $table->foreignId('loan_id')->constrained('tbl_loans');
            $table->string('concern_type', 50);
            $table->string('remarks', 250);
            $table->string('status', 20)->default('Pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('tbl_user');
            $table->string('admin_notes', 250)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tbl_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('tbl_user');
            $table->string('action', 250);
            $table->text('description')->nullable();
            $table->dateTime('date_time')->index();
            $table->timestamps();
        });

        Schema::create('tbl_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('value', 250);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_settings');
        Schema::dropIfExists('tbl_logs');
        Schema::dropIfExists('tbl_concern_reports');
        Schema::dropIfExists('tbl_notifications');
    }
};
