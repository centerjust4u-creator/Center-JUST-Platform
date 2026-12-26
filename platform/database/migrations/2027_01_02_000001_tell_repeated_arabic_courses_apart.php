<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const COURSES = [
        // slug => old and new, English and Arabic
        'islamic-sharia-arabic' => [['Islamic Sharia', 'الشريعة الإسلامية'], ['Islamic Sharia (1st)', 'الشريعة الإسلامية (الفرقة الأولى)']],
        'civil-law-arabic' => [['Civil Law', 'القانون المدني'], ['Civil Law (2nd)', 'القانون المدني (الفرقة الثانية)']],
        'administrative-law-arabic' => [['Administrative Law', 'القانون الإداري'], ['Administrative Law (Second Term)', 'القانون الإداري (الفصل الثاني)']],
        'administrative-judiciary-arabic' => [['Administrative Judiciary', 'القضاء الإداري'], ['Administrative Judiciary (Second Term)', 'القضاء الإداري (الفصل الثاني)']],
    ];

    private const SUBJECTS = [
        'administrative-law-arabic' => [['Administrative Law', 'القانون الإداري'], ['Administrative Law (Second Term)', 'القانون الإداري (الفصل الثاني)']],
        'administrative-judiciary-arabic' => [['Administrative Judiciary (Arabic)', 'القضاء الإداري (بالعربية)'], ['Administrative Judiciary (Arabic, Second Term)', 'القضاء الإداري (الفصل الثاني)']],
    ];

    /** The first-term courses repeat these names. The seeder never changes a saved course, so they are renamed here. A name the owner typed stays. */
    public function up(): void
    {
        foreach (self::COURSES as $slug => [$old, $new]) {
            $this->rename('courses', 'title', $slug, $old, $new);
        }
        foreach (self::SUBJECTS as $slug => [$old, $new]) {
            $this->rename('subjects', 'name', $slug, $old, $new);
        }
    }

    public function down(): void
    {
        foreach (self::COURSES as $slug => [$old, $new]) {
            $this->rename('courses', 'title', $slug, $new, $old);
        }
        foreach (self::SUBJECTS as $slug => [$old, $new]) {
            $this->rename('subjects', 'name', $slug, $new, $old);
        }
    }

    private function rename(string $table, string $column, string $slug, array $from, array $to): void
    {
        foreach (['en', 'ar'] as $index => $language) {
            DB::table($table)->where(['slug' => $slug, "{$column}_$language" => $from[$index]])
                ->update(["{$column}_$language" => $to[$index], 'updated_at' => now()]);
        }
    }
};
