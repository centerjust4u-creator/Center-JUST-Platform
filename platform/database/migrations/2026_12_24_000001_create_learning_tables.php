<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_sections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('course_id')->constrained()->restrictOnDelete();
            $table->string('title_en');
            $table->string('title_ar');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            // Lets the lectures table insist that a lecture and its section belong to the same course.
            $table->unique(['id', 'course_id']);
            $table->index(['course_id', 'position']);
        });

        Schema::create('video_assets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title');
            // On the private "uploads" disk.
            $table->string('path')->unique();
            $table->string('status', 16);
            $table->unsignedBigInteger('size_bytes');
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->foreignUuid('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['status', 'updated_at']);
        });

        Schema::create('lectures', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('course_id')->constrained()->restrictOnDelete();
            $table->uuid('course_section_id');
            $table->foreign(['course_section_id', 'course_id'])->references(['id', 'course_id'])->on('course_sections')->restrictOnDelete();
            $table->foreignUuid('video_asset_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('title_en');
            $table->string('title_ar');
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->string('status', 16)->default('draft');
            // Empty means "as soon as it is published".
            $table->timestamp('available_from')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->index(['course_id', 'status', 'position']);
        });

        Schema::create('materials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('course_id')->constrained()->restrictOnDelete();
            // Empty means the material belongs to the whole course.
            $table->foreignUuid('lecture_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('title_en');
            $table->string('title_ar');
            $table->string('path')->unique();
            $table->string('file_name');
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->boolean('is_published')->default(true);
            $table->boolean('can_download')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->index(['course_id', 'position']);
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('course_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['student_id', 'course_id']);
        });

        // One row for each period of access, so renewals keep the earlier ones.
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('enrollment_id')->constrained()->restrictOnDelete();
            $table->date('starts_on');
            // The last day of access. Empty means no end.
            $table->date('ends_on')->nullable();
            $table->foreignUuid('given_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('stopped_at')->nullable();
            $table->foreignUuid('stopped_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['enrollment_id', 'starts_on', 'ends_on']);
        });

        Schema::create('lecture_progress', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('lecture_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('student_id')->constrained()->restrictOnDelete();
            // Where the video stopped, to continue from there.
            $table->unsignedInteger('position_seconds')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['lecture_id', 'student_id']);
            $table->index(['student_id', 'updated_at']);
        });

        Schema::table('instructors', function (Blueprint $table) {
            $table->string('photo_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('instructors', fn (Blueprint $table) => $table->dropColumn('photo_path'));
        foreach (['lecture_progress', 'subscriptions', 'enrollments', 'materials', 'lectures', 'video_assets', 'course_sections'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
