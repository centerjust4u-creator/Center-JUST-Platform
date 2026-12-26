<?php

namespace Tests\Feature;

use App\Enums\CourseLanguage;
use App\Enums\CourseStatus;
use App\Enums\Role;
use App\Enums\Term;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\Setting;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WebsiteTest extends TestCase
{
    public static function pages(): array
    {
        return collect(['/', '/about', '/programs', '/courses', '/courses/ai-law', '/instructors', '/student-success', '/app', '/contact', '/register', '/login', '/forgot-password'])
            ->mapWithKeys(fn ($page) => [$page => [$page]])->all();
    }

    #[DataProvider('pages')]
    public function test_every_public_page_opens_in_both_languages(string $page): void
    {
        $this->get($page.'?lang=en')->assertOk()->assertSee('<html lang="en" dir="ltr">', false);
        $this->get($page.'?lang=ar')->assertOk()->assertSee('<html lang="ar" dir="rtl">', false);
    }

    public function test_every_text_in_the_code_has_an_arabic_version(): void
    {
        $arabic = json_decode(file_get_contents(lang_path('ar.json')), true, flags: JSON_THROW_ON_ERROR);
        $files = [...File::allFiles(resource_path('views')), ...File::allFiles(app_path())];
        foreach ($files as $file) {
            preg_match_all("/__\\('((?:[^'\\\\]|\\\\.)*)'/", $file->getContents(), $found);
            foreach ($found[1] as $text) {
                $this->assertArrayHasKey(stripslashes($text), $arabic, $file->getFilename());
            }
        }
    }

    public function test_the_language_is_remembered_between_pages(): void
    {
        $this->get('/?lang=ar');
        $this->get('/about')->assertSee('dir="rtl"', false)->assertSee('من نحن');
        $this->get('/about?lang=nonsense')->assertSee('dir="rtl"', false);
    }

    public function test_addresses_of_the_old_website_still_work(): void
    {
        $this->get('/index.html')->assertRedirect('/');
        $this->get('/register.html?course=ai-law')->assertRedirect('/register?course=ai-law');
        $this->get('/student-login.html')->assertRedirect('/login');
        $this->get('/anything-else.html')->assertNotFound();
    }

    public function test_the_website_can_be_opened_from_an_icon_on_the_phone(): void
    {
        $this->get('/')->assertSee('rel="manifest" href="'.asset('manifest.json'), false)->assertSee('href="'.route('app').'"', false);
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('standalone', $manifest['display']);
        foreach ($manifest['icons'] as $icon) {
            [$width, $height] = getimagesize(public_path($icon['src']));
            $this->assertSame($icon['sizes'], "{$width}x{$height}");
        }

        // The icon leads everyone to their own pages.
        $this->get($manifest['start_url'])->assertRedirect('/');
        $this->actingAs($this->student())->get($manifest['start_url'])->assertRedirect('/learn');
        $this->get('/learn')->assertSee('href="'.route('app').'"', false);
        $this->actingAs($this->staff(Role::SuperAdministrator))->get($manifest['start_url'])->assertRedirect('/admin');
    }

    public function test_courses_can_be_filtered_by_year(): void
    {
        $this->get('/courses?year=first-year')->assertSee('Anglo-American Law')->assertDontSee('Legal Training');
        $this->get('/courses?year=third-year')->assertSeeInOrder(['Third Year', 'First Term', 'Second Term'])->assertDontSee('Legal Training');
    }

    public function test_courses_are_divided_by_term_once_they_have_one(): void
    {
        // The tab with the courses in Arabic, all of the second term, has a test of its own.
        Course::where('language', CourseLanguage::Arabic)->delete();
        // Every year has courses in the second term; the first term of the third year is still empty.
        $this->get('/courses?year=first-year')->assertSeeInOrder(['First Term', 'Political Systems', 'Second Term', 'Economics', 'Criminology', 'Legal Research'])
            ->assertDontSee('The courses of this term will be listed here.')->assertDontSee('Term not announced yet');
        $this->get('/courses?year=second-year')->assertSeeInOrder(['AI &amp; Law', 'Second Term', 'Contract Law', 'International Law (Part 2)', 'Legal Training'], false);
        $this->get('/courses?year=third-year')->assertSeeInOrder(['The courses of this term will be listed here.', 'Arbitration', 'Administrative Judiciary', 'Business Law', 'Public Finance']);
        $this->get('/courses?year=fourth-year')->assertSeeInOrder(['Legal Training', 'Second Term', 'Conflict of Laws', 'Administrative Contracts', 'Intellectual Property Rights (IPR)', 'Maritime Law', 'Commercial Contracts']);

        Course::query()->update(['term' => null]);
        $this->get('/courses?year=first-year')->assertDontSee('First Term')->assertDontSee('Term not announced yet');

        Course::firstWhere('slug', 'anglo-american-law')->update(['term' => Term::Second]);
        Course::firstWhere('slug', 'international-organizations')->update(['term' => Term::First]);
        foreach (['/courses?year=first-year', '/programs', '/'] as $page) {
            $this->get($page)->assertSeeInOrder(['First Term', 'International Organizations', 'Second Term', 'Anglo-American Law', 'Term not announced yet', 'Political Systems']);
        }
        $this->get('/courses?year=first-year&term=second')->assertSee('Anglo-American Law')->assertDontSee('International Organizations')->assertDontSee('Political Systems');
        $this->get('/courses?year=first-year&term=nonsense')->assertOk()->assertSee('Political Systems');
        $this->get('/courses?term[]=first')->assertOk();
        $this->get('/courses/anglo-american-law')->assertSee('First Year · Second Term');
        $this->get('/courses?lang=ar')->assertSee('الفصل الدراسي الأول');
    }

    public function test_courses_taught_in_arabic_have_their_own_tab(): void
    {
        $this->assertSame(23, Course::where('language', CourseLanguage::English)->count());
        // A year that has no course in Arabic yet says so in its tab.
        Course::where('language', CourseLanguage::Arabic)->delete();
        $page = $this->get('/courses')->assertSeeInOrder(['All years', 'First Year', 'English Courses', 'Arabic Courses', 'Political Systems', 'New courses will be listed here.', 'Second Year', 'English Courses', 'Arabic Courses']);
        $this->assertSame(4, substr_count($page->content(), 'class="course-tabs"'));
        $page->assertSee('name="first-year" value="english" checked', false)->assertDontSee('value="arabic" checked', false);

        $this->course('economics')->update(['language' => CourseLanguage::Arabic]);
        $this->get('/courses?year=first-year')->assertSeeInOrder(['taught-in-english', 'Criminology', 'taught-in-arabic', 'Second Term', 'الاقتصاد'], false)
            ->assertDontSee('New courses will be listed here.');
        $this->get('/courses?language=arabic&year=first-year')->assertSee('name="first-year" value="arabic" checked', false)
            ->assertSee('/courses?language=arabic&amp;year=first-year&amp;term=second', false);
        $this->get('/courses/economics')->assertSee('First Year · Second Term · Taught in Arabic')->assertSee('/courses?language=arabic&amp;year=first-year', false);
        foreach (['/programs', '/'] as $page) {
            $this->get($page)->assertSeeInOrder(['First Year', 'English Courses (5)', 'Arabic Courses (1)', 'Criminology', 'taught-in-arabic', 'الاقتصاد', '/courses?language=arabic&amp;year=first-year', 'Second Year', 'Arabic Courses (0)'], false);
        }
        $this->get('/courses?year=first-year&term=first')->assertSeeInOrder(['English Courses (3)', 'Arabic Courses (0)']);
        $this->get('/courses?language=nonsense')->assertOk()->assertSee('Criminology');
        $this->get('/courses?language[]=arabic')->assertOk();
        $this->get('/courses?lang=ar')->assertSee('كورسات بالعربية');
    }

    public function test_the_arabic_courses_the_owner_named_are_in_their_years(): void
    {
        $courses = [
            // year => first term, second term
            'first-year' => [
                ['مدخل العلوم القانونية', 'تاريخ النظم القانونية (تاريخ القانون)'],
                ['قانون دستوري', 'أحوال شخصية لغير المسلمين', 'الشريعة الإسلامية (الفرقة الأولى)', 'التفكير النقدي'],
            ],
            'second-year' => [
                ['قانون الإثبات', 'القانون المدني (مصادر الالتزام)', 'الشريعة الإسلامية (الفرقة الثانية)', 'القانون الإداري (الفصل الأول)', 'قانون العقوبات'],
                ['القانون المدني (الفرقة الثانية)', 'القانون الإداري (الفصل الثاني)', 'القانون الجنائي (الفرقة الثانية)'],
            ],
            'third-year' => [
                ['قانون العمل', 'القانون التجاري (الشركات التجارية)', 'القضاء الإداري (الفصل الأول)', 'قانون المرافعات (1)', 'الجنسية ومركز الأجانب', 'القانون المدني (الفرقة الثالثة)', 'التشريعات الجنائية الخاصة'],
                ['القضاء الإداري (الفصل الثاني)', 'قانون المرافعات', 'القانون الجنائي (الفرقة الثالثة)'],
            ],
            'fourth-year' => [
                ['التشريع الضريبي', 'القانون المدني (الفرقة الرابعة)', 'التشريعات الاجتماعية', 'أصول الفقه'],
                ['الإجراءات الجنائية', 'التنفيذ الجبري'],
            ],
        ];
        foreach ($courses as $year => $titles) {
            $arabic = Course::where('language', CourseLanguage::Arabic)->whereRelation('academicYear', 'slug', $year)->orderBy('position');
            $this->assertSame($titles, [
                $arabic->clone()->where('term', Term::First)->pluck('title_ar')->all(),
                $arabic->clone()->where('term', Term::Second)->pluck('title_ar')->all(),
            ]);
            $this->get("/courses?year=$year&lang=ar")->assertSeeInOrder(['class="taught-in-arabic"', ...$titles[0], ...$titles[1]], false);
        }
        // No two courses in Arabic share a name.
        $names = Course::where('language', CourseLanguage::Arabic)->pluck('title_ar');
        $this->assertSame([30, 30], [$names->count(), $names->unique()->count()]);
        foreach (array_keys($courses) as $year) {
            $this->get("/courses?year=$year&lang=en")->assertDontSee('Subject:');
        }
    }

    public function test_courses_taught_in_arabic_keep_their_arabic_name_on_the_english_pages(): void
    {
        foreach (['/courses', '/programs', '/', '/instructors', '/contact'] as $page) {
            $this->get($page)->assertSee('lang="en"', false)->assertSee('القانون الجنائي (الفرقة الثانية)')->assertDontSee('Criminal Law')->assertDontSee('Critical Thinking');
        }
        $this->get('/courses/criminal-law-third-year-arabic')->assertSee('<h1>القانون الجنائي (الفرقة الثالثة)</h1>', false)
            ->assertSee('<dd>القانون الجنائي</dd>', false)->assertDontSee('Criminal Law');
        // The English course of the same subject keeps its English name, and its Arabic one on the Arabic pages.
        $this->get('/courses/administrative-judiciary')->assertSee('<h1>Administrative Judiciary</h1>', false);
        $this->get('/courses/administrative-judiciary?lang=ar')->assertSee('<h1>القضاء الإداري</h1>', false);

        // A course the owner adds or moves later follows its language.
        $this->course('economics')->update(['language' => CourseLanguage::Arabic]);
        $this->get('/courses/economics?lang=en')->assertSee('<h1>الاقتصاد</h1>', false)->assertSee('<dd>الاقتصاد</dd>', false);
    }

    public function test_repeated_arabic_courses_are_told_apart_but_a_name_the_owner_typed_is_kept(): void
    {
        $migration = require database_path('migrations/2027_01_02_000001_tell_repeated_arabic_courses_apart.php');
        $migration->down();
        $this->assertSame('القانون المدني', $this->course('civil-law-arabic')->title_ar);
        $this->course('islamic-sharia-arabic')->update(['title_ar' => 'Typed by the owner']);
        $migration->up();
        $this->assertSame('Typed by the owner', $this->course('islamic-sharia-arabic')->title_ar);
        $this->assertSame('القانون المدني (الفرقة الثانية)', $this->course('civil-law-arabic')->title_ar);
        $this->assertSame('القانون الإداري (الفصل الثاني)', $this->course('administrative-law-arabic')->subject->name_ar);
    }

    public function test_arabic_and_english_questions_of_one_subject_stay_apart(): void
    {
        $this->assertNotSame($this->course('administrative-judiciary')->subject_id, $this->course('administrative-judiciary-arabic')->subject_id);
        // Two courses of one year would share their questions, so each has its own subject.
        foreach (['administrative-law' => 'administrative-law-first-term', 'administrative-judiciary' => 'administrative-judiciary-first-term', 'civil-law' => 'civil-law-sources-of-obligation'] as $second => $first) {
            $this->assertNotSame($this->course("$second-arabic")->subject_id, $this->course("$first-arabic")->subject_id);
        }
        $this->assertSame($this->course('criminal-law-second-year-arabic')->subject_id, $this->course('criminal-law-third-year-arabic')->subject_id);
    }

    public function test_unknown_price_is_never_shown_as_zero(): void
    {
        $this->get('/courses/ai-law')->assertSee('On request')->assertDontSee('EGP');
        Course::firstWhere('slug', 'ai-law')->update(['price_egp' => 1500]);
        $this->get('/courses/ai-law')->assertSee('1,500 EGP');
    }

    public function test_draft_archived_and_hidden_year_courses_are_not_public(): void
    {
        $course = Course::firstWhere('slug', 'ai-law');
        foreach ([CourseStatus::Draft, CourseStatus::Archived] as $status) {
            $course->update(['status' => $status]);
            $this->get('/courses')->assertDontSee('AI &amp; Law', false);
            $this->get('/courses/ai-law')->assertNotFound();
        }
        $course->update(['status' => CourseStatus::Published]);
        AcademicYear::firstWhere('slug', 'second-year')->update(['is_active' => false]);
        $this->get('/courses/ai-law')->assertNotFound();
        $this->get('/courses')->assertDontSee('Second Year');
    }

    public function test_the_courses_page_begins_with_the_total_of_published_courses(): void
    {
        $total = Course::count();
        $see = fn (string $address, int $number, string $words = 'Total courses') => $this->get($address)
            ->assertSeeInOrder([$words.': <strong>'.$number.'</strong>', 'class="filters"'], false);

        $see('/courses', $total);
        $see('/courses?year=first-year&term=first&language=arabic', $total);
        $see('/courses?lang=ar', $total, 'إجمالي الكورسات');
        $this->get('/programs?lang=en')->assertDontSee('Total courses');

        $this->course('ai-law')->update(['status' => CourseStatus::Draft]);
        $see('/courses', $total - 1);
        $year = AcademicYear::firstWhere('slug', 'first-year');
        $year->update(['is_active' => false]);
        $see('/courses', $total - 1 - $year->courses()->count());
    }

    public function test_only_published_instructors_are_shown(): void
    {
        $instructor = Instructor::create(['name_en' => 'Test Instructor', 'name_ar' => 'محاضر تجريبي']);
        $this->get('/instructors')->assertDontSee('Test Instructor');
        $instructor->update(['is_published' => true]);
        $this->get('/instructors')->assertSee('Test Instructor');
        $this->get('/instructors?lang=ar')->assertSee('محاضر تجريبي');
    }

    public function test_instructor_profiles_do_not_list_courses(): void
    {
        $instructor = Instructor::create(['name_en' => 'Test Instructor', 'name_ar' => 'محاضر تجريبي', 'is_published' => true]);
        $instructor->courses()->attach($course = Course::firstWhere('slug', 'ai-law'));
        $this->get('/instructors')->assertSee('Test Instructor')->assertDontSee(route('course', $course));
        $this->get('/instructors?lang=ar')->assertSee('محاضر تجريبي')->assertDontSee(route('course', $course));
    }

    public function test_seeding_again_keeps_the_owners_changes(): void
    {
        Course::firstWhere('slug', 'ai-law')->update(['title_en' => 'Changed by the owner']);
        $this->seed();
        $this->assertSame('Changed by the owner', Course::firstWhere('slug', 'ai-law')->title_en);
        $this->assertSame(53, Course::count());
    }

    public function test_new_second_term_courses_get_the_instructor_the_owner_named(): void
    {
        $instructor = Instructor::create(['name_en' => 'Dr. Farag', 'name_ar' => 'د. فراج', 'is_published' => true]);
        Course::where('term', Term::Second)->delete();
        $this->seed();
        $this->assertSame(15, $instructor->courses()->where('term', Term::Second)->count());
        $this->assertSame(15, $instructor->courses()->count());
        $this->get('/courses?term=second')->assertSee('Dr. Farag');
        // Nobody has said who teaches the courses in Arabic, so the website does not either.
        $this->assertSame(0, Course::where('language', CourseLanguage::Arabic)->has('instructors')->count());

        // An instructor the owner takes off a course is not put back.
        Course::firstWhere('slug', 'economics')->instructors()->detach();
        $this->seed();
        $this->assertSame(14, $instructor->courses()->count());
    }

    public function test_the_two_legal_training_courses_are_told_apart(): void
    {
        $migration = require database_path('migrations/2026_12_31_000001_tell_legal_training_courses_apart.php');
        $migration->down();
        $this->assertSame(2, Course::where(['title_en' => 'Legal Training', 'title_ar' => 'التدريب القانوني'])->count());
        Course::firstWhere('slug', 'legal-training')->update(['title_ar' => 'Typed by the owner']);
        $migration->up();
        $this->assertSame('Typed by the owner', Course::firstWhere('slug', 'legal-training')->title_ar);
        $this->get('/courses?year=second-year')->assertSee('Legal Training (2nd)')->assertDontSee('Subject:');
        $this->get('/courses?year=fourth-year')->assertSee('Legal Training (4th)');
        $this->get('/courses?year=second-year&lang=ar')->assertSee('التدريب القانوني (الفرقة الثانية)');
        $this->assertSame('Legal Training', Course::firstWhere('slug', 'legal-training')->subject->name_en);
    }

    public function test_visitors_see_the_contact_details(): void
    {
        $this->get('/contact')->assertSee('info@centerjust.com')->assertSee('+20 115 319 2007')
            ->assertSee('https://wa.me/201153192007')->assertSee('tel:+201153192007');
        $this->get('/?lang=ar')->assertSee('واتساب');
    }

    public function test_the_old_contact_number_is_replaced_but_a_number_the_owner_typed_is_kept(): void
    {
        $migration = require database_path('migrations/2026_12_29_000001_change_the_contact_number.php');
        foreach (['+20 109 712 3654' => '+20 115 319 2007', '+20 100 000 0000' => '+20 100 000 0000'] as $before => $after) {
            Setting::where('key', 'whatsapp')->update(['value' => $before]);
            $migration->up();
            $this->assertSame($after, Setting::where('key', 'whatsapp')->value('value'));
        }
    }

    public function test_political_studies_is_renamed_but_a_name_the_owner_typed_is_kept(): void
    {
        $migration = require database_path('migrations/2026_12_30_000001_rename_political_studies.php');
        $course = Course::firstWhere('slug', 'political-studies');
        $course->update(['title_en' => 'Political Studies', 'title_ar' => 'الدراسات السياسية']);
        $course->subject->update(['name_en' => 'Politics', 'name_ar' => 'الدراسات السياسية']);
        $migration->up();

        $course = $course->fresh('subject');
        $this->assertSame(['Political Systems', 'النظم السياسية'], [$course->title_en, $course->title_ar]);
        $this->assertSame(['Politics', 'النظم السياسية'], [$course->subject->name_en, $course->subject->name_ar]);
    }

    public function test_the_description_of_a_course_is_only_on_its_own_page(): void
    {
        foreach (['/', '/courses'] as $page) {
            $this->get($page)->assertSee('Anglo-American Law')->assertDontSee('Legal systems and principles.');
        }
        $this->get('/courses/anglo-american-law')->assertSee('About this course')->assertSee('Legal systems and principles.');
        // A course without a description has no empty heading.
        $this->get('/courses/economics')->assertOk()->assertSee('First Year · Second Term')->assertDontSee('About this course');
        $this->get('/courses/legal-training-second-year')->assertSee('Second Year · Second Term');
        $this->get('/courses/legal-training')->assertSee('Fourth Year · First Term');
        $this->get('/courses/economics?lang=ar')->assertSee('الاقتصاد');
    }

    public function test_pages_carry_security_headers(): void
    {
        config(['app.debug' => false]);
        $response = $this->get('/')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("default-src 'self'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_dark_mode_has_a_button_everywhere_and_is_chosen_before_anything_is_drawn(): void
    {
        foreach (['/', '/login'] as $page) {
            $this->get($page)->assertSeeInOrder(['js/theme.js', 'css/site.css', 'class="theme', 'Dark mode'], false);
        }
        $this->actingAs($this->enrolled())->get('/learn')->assertSeeInOrder(['js/theme.js', 'css/site.css', 'class="theme'], false);
        $this->actingAs($this->staff(Role::SuperAdministrator))->get('/admin')->assertSee('class="theme', false)->assertSee('js/theme.js', false);
        $this->actingAs($this->instructor($this->course()))->get('/teach')->assertSee('class="theme', false)->assertSee('js/theme.js', false);
    }
}
