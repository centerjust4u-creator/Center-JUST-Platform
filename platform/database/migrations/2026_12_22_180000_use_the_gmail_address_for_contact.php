<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

/** Nothing receives mail at info@centerjust.com yet, so the owner uses this address until the mailbox exists. */
return new class extends Migration
{
    public function up(): void
    {
        Setting::where(['key' => 'contact_email', 'value' => 'info@centerjust.com'])->first()?->update(['value' => 'centerjust4u@gmail.com']);
    }
};
