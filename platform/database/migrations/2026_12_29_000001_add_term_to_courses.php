<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            // "first" or "second". Empty means "not decided yet"; the website then shows the course without a term.
            $table->string('term', 16)->nullable();
        });

        // The owner said on 25 December 2026 that every course existing then is for the first term.
        DB::table('courses')->update(['term' => 'first']);
    }

    public function down(): void
    {
        Schema::table('courses', fn (Blueprint $table) => $table->dropColumn('term'));
    }
};
