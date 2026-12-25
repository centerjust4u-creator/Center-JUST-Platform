<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD = ['en' => 'Political Studies', 'ar' => 'الدراسات السياسية'];

    private const NEW = ['en' => 'Political Systems', 'ar' => 'النظم السياسية'];

    /** The seeder never changes a saved course, so it is renamed here. The web address stays, and so does a name the owner typed. */
    public function up(): void
    {
        $this->rename(self::OLD, self::NEW);
    }

    public function down(): void
    {
        $this->rename(self::NEW, self::OLD);
    }

    private function rename(array $from, array $to): void
    {
        foreach (['courses' => 'title', 'subjects' => 'name'] as $table => $column) {
            foreach (['en', 'ar'] as $language) {
                DB::table($table)
                    ->where(['slug' => 'political-studies', "{$column}_$language" => $from[$language]])
                    ->update(["{$column}_$language" => $to[$language], 'updated_at' => now()]);
            }
        }
    }
};
