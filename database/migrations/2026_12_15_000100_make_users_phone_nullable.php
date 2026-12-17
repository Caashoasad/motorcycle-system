<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customers now sign up with email only; the phone number is asked for at
 * checkout instead. Phone stays UNIQUE (MySQL allows many NULLs in a unique index).
 * Drivers and merchants still have to give a phone number when they register.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable(false)->change();
        });
    }
};
