<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['tbl_borrower', 'tbl_collector'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->unique()->constrained('tbl_user');
                $table->string('firstname', 250);
                $table->string('middlename', 250)->nullable();
                $table->string('lastname', 250);
                $table->string('municipality', 250);
                $table->string('barangay', 250);
                $table->string('purok', 250)->nullable();
                $table->string('gender', 250);
                $table->date('birthdate');
                $table->string('contact_no', 20);
                $table->string('status', 250)->default('Active');
                $table->timestamp('archived_at')->nullable();
                $table->foreignId('archived_by')->nullable()->constrained('tbl_user');
                $table->timestamps();
            });
        }

        Schema::create('tbl_borrower_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrower_id')->constrained('tbl_borrower');
            $table->string('document_type', 50);
            $table->string('file_path', 250);
            $table->string('status', 20)->default('Pending');
            $table->string('remarks', 250)->nullable();
            $table->timestamp('uploaded_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('tbl_user');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_borrower_documents');
        Schema::dropIfExists('tbl_collector');
        Schema::dropIfExists('tbl_borrower');
    }
};
