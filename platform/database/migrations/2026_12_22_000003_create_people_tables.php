<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignUuid('academic_year_id')->constrained()->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('instructors', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Empty until the instructor has a sign-in of their own.
            $table->foreignUuid('user_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('name_en');
            $table->string('name_ar');
            $table->text('bio_en')->nullable();
            $table->text('bio_ar')->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('instructor_assignments', function (Blueprint $table) {
            $table->foreignUuid('instructor_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('course_id')->constrained()->cascadeOnDelete();
            $table->primary(['instructor_id', 'course_id']);
        });

        // Contact messages, and students' requests for a place in a course.
        Schema::create('inquiries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('topic', 32);
            $table->foreignUuid('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignUuid('academic_year_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignUuid('course_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 32)->nullable();
            $table->string('study_mode', 16)->nullable();
            $table->text('message')->nullable();
            $table->string('locale', 2);
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            $table->index(['handled_at', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['inquiries', 'instructor_assignments', 'instructors', 'students'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
