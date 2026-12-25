<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['courses', 'course_sections', 'lectures', 'materials', 'exams'];

    /** A course taught in English needs no Arabic titles. The pages show the English title where the Arabic one is empty. */
    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->string('title_ar')->nullable()->change());
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            DB::table($name)->whereNull('title_ar')->update(['title_ar' => DB::raw('title_en')]);
            Schema::table($name, fn (Blueprint $table) => $table->string('title_ar')->nullable(false)->change());
        }
    }
};
