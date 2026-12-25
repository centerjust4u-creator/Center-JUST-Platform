<?php

namespace Database\Seeders;

use App\Enums\CourseStatus;
use App\Enums\Term;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Setting;
use App\Models\Subject;
use Illuminate\Database\Seeder;

/** The academic years and courses of the owner's existing website. Prices, dates and instructors are not known yet. */
class ContentSeeder extends Seeder
{
    private const YEARS = [
        // slug, English, Arabic, English summary, Arabic summary
        ['first-year', 'First Year', 'الفرقة الأولى', 'Foundations of legal study', 'أساسيات الدراسة القانونية'],
        ['second-year', 'Second Year', 'الفرقة الثانية', 'Core legal concepts', 'المفاهيم القانونية الأساسية'],
        ['third-year', 'Third Year', 'الفرقة الثالثة', 'Advanced legal subjects', 'المواد القانونية المتقدمة'],
        ['fourth-year', 'Fourth Year', 'الفرقة الرابعة', 'Specialized and applied law', 'القانون التخصصي والتطبيقي'],
    ];

    private const COURSES = [
        // slug, year, English, Arabic, English description, Arabic description
        ['political-studies', 'first-year', 'Political Studies', 'الدراسات السياسية', 'Political systems and ideas.', 'النظم والأفكار السياسية.'],
        ['anglo-american-law', 'first-year', 'Anglo-American Law', 'القانون الأنجلو أمريكي', 'Legal systems and principles.', 'النظم والمبادئ القانونية.'],
        ['international-organizations', 'first-year', 'International Organizations', 'المنظمات الدولية', 'International institutions.', 'المؤسسات الدولية.'],
        ['international-law', 'second-year', 'International Law', 'القانون الدولي', 'Public international law.', 'القانون الدولي العام.'],
        ['economic-legislation', 'second-year', 'Economic Legislation', 'التشريعات الاقتصادية', 'Economic legal frameworks.', 'الأطر القانونية الاقتصادية.'],
        ['money-banking', 'second-year', 'Money & Banking', 'النقود والبنوك', 'Financial and banking studies.', 'الدراسات المالية والمصرفية.'],
        ['ai-law', 'second-year', 'AI & Law', 'الذكاء الاصطناعي والقانون', 'Law and emerging technologies.', 'القانون والتقنيات الحديثة.'],
        ['legal-training', 'fourth-year', 'Legal Training', 'التدريب القانوني', 'Practical legal skills.', 'المهارات القانونية العملية.'],
    ];

    private const FEATURED = ['anglo-american-law', 'international-law', 'legal-training'];

    public function run(): void
    {
        Setting::firstOrCreate(['key' => 'contact_email'], ['value' => 'info@centerjust.com']);
        Setting::firstOrCreate(['key' => 'whatsapp'], ['value' => '+20 115 319 2007']);
        Setting::firstOrCreate(['key' => 'slogan_en'], ['value' => 'The Center You Can Trust']);
        Setting::firstOrCreate(['key' => 'slogan_ar'], ['value' => 'المركز الجدير بثقتك']);

        foreach (self::YEARS as $index => [$slug, $en, $ar, $summaryEn, $summaryAr]) {
            AcademicYear::firstOrCreate(['slug' => $slug], [
                'name_en' => $en, 'name_ar' => $ar,
                'summary_en' => $summaryEn, 'summary_ar' => $summaryAr,
                'position' => $index + 1,
            ]);
        }

        foreach (self::COURSES as $index => [$slug, $year, $en, $ar, $descriptionEn, $descriptionAr]) {
            if (Course::where('slug', $slug)->exists()) {
                continue;
            }
            $year = AcademicYear::where('slug', $year)->firstOrFail();
            $subject = Subject::firstOrCreate(['slug' => $slug], ['name_en' => $en, 'name_ar' => $ar]);
            $subject->academicYears()->syncWithoutDetaching($year);
            Course::create([
                'slug' => $slug,
                'academic_year_id' => $year->id,
                'subject_id' => $subject->id,
                'term' => Term::First,
                'title_en' => $en, 'title_ar' => $ar,
                'description_en' => $descriptionEn, 'description_ar' => $descriptionAr,
                'status' => CourseStatus::Published,
                'is_enrollment_open' => true,
                'is_featured' => in_array($slug, self::FEATURED, true),
                'position' => $index + 1,
            ]);
        }
    }
}
