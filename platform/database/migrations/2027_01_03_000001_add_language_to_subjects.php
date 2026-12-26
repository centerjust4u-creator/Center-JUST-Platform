<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "english" or "arabic", like the courses. A subject whose courses are all taught in Arabic is Arabic.
        Schema::table('subjects', fn (Blueprint $table) => $table->string('language', 16)->default('english'));
        DB::table('subjects')
            ->whereIn('id', DB::table('courses')->where('language', 'arabic')->select('subject_id'))
            ->whereNotIn('id', DB::table('courses')->where('language', 'english')->select('subject_id'))
            ->update(['language' => 'arabic']);
    }

    public function down(): void
    {
        Schema::table('subjects', fn (Blueprint $table) => $table->dropColumn('language'));
    }
};
