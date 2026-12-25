<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The Arabic pages show the English name of an instructor who has no Arabic one. */
    public function up(): void
    {
        Schema::table('instructors', fn (Blueprint $table) => $table->string('name_ar')->nullable()->change());
    }

    public function down(): void
    {
        DB::table('instructors')->whereNull('name_ar')->update(['name_ar' => DB::raw('name_en')]);
        Schema::table('instructors', fn (Blueprint $table) => $table->string('name_ar')->nullable(false)->change());
    }
};
