<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD = ['en' => 'Legal Training', 'ar' => 'التدريب القانوني'];

    private const NEW = [
        'legal-training-second-year' => ['en' => 'Legal Training (2nd)', 'ar' => 'التدريب القانوني (الفرقة الثانية)'],
        'legal-training' => ['en' => 'Legal Training (4th)', 'ar' => 'التدريب القانوني (الفرقة الرابعة)'],
    ];

    /** The seeder never changes a saved course, so they are renamed here. A name the owner typed stays, and so does the subject they share. */
    public function up(): void
    {
        foreach (self::NEW as $slug => $new) {
            $this->rename($slug, self::OLD, $new);
        }
    }

    public function down(): void
    {
        foreach (self::NEW as $slug => $new) {
            $this->rename($slug, $new, self::OLD);
        }
    }

    private function rename(string $slug, array $from, array $to): void
    {
        foreach (['en', 'ar'] as $language) {
            DB::table('courses')->where(['slug' => $slug, "title_$language" => $from[$language]])
                ->update(["title_$language" => $to[$language], 'updated_at' => now()]);
        }
    }
};
