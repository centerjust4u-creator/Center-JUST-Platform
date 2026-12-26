<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** Lectures stand in one list per course, in the order students saw them. The sections themselves are kept, but no page shows them. */
    public function up(): void
    {
        Schema::table('exams', fn (Blueprint $table) => $table->boolean('is_quiz')->default(false));
        Schema::table('lectures', fn (Blueprint $table) => $table->uuid('course_section_id')->nullable()->change());

        DB::table('lectures')->join('course_sections', 'course_sections.id', '=', 'lectures.course_section_id')
            ->orderBy('course_sections.position')->orderBy('lectures.position')->orderBy('lectures.id')
            ->get(['lectures.id', 'lectures.course_id'])->groupBy('course_id')
            ->each(fn ($lectures) => $lectures->values()->each(fn ($lecture, int $index) => DB::table('lectures')->where('id', $lecture->id)->update(['position' => $index + 1])));
    }

    public function down(): void
    {
        // Lectures made without a section get one, because the earlier pages need it.
        foreach (DB::table('lectures')->whereNull('course_section_id')->distinct()->pluck('course_id') as $course) {
            $section = (string) Str::uuid7();
            DB::table('course_sections')->insert([
                'id' => $section, 'course_id' => $course, 'title_en' => 'Lectures', 'title_ar' => 'المحاضرات', 'created_at' => now(), 'updated_at' => now(),
                'position' => (int) DB::table('course_sections')->max('position') + 1,
            ]);
            DB::table('lectures')->where('course_id', $course)->whereNull('course_section_id')->update(['course_section_id' => $section]);
        }
        Schema::table('lectures', fn (Blueprint $table) => $table->uuid('course_section_id')->nullable(false)->change());
        Schema::table('exams', fn (Blueprint $table) => $table->dropColumn('is_quiz'));
    }
};
