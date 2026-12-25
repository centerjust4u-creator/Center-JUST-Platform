<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The browser a student signed in with last. Empty until then, so nobody is signed out by this update.
        Schema::table('users', fn (Blueprint $table) => $table->string('device', 40)->nullable());

        // Which rule about the videos a student accepted, word for word, and when. Rows are only ever added.
        Schema::create('video_agreements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained()->restrictOnDelete();
            $table->string('version', 64);
            $table->text('text');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at');
            $table->unique(['student_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_agreements');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('device'));
    }
};
