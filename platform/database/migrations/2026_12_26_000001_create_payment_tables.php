<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('course_id')->constrained()->restrictOnDelete();
            $table->string('status', 16)->default('pending');
            // The price on the day the student paid. A later change of the course's price does not touch it.
            $table->decimal('price_egp', 10, 2);
            // What staff saw arriving in the account. Empty until the payment is approved.
            $table->decimal('received_egp', 10, 2)->nullable();
            $table->char('currency', 3)->default('EGP');
            $table->string('reference', 64)->index();
            // The same number, only while the payment is approved. The database itself refuses a second approval of it.
            $table->string('approved_reference', 64)->nullable()->unique();
            $table->string('study_mode', 16)->nullable();
            $table->text('message')->nullable();
            // The period of access this payment opened.
            $table->foreignUuid('subscription_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('payment_proofs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('payment_id')->constrained()->restrictOnDelete();
            // On the private "uploads" disk.
            $table->string('path')->unique();
            $table->string('file_name');
            $table->timestamps();
        });

        // Every decision about a payment. Rows are only ever added.
        Schema::create('payment_verifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('payment_id')->constrained()->restrictOnDelete();
            $table->string('decision', 16);
            $table->string('reason', 32)->nullable();
            $table->text('note')->nullable();
            $table->foreignUuid('decided_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
            $table->index(['decision', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['payment_verifications', 'payment_proofs', 'payments'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
