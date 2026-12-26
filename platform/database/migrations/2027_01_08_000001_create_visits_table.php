<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row for each browser on each day it opened the website. Nothing in it says who the person is.
        Schema::create('visits', function (Blueprint $table) {
            // A random text kept in the browser's cookie.
            $table->uuid('visitor');
            // The day in Cairo.
            $table->date('day');
            $table->primary(['visitor', 'day']);
            $table->index('day');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
