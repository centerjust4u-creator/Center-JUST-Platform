<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD = '+20 109 712 3654';

    private const NEW = '+20 115 319 2007';

    /** The seeder never overwrites a saved number, so the old one is replaced here. A number the owner typed is kept. */
    public function up(): void
    {
        DB::table('system_settings')->where(['key' => 'whatsapp', 'value' => self::OLD])->update(['value' => self::NEW, 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('system_settings')->where(['key' => 'whatsapp', 'value' => self::NEW])->update(['value' => self::OLD, 'updated_at' => now()]);
    }
};
