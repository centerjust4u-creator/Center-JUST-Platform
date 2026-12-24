<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('subject_id')->constrained()->restrictOnDelete();
            // Empty means every year that studies the subject.
            $table->foreignUuid('academic_year_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignUuid('chapter_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->string('difficulty', 10);
            $table->decimal('marks', 6, 2);
            // A question may exist in one language only.
            $table->text('text_en')->nullable();
            $table->text('text_ar')->nullable();
            $table->text('explanation_en')->nullable();
            $table->text('explanation_ar')->nullable();
            $table->string('status', 16)->default('draft');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['subject_id', 'status', 'chapter_id', 'difficulty']);
        });

        // Choices, accepted short answers, or the pairs of a matching question.
        Schema::create('question_options', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('question_id')->constrained()->cascadeOnDelete();
            $table->text('text_en')->nullable();
            $table->text('text_ar')->nullable();
            $table->text('match_en')->nullable();
            $table->text('match_ar')->nullable();
            $table->boolean('is_correct')->default(false);
            $table->unsignedSmallInteger('position');
            $table->index(['question_id', 'position']);
        });

        Schema::create('question_topics', function (Blueprint $table) {
            $table->foreignUuid('question_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('topic_id')->constrained()->cascadeOnDelete();
            $table->primary(['question_id', 'topic_id']);
        });

        Schema::create('exams', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // The subject and the academic year of an exam are those of its course.
            $table->foreignUuid('course_id')->constrained()->restrictOnDelete();
            $table->string('title_en');
            $table->string('title_ar');
            $table->text('instructions_en')->nullable();
            $table->text('instructions_ar')->nullable();
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedSmallInteger('attempts_allowed')->default(1);
            $table->unsignedTinyInteger('pass_percent')->default(50);
            $table->timestamp('opens_at')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->string('selection', 16)->default('manual');
            // For drawn questions: a new draw for each attempt, or one draw for everybody.
            $table->boolean('draw_for_each')->default(true);
            $table->boolean('shuffle_questions')->default(true);
            $table->boolean('shuffle_options')->default(true);
            $table->boolean('release_automatically')->default(false);
            $table->string('review', 16)->default('after-close');
            $table->string('status', 16)->default('draft');
            $table->timestamp('results_published_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['course_id', 'status', 'opens_at']);
        });

        // "Draw 10 easy questions of this topic, 2 marks each."
        Schema::create('exam_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('exam_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('chapter_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('topic_id')->nullable()->constrained()->nullOnDelete();
            $table->string('difficulty', 10)->nullable();
            $table->string('type', 20)->nullable();
            $table->unsignedSmallInteger('count');
            $table->decimal('marks', 6, 2);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        // The questions of an exam. "content" is the frozen copy made at publication, so the bank can change afterwards.
        Schema::create('exam_questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('exam_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('question_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('exam_rule_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('marks', 6, 2);
            $table->unsignedInteger('position')->default(0);
            $table->string('type', 20)->nullable();
            $table->json('content')->nullable();
            $table->timestamps();
            $table->unique(['exam_id', 'question_id']);
        });

        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('exam_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('student_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('number');
            $table->timestamp('started_at');
            $table->timestamp('deadline_at');
            $table->timestamp('submitted_at')->nullable();
            $table->boolean('ended_by_time')->default(false);
            $table->timestamp('graded_at')->nullable();
            // The result. The score stays empty until every answer has its marks.
            $table->decimal('total_marks', 8, 2);
            $table->decimal('score', 8, 2)->nullable();
            $table->decimal('percent', 5, 2)->nullable();
            $table->boolean('passed')->nullable();
            $table->text('feedback')->nullable();
            // A cancelled attempt is kept, but no longer counts.
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignUuid('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['exam_id', 'student_id', 'number']);
            $table->index(['student_id', 'submitted_at']);
            $table->index(['submitted_at', 'deadline_at']);
        });

        // One row for each question of the student's paper, made when the attempt starts.
        Schema::create('student_answers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('exam_attempt_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('exam_question_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('position');
            $table->json('option_order')->nullable();
            $table->json('response')->nullable();
            $table->boolean('marked_for_review')->default(false);
            $table->decimal('marks_awarded', 6, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->timestamps();
            $table->unique(['exam_attempt_id', 'exam_question_id']);
        });

        // Every mark given by a person, so that a later change never hides the earlier one.
        Schema::create('grading_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_answer_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('graded_by')->constrained('users')->restrictOnDelete();
            $table->decimal('marks_before', 6, 2)->nullable();
            $table->decimal('marks', 6, 2);
            $table->text('feedback')->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['grading_records', 'student_answers', 'exam_attempts', 'exam_questions', 'exam_rules', 'exams', 'question_topics', 'question_options', 'questions'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
