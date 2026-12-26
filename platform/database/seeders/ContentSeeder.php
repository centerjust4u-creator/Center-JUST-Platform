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
        // slug, year, English, Arabic, term. Taught in Arabic; the owner adds their instructors in the administration.
        ['constitutional-law-arabic', 'first-year', 'Constitutional Law', 'قانون دستوري', Term::Second],
        ['personal-status-non-muslims-arabic', 'first-year', 'Personal Status for Non-Muslims', 'أحوال شخصية لغير المسلمين', Term::Second],
        ['islamic-sharia-arabic', 'first-year', 'Islamic Sharia (1st)', 'الشريعة الإسلامية (الفرقة الأولى)', Term::Second],
        ['critical-thinking-arabic', 'first-year', 'Critical Thinking', 'التفكير النقدي', Term::Second],
        ['civil-law-arabic', 'second-year', 'Civil Law (2nd)', 'القانون المدني (الفرقة الثانية)', Term::Second],
        ['administrative-law-arabic', 'second-year', 'Administrative Law (Second Term)', 'القانون الإداري (الفصل الثاني)', Term::Second],
        ['criminal-law-second-year-arabic', 'second-year', 'Criminal Law (2nd)', 'القانون الجنائي (الفرقة الثانية)', Term::Second],
        ['administrative-judiciary-arabic', 'third-year', 'Administrative Judiciary (Second Term)', 'القضاء الإداري (الفصل الثاني)', Term::Second],
        ['civil-procedure-law-arabic', 'third-year', 'Civil Procedure Law', 'قانون المرافعات', Term::Second],
        ['criminal-law-third-year-arabic', 'third-year', 'Criminal Law (3rd)', 'القانون الجنائي (الفرقة الثالثة)', Term::Second],
        ['criminal-procedure-arabic', 'fourth-year', 'Criminal Procedure', 'الإجراءات الجنائية', Term::Second],
        ['compulsory-enforcement-arabic', 'fourth-year', 'Compulsory Enforcement', 'التنفيذ الجبري', Term::Second],
        ['introduction-to-legal-sciences-arabic', 'first-year', 'Introduction to Legal Sciences', 'مدخل العلوم القانونية', Term::First],
        ['history-of-legal-systems-arabic', 'first-year', 'History of Legal Systems (History of Law)', 'تاريخ النظم القانونية (تاريخ القانون)', Term::First],
        ['law-of-evidence-arabic', 'second-year', 'Law of Evidence', 'قانون الإثبات', Term::First],
        ['civil-law-sources-of-obligation-arabic', 'second-year', 'Civil Law (Sources of Obligation)', 'القانون المدني (مصادر الالتزام)', Term::First],
        ['islamic-sharia-second-year-arabic', 'second-year', 'Islamic Sharia (2nd)', 'الشريعة الإسلامية (الفرقة الثانية)', Term::First],
        ['administrative-law-first-term-arabic', 'second-year', 'Administrative Law (First Term)', 'القانون الإداري (الفصل الأول)', Term::First],
        ['penal-law-arabic', 'second-year', 'Penal Law', 'قانون العقوبات', Term::First],
        ['labour-law-arabic', 'third-year', 'Labour Law', 'قانون العمل', Term::First],
        ['commercial-law-companies-arabic', 'third-year', 'Commercial Law (Commercial Companies)', 'القانون التجاري (الشركات التجارية)', Term::First],
        ['administrative-judiciary-first-term-arabic', 'third-year', 'Administrative Judiciary (First Term)', 'القضاء الإداري (الفصل الأول)', Term::First],
        ['civil-procedure-law-part-1-arabic', 'third-year', 'Civil Procedure Law (1)', 'قانون المرافعات (1)', Term::First],
        ['nationality-and-status-of-foreigners-arabic', 'third-year', 'Nationality and the Status of Foreigners', 'الجنسية ومركز الأجانب', Term::First],
        ['civil-law-third-year-arabic', 'third-year', 'Civil Law (3rd)', 'القانون المدني (الفرقة الثالثة)', Term::First],
        ['special-criminal-legislation-arabic', 'third-year', 'Special Criminal Legislation', 'التشريعات الجنائية الخاصة', Term::First],
        ['tax-legislation-arabic', 'fourth-year', 'Tax Legislation', 'التشريع الضريبي', Term::First],
        ['civil-law-fourth-year-arabic', 'fourth-year', 'Civil Law (4th)', 'القانون المدني (الفرقة الرابعة)', Term::First],
        ['social-legislation-arabic', 'fourth-year', 'Social Legislation', 'التشريعات الاجتماعية', Term::First],
        ['principles-of-jurisprudence-arabic', 'fourth-year', 'Principles of Islamic Jurisprudence', 'أصول الفقه', Term::First],
    ];

    private const SECOND_TERM_INSTRUCTOR = 'Dr. Farag';

    /** Courses whose subject has another name: two years share it, or its questions must stay apart from those of the English course. */
    private const SUBJECTS = [
        // course slug => slug, English, Arabic of the subject
        'legal-training' => ['legal-training', 'Legal Training', 'التدريب القانوني'],
        'legal-training-second-year' => ['legal-training', 'Legal Training', 'التدريب القانوني'],
        'criminal-law-second-year-arabic' => ['criminal-law-arabic', 'Criminal Law', 'القانون الجنائي'],
        'criminal-law-third-year-arabic' => ['criminal-law-arabic', 'Criminal Law', 'القانون الجنائي'],
        'administrative-judiciary-arabic' => ['administrative-judiciary-arabic', 'Administrative Judiciary (Arabic, Second Term)', 'القضاء الإداري (الفصل الثاني)'],
        'administrative-judiciary-first-term-arabic' => ['administrative-judiciary-first-term-arabic', 'Administrative Judiciary (Arabic, First Term)', 'القضاء الإداري (الفصل الأول)'],
        'islamic-sharia-arabic' => ['islamic-sharia-arabic', 'Islamic Sharia', 'الشريعة الإسلامية'],
        'islamic-sharia-second-year-arabic' => ['islamic-sharia-arabic', 'Islamic Sharia', 'الشريعة الإسلامية'],
        'civil-law-arabic' => ['civil-law-arabic', 'Civil Law', 'القانون المدني'],
        'civil-law-third-year-arabic' => ['civil-law-arabic', 'Civil Law', 'القانون المدني'],
        'civil-law-fourth-year-arabic' => ['civil-law-arabic', 'Civil Law', 'القانون المدني'],
    ];

    /** A first wording. The owner changes it under "Rule for videos". */
    private const VIDEO_RULE_EN = <<<'TEXT'
        The lecture videos belong to CENTER JUST and are for your own study only.
        You may not record, copy, download, share, sell or publish them, in whole or in part, and you may not let anyone else use your account.
        Your name and phone number appear on every video.
        If you break this rule, your account will be closed without a refund, and CENTER JUST may take legal action against you.
        TEXT;

    private const VIDEO_RULE_AR = <<<'TEXT'
        محاضرات الفيديو ملك لـ CENTER JUST، وهي لمذاكرتك الشخصية فقط.
        لا يجوز لك تسجيلها أو نسخها أو تنزيلها أو مشاركتها أو بيعها أو نشرها، كلها أو جزء منها، ولا أن تسمح لأي شخص آخر باستخدام حسابك.
        يظهر اسمك ورقم هاتفك على كل فيديو.
        إذا خالفت هذه القاعدة يُغلق حسابك دون رد أي مبالغ، ويحق لـ CENTER JUST اتخاذ الإجراءات القانونية ضدك.
        TEXT;

    private const FEATURED = ['anglo-american-law', 'international-law', 'legal-training'];

    public function run(): void
    {
        Setting::firstOrCreate(['key' => 'contact_email'], ['value' => 'info@centerjust.com']);
        Setting::firstOrCreate(['key' => 'whatsapp'], ['value' => '+20 115 319 2007']);
        Setting::firstOrCreate(['key' => 'slogan_en'], ['value' => 'The Center You Can Trust']);
        Setting::firstOrCreate(['key' => 'slogan_ar'], ['value' => 'المركز الجدير بثقتك']);
        Setting::firstOrCreate(['key' => 'video_rule_en'], ['value' => self::VIDEO_RULE_EN]);
        Setting::firstOrCreate(['key' => 'video_rule_ar'], ['value' => self::VIDEO_RULE_AR]);

        foreach (self::YEARS as $index => [$slug, $en, $ar, $summaryEn, $summaryAr]) {
            AcademicYear::firstOrCreate(['slug' => $slug], [
                'name_en' => $en, 'name_ar' => $ar,
                'summary_en' => $summaryEn, 'summary_ar' => $summaryAr,
                'position' => $index + 1,
            ]);
        }

        $arabic = array_map(fn (array $course) => [...array_slice($course, 0, 4), null, null, $course[4], CourseLanguage::Arabic], self::ARABIC_COURSES);
        foreach ([...self::COURSES, ...$arabic] as $index => $details) {
            [$slug, $year, $en, $ar, $descriptionEn, $descriptionAr, $term] = $details;
            $language = $details[7] ?? CourseLanguage::English;
            if (Course::where('slug', $slug)->exists()) {
                continue;
            }
            $year = AcademicYear::where('slug', $year)->firstOrFail();
            [$subjectSlug, $subjectEn, $subjectAr] = self::SUBJECTS[$slug] ?? [$slug, $en, $ar];
            $subject = Subject::firstOrCreate(['slug' => $subjectSlug], ['name_en' => $subjectEn, 'name_ar' => $subjectAr, 'language' => $language]);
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
