<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->string('name_en');
            $table->string('name_ar');
            $table->string('summary_en')->nullable();
            $table->string('summary_ar')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->string('name_en');
            $table->string('name_ar');
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('academic_year_subjects', function (Blueprint $table) {
            $table->foreignUuid('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('subject_id')->constrained()->restrictOnDelete();
            $table->primary(['academic_year_id', 'subject_id']);
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->foreignUuid('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('subject_id')->constrained()->restrictOnDelete();
            $table->string('title_en');
            $table->string('title_ar');
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            // Empty means "not announced yet"; the site then says so instead of showing 0.
            $table->decimal('price_egp', 10, 2)->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->unsignedSmallInteger('access_days')->nullable();
            $table->string('status', 16)->default('draft');
            $table->boolean('is_enrollment_open')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->index(['status', 'academic_year_id', 'position']);
        });
    }

    public function down(): void
    {
        foreach (['courses', 'academic_year_subjects', 'subjects', 'academic_years'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
