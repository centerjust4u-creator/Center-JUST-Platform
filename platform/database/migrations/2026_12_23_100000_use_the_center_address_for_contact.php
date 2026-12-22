<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

/** The mailbox info@centerjust.com exists now. An address that the owner has set since then stays. */
return new class extends Migration
{
    public function up(): void
    {
        Setting::where(['key' => 'contact_email', 'value' => 'centerjust4u@gmail.com'])->first()?->update(['value' => 'info@centerjust.com']);
    }
};
