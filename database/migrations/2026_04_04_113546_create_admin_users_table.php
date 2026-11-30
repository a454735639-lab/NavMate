<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        // Admin accounts are created by the installer (or AdminUserSeeder for
        // manual setups), never by a migration: env() here reads the value
        // loaded at boot, so a web installer writing NAV_INSTALLING into .env
        // mid-request cannot be detected, and a migration has no console
        // command to print a generated password. Doing it here left a hidden
        // admin account with an unknown password behind after installation.
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_users');
    }
};
