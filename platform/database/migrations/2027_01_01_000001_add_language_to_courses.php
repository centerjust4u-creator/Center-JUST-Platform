<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "english" or "arabic". Every course that exists now was made for the English Section, so they all start as English.
        Schema::table('courses', fn (Blueprint $table) => $table->string('language', 16)->default('english'));
    }

    public function down(): void
    {
        Schema::table('courses', fn (Blueprint $table) => $table->dropColumn('language'));
    }
};
