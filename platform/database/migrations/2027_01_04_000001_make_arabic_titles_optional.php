<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = [
        'courses' => 'title', 'course_sections' => 'title', 'lectures' => 'title', 'materials' => 'title', 'exams' => 'title',
        'subjects' => 'name', 'chapters' => 'name', 'topics' => 'name',
    ];

    /** A course taught in English needs no Arabic titles or names. The pages show the English one where the Arabic one is empty. */
    public function up(): void
    {
        foreach (self::COLUMNS as $name => $column) {
            Schema::table($name, fn (Blueprint $table) => $table->string($column.'_ar')->nullable()->change());
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as $name => $column) {
            DB::table($name)->whereNull($column.'_ar')->update([$column.'_ar' => DB::raw($column.'_en')]);
            Schema::table($name, fn (Blueprint $table) => $table->string($column.'_ar')->nullable(false)->change());
        }
    }
};
