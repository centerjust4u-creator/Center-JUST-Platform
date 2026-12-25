<?php

namespace Database\Seeders;

use App\Enums\CourseLanguage;
use App\Enums\CourseStatus;
use App\Enums\Term;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\Setting;
use App\Models\Subject;
use Illuminate\Database\Seeder;

/** The academic years and courses the owner gave. Prices and dates are not known yet; the owner types them in the administration. */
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
        // slug, year, English, Arabic, English description, Arabic description (null: not known yet), term
        ['political-studies', 'first-year', 'Political Systems', 'النظم السياسية', 'Political systems and ideas.', 'النظم والأفكار السياسية.', Term::First],
        ['anglo-american-law', 'first-year', 'Anglo-American Law', 'القانون الأنجلو أمريكي', 'Legal systems and principles.', 'النظم والمبادئ القانونية.', Term::First],
        ['international-organizations', 'first-year', 'International Organizations', 'المنظمات الدولية', 'International institutions.', 'المؤسسات الدولية.', Term::First],
        ['international-law', 'second-year', 'International Law', 'القانون الدولي', 'Public international law.', 'القانون الدولي العام.', Term::First],
        ['economic-legislation', 'second-year', 'Economic Legislation', 'التشريعات الاقتصادية', 'Economic legal frameworks.', 'الأطر القانونية الاقتصادية.', Term::First],
        ['money-banking', 'second-year', 'Money & Banking', 'النقود والبنوك', 'Financial and banking studies.', 'الدراسات المالية والمصرفية.', Term::First],
        ['ai-law', 'second-year', 'AI & Law', 'الذكاء الاصطناعي والقانون', 'Law and emerging technologies.', 'القانون والتقنيات الحديثة.', Term::First],
        ['legal-training', 'fourth-year', 'Legal Training (4th)', 'التدريب القانوني (الفرقة الرابعة)', 'Practical legal skills.', 'المهارات القانونية العملية.', Term::First],
        ['economics', 'first-year', 'Economics', 'الاقتصاد', null, null, Term::Second],
        ['criminology', 'first-year', 'Criminology', 'علم الإجرام', null, null, Term::Second],
        ['legal-research', 'first-year', 'Legal Research', 'البحث القانوني', null, null, Term::Second],
        ['contract-law', 'second-year', 'Contract Law', 'قانون العقود', null, null, Term::Second],
        ['international-law-part-2', 'second-year', 'International Law (Part 2)', 'القانون الدولي (الجزء الثاني)', null, null, Term::Second],
        ['legal-training-second-year', 'second-year', 'Legal Training (2nd)', 'التدريب القانوني (الفرقة الثانية)', null, null, Term::Second],
        ['arbitration', 'third-year', 'Arbitration', 'التحكيم', null, null, Term::Second],
        ['administrative-judiciary', 'third-year', 'Administrative Judiciary', 'القضاء الإداري', null, null, Term::Second],
        ['business-law', 'third-year', 'Business Law', 'قانون الأعمال', null, null, Term::Second],
        ['public-finance', 'third-year', 'Public Finance', 'المالية العامة', null, null, Term::Second],
        ['conflict-of-laws', 'fourth-year', 'Conflict of Laws', 'تنازع القوانين', null, null, Term::Second],
        ['administrative-contracts', 'fourth-year', 'Administrative Contracts', 'العقود الإدارية', null, null, Term::Second],
        ['intellectual-property-rights', 'fourth-year', 'Intellectual Property Rights (IPR)', 'حقوق الملكية الفكرية', null, null, Term::Second],
        ['maritime-law', 'fourth-year', 'Maritime Law', 'القانون البحري', null, null, Term::Second],
        ['commercial-contracts', 'fourth-year', 'Commercial Contracts', 'العقود التجارية', null, null, Term::Second],
    ];

    private const ARABIC_COURSES = [
        // slug, year, English, Arabic. Taught in Arabic, all in the second term; the owner has not said their instructors yet.
        ['constitutional-law-arabic', 'first-year', 'Constitutional Law', 'قانون دستوري'],
        ['personal-status-non-muslims-arabic', 'first-year', 'Personal Status for Non-Muslims', 'أحوال شخصية لغير المسلمين'],
        ['islamic-sharia-arabic', 'first-year', 'Islamic Sharia', 'الشريعة الإسلامية'],
        ['critical-thinking-arabic', 'first-year', 'Critical Thinking', 'التفكير النقدي'],
        ['civil-law-arabic', 'second-year', 'Civil Law', 'القانون المدني'],
        ['administrative-law-arabic', 'second-year', 'Administrative Law', 'القانون الإداري'],
        ['criminal-law-second-year-arabic', 'second-year', 'Criminal Law (2nd)', 'القانون الجنائي (الفرقة الثانية)'],
        ['administrative-judiciary-arabic', 'third-year', 'Administrative Judiciary', 'القضاء الإداري'],
        ['civil-procedure-law-arabic', 'third-year', 'Civil Procedure Law', 'قانون المرافعات'],
        ['criminal-law-third-year-arabic', 'third-year', 'Criminal Law (3rd)', 'القانون الجنائي (الفرقة الثالثة)'],
        ['criminal-procedure-arabic', 'fourth-year', 'Criminal Procedure', 'الإجراءات الجنائية'],
        ['compulsory-enforcement-arabic', 'fourth-year', 'Compulsory Enforcement', 'التنفيذ الجبري'],
    ];

    private const SECOND_TERM_INSTRUCTOR = 'Dr. Farag';

    /** Courses whose subject has another name: two years share it, or its questions must stay apart from those of the English course. */
    private const SUBJECTS = [
        // course slug => slug, English, Arabic of the subject
        'legal-training' => ['legal-training', 'Legal Training', 'التدريب القانوني'],
        'legal-training-second-year' => ['legal-training', 'Legal Training', 'التدريب القانوني'],
        'criminal-law-second-year-arabic' => ['criminal-law-arabic', 'Criminal Law', 'القانون الجنائي'],
        'criminal-law-third-year-arabic' => ['criminal-law-arabic', 'Criminal Law', 'القانون الجنائي'],
        'administrative-judiciary-arabic' => ['administrative-judiciary-arabic', 'Administrative Judiciary (Arabic)', 'القضاء الإداري (بالعربية)'],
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

        $arabic = array_map(fn (array $course) => [...$course, null, null, Term::Second, CourseLanguage::Arabic], self::ARABIC_COURSES);
        foreach ([...self::COURSES, ...$arabic] as $index => $details) {
            [$slug, $year, $en, $ar, $descriptionEn, $descriptionAr, $term] = $details;
            $language = $details[7] ?? CourseLanguage::English;
            if (Course::where('slug', $slug)->exists()) {
                continue;
            }
            $year = AcademicYear::where('slug', $year)->firstOrFail();
            [$subjectSlug, $subjectEn, $subjectAr] = self::SUBJECTS[$slug] ?? [$slug, $en, $ar];
            $subject = Subject::firstOrCreate(['slug' => $subjectSlug], ['name_en' => $subjectEn, 'name_ar' => $subjectAr]);
            $subject->academicYears()->syncWithoutDetaching($year);
            $course = Course::create([
                'slug' => $slug,
                'academic_year_id' => $year->id,
                'subject_id' => $subject->id,
                'term' => $term,
                'language' => $language,
                'title_en' => $en, 'title_ar' => $ar,
                'description_en' => $descriptionEn, 'description_ar' => $descriptionAr,
                'status' => CourseStatus::Published,
                'is_enrollment_open' => true,
                'is_featured' => in_array($slug, self::FEATURED, true),
                'position' => $index + 1,
            ]);
            // The owner said who teaches the English courses of the second term. The profile is one the owner made, so a new site does not have it.
            if ($term === Term::Second && $language === CourseLanguage::English) {
                $course->instructors()->attach(Instructor::where('name_en', self::SECOND_TERM_INSTRUCTOR)->first());
            }
        }
    }
}
