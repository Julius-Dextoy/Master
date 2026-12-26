<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tbl_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 250)->unique();
            $table->string('description', 250)->nullable();
            $table->string('views', 250);
            $table->timestamps();
        });

        Schema::create('tbl_user', function (Blueprint $table) {
            $table->id();
            $table->string('username', 250)->unique();
            $table->string('password', 250);
            $table->foreignId('role_id')->constrained('tbl_roles');
            $table->string('status', 20)->default('Active');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('tbl_user');
        Schema::dropIfExists('tbl_roles');
    }
};
