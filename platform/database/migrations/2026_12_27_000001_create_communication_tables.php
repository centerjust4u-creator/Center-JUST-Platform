<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('kind', 16);
            $table->string('title_en')->nullable();
            $table->string('title_ar')->nullable();
            $table->text('body_en')->nullable();
            $table->text('body_ar')->nullable();
            $table->string('audience', 16);
            $table->boolean('send_email')->default(false);
            // Set for an announcement that goes out by itself later.
            $table->timestamp('publish_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->foreignUuid('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['sent_at', 'publish_at']);
        });

        // Whom an announcement is for. Each row names one year, subject, course or person.
        Schema::create('announcement_targets', function (Blueprint $table) {
            $table->foreignUuid('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_year_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignUuid('subject_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignUuid('course_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained()->restrictOnDelete();
        });

        // What each person is told in their portal, and whether it also goes out by email.
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->restrictOnDelete();
            $table->string('kind', 32);
            $table->foreignUuid('announcement_id')->nullable()->constrained()->restrictOnDelete();
            // Names and dates for the text, in both languages.
            $table->json('data')->nullable();
            $table->string('link')->nullable();
            $table->timestamp('read_at')->nullable();
            // Emails that can wait. The mailbox may send only so many a day; see Notice::sendWaitingEmails.
            $table->boolean('wants_email')->default(false);
            $table->unsignedTinyInteger('email_attempts')->default(0);
            $table->timestamp('emailed_at')->nullable()->index();
            $table->timestamps();
            $table->unique(['announcement_id', 'user_id']);
            $table->index(['user_id', 'created_at']);
            $table->index(['wants_email', 'emailed_at', 'created_at']);
        });

        // The conversation after a request or message. Rows are only ever added.
        Schema::create('messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('inquiry_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('user_id')->constrained()->restrictOnDelete();
            $table->boolean('from_staff');
            $table->text('body');
            $table->timestamp('created_at');
            $table->index(['inquiry_id', 'created_at']);
        });

        Schema::table('exam_attempts', fn (Blueprint $table) => $table->timestamp('result_announced_at')->nullable());
        Schema::table('subscriptions', fn (Blueprint $table) => $table->timestamp('reminded_at')->nullable());

        // Students have already seen the results that are out today, so nobody is told about those again.
        DB::table('exam_attempts')->whereNotNull('graded_at')->whereIn('exam_id', DB::table('exams')->select('id')
            ->where(fn ($query) => $query->where('release_automatically', true)->orWhereNotNull('results_published_at')))
            ->update(['result_announced_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn('reminded_at'));
        Schema::table('exam_attempts', fn (Blueprint $table) => $table->dropColumn('result_announced_at'));
        foreach (['messages', 'notifications', 'announcement_targets', 'announcements'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
