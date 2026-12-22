<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['chapters' => 'subject_id', 'topics' => 'chapter_id'] as $name => $parent) {
            Schema::create($name, function (Blueprint $table) use ($parent) {
                $table->uuid('id')->primary();
                $table->foreignUuid($parent)->constrained()->restrictOnDelete();
                $table->string('name_en');
                $table->string('name_ar');
                $table->unsignedSmallInteger('position')->default(0);
                $table->timestamps();
                $table->index([$parent, 'position']);
            });
        }

        Schema::table('inquiries', function (Blueprint $table) {
            $table->foreignUuid('handled_by')->nullable()->constrained('users')->restrictOnDelete();
            // For the staff only; the student never sees it.
            $table->text('staff_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('handled_by');
            $table->dropColumn('staff_note');
        });
        Schema::dropIfExists('topics');
        Schema::dropIfExists('chapters');
    }
};
