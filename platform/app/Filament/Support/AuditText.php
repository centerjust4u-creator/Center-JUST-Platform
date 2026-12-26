<?php

namespace App\Filament\Support;

use App\Enums\AnnouncementKind;
use App\Enums\AnswerReview;
use App\Enums\Audience;
use App\Enums\CourseLanguage;
use App\Enums\CourseStatus;
use App\Enums\Difficulty;
use App\Enums\PaymentStatus;
use App\Enums\Permission;
use App\Enums\QuestionSelection;
use App\Enums\QuestionType;
use App\Enums\Role;
use App\Enums\SocialNetwork;
use App\Enums\Term;
use App\Enums\VideoStatus;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Models\ExamRule;
use App\Models\Payment;
use App\Models\Question;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\User;
use App\Models\VideoAsset;
use App\Reports\ReportType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role as RoleModel;

/** Turns the entries of the activity record into sentences for the owner. */
class AuditText
{
    /** @return array<string, string> */
    public static function actions(): array
    {
        return [
            'created' => __('Added'),
            'updated' => __('Changed'),
            'deleted' => __('Deleted'),
            'signed-in' => __('Signed in'),
            'email-verified' => __('Confirmed the email address'),
            'password-reset' => __('Chose a new password'),
            'role-added' => __('Role given'),
            'role-removed' => __('Role taken away'),
            'permissions-changed' => __('Permissions changed'),
            'instructor-assigned' => __('Instructor added to a course'),
            'attempt-cancelled' => __('Exam attempt cancelled'),
            'report-exported' => __('Report downloaded'),
            'backup-downloaded' => __('Copy of the database downloaded'),
            'instructor-unassigned' => __('Instructor removed from a course'),
        ];
    }

    /** @return array<string, string> */
    public static function types(): array
    {
        return [
            'User' => __('Account'),
            'Student' => __('Student'),
            'Instructor' => __('Instructor'),
            'AcademicYear' => __('Academic year'),
            'Subject' => __('Subject'),
            'Chapter' => __('Chapter'),
            'Topic' => __('Topic'),
            'Course' => __('Course'),
            'CourseSection' => __('Section'),
            'Lecture' => __('Lecture'),
            'Material' => __('Study material'),
            'Game' => __('Game'),
            'VideoAsset' => __('Video'),
            'Enrollment' => __('Course access'),
            'Subscription' => __('Period of access'),
            'Payment' => __('Payment'),
            'Question' => __('Question'),
            'Exam' => __('Exam'),
            'ExamRule' => __('Questions to draw'),
            'ExamAttempt' => __('Exam paper'),
            'Inquiry' => __('Request or message'),
            'Announcement' => __('Announcement'),
            'Setting' => __('Contact and payment details'),
            'Role' => __('Role'),
        ];
    }

    /** @return array<string, string> */
    private static function fields(): array
    {
        return [
            'name' => __('Full name'), 'email' => __('Email address'), 'phone' => __('Phone number'),
            'two_factor_secret' => __('Two-step sign-in'), 'two_factor_recovery_codes' => __('Recovery codes'), 'two_factor_confirmed_at' => __('Two-step sign-in confirmed on'),
            'password' => __('Password'), 'locale' => __('Language'),
            'email_verified_at' => __('Email confirmed on'), 'deactivated_at' => __('Deactivated on'),
            'name_en' => __('English name'), 'name_ar' => __('Arabic name'),
            'title_en' => __('English title'), 'title_ar' => __('Arabic title'),
            'summary_en' => __('Short English description'), 'summary_ar' => __('Short Arabic description'),
            'description_en' => __('English description'), 'description_ar' => __('Arabic description'),
            'bio_en' => __('About the instructor, in English'), 'bio_ar' => __('About the instructor, in Arabic'),
            'position' => __('Place in the list'), 'is_active' => __('In use'), 'is_published' => __('On the website'),
            'academic_year_id' => __('Academic year'), 'subject_id' => __('Subject'), 'user_id' => __('Sign-in account'),
            'term' => __('Term'), 'language' => __('Language'), 'price_egp' => __('Price'), 'access_days' => __('Days of access after joining'),
            'starts_on' => __('Start date'), 'ends_on' => __('End date'), 'status' => __('Publication'),
            'is_enrollment_open' => __('Registration is open'), 'is_featured' => __('Show on the home page'),
            'handled_at' => __('Answered on'), 'handled_by' => __('Answered by'), 'staff_note' => __('Our private note'),
            'course_id' => __('Course'), 'course_section_id' => __('Section'), 'lecture_id' => __('Lecture'), 'video_asset_id' => __('Video'),
            'available_from' => __('Opens on'), 'can_download' => __('Students may download it'), 'path' => __('File'), 'file_name' => __('File name'),
            'size_bytes' => __('Size'), 'photo_path' => __('Photo'), 'stopped_at' => __('Stopped on'), 'stopped_by' => __('Stopped by'),
            'text_en' => __('Question in English'), 'text_ar' => __('Question in Arabic'), 'options' => __('Choices'),
            'explanation_en' => __('Explanation in English'), 'explanation_ar' => __('Explanation in Arabic'),
            'type' => __('Type'), 'difficulty' => __('Difficulty'), 'marks' => __('Marks'), 'chapter_id' => __('Chapter'), 'topic_id' => __('Topic'), 'count' => __('How many questions'),
            'instructions_en' => __('Instructions in English'), 'instructions_ar' => __('Instructions in Arabic'),
            'duration_minutes' => __('Duration in minutes'), 'attempts_allowed' => __('Attempts for each student'), 'pass_percent' => __('Passing score'),
            'opens_at' => __('Opens on'), 'closes_at' => __('Closes on'), 'selection' => __('How are the questions chosen?'),
            'draw_for_each' => __('Draw new questions for each attempt'), 'shuffle_questions' => __('Mix the order of the questions'), 'shuffle_options' => __('Mix the order of the choices'),
            'release_automatically' => __('Results appear by themselves'), 'review' => __('When do they see the correct answers?'), 'results_published_at' => __('Results published on'), 'is_quiz' => __('Quiz'),
            'received_egp' => __('Money received'), 'approved_reference' => __('Approved transaction number'), 'subscription_id' => __('Period of access'),
            'body_en' => __('Text in English'), 'body_ar' => __('Text in Arabic'), 'kind' => __('Kind'), 'audience' => __('Who receives it?'), 'send_email' => __('Also send it by email'),
            'publish_at' => __('Goes out on'), 'sent_at' => __('Sent on'), 'withdrawn_at' => __('Taken back on'), 'reminded_at' => __('Reminded on'), 'report' => __('Report'), 'format' => __('File'),
            'value' => __('Value'), 'roles' => __('Roles'), 'instructor' => __('Instructor'),
            'permissions-added' => __('Permissions given'), 'permissions-removed' => __('Permissions taken away'),
        ];
    }

    public static function action(AuditLog $entry): string
    {
        return self::actions()[$entry->action] ?? $entry->action;
    }

    /** What the entry is about, such as "Course: AI & Law". */
    public static function subject(AuditLog $entry): ?string
    {
        if (! $entry->subject_type) {
            return null;
        }
        $type = self::types()[$entry->subject_type] ?? $entry->subject_type;
        $name = self::nameOf($entry->subject_type, $entry->subject_id);

        return $name ? "$type: $name" : $type;
    }

    /** @return list<array{field: string, from: ?string, to: string}> */
    public static function changes(AuditLog $entry): array
    {
        return collect($entry->changes)->map(fn ($change, string $field) => is_array($change) && array_key_exists('to', $change)
            ? ['field' => self::field($field), 'from' => self::value($field, $change['from'] ?? null), 'to' => self::value($field, $change['to'])]
            : ['field' => self::field($field), 'from' => null, 'to' => self::value($field, $change)]
        )->values()->all();
    }

    private static function field(string $field): string
    {
        return self::fields()[$field] ?? Str::headline($field);
    }

    private static function value(string $field, mixed $value): string
    {
        if ($value === null || $value === '' || $value === []) {
            return __('Empty');
        }

        return match (true) {
            $value === 'changed' => __('Changed (never shown here)'),
            $field === 'roles' => collect($value)->map(fn ($name) => Role::tryFrom($name)?->label() ?? $name)->join(__(', ')),
            str_starts_with($field, 'permissions-') => collect($value)->map(fn ($name) => Permission::tryFrom($name)?->label() ?? $name)->join(__(', ')),
            str_starts_with($field, 'is_') || in_array($field, ['draw_for_each', 'shuffle_questions', 'shuffle_options', 'release_automatically', 'send_email'], true) => $value ? __('Yes') : __('No'),
            in_array($field, ['path', 'photo_path'], true) => __('A file'),
            $field === 'size_bytes' => Number::fileSize((int) $value, 1),
            $value === VideoStatus::Ready->value || $value === VideoStatus::Uploading->value => VideoStatus::from($value)->getLabel(),
            $field === 'status' => (CourseStatus::tryFrom((string) $value) ?? PaymentStatus::tryFrom((string) $value))?->getLabel() ?? (string) $value,
            $field === 'language' => CourseLanguage::tryFrom((string) $value)?->getLabel() ?? (string) $value,
            $field === 'term' => Term::tryFrom((string) $value)?->getLabel() ?? (string) $value,
            $field === 'type' => QuestionType::tryFrom((string) $value)?->getLabel() ?? (string) $value,
            $field === 'difficulty' => Difficulty::tryFrom((string) $value)?->getLabel() ?? (string) $value,
            $field === 'selection' => QuestionSelection::tryFrom((string) $value)?->getLabel() ?? (string) $value,
            $field === 'review' => AnswerReview::tryFrom((string) $value)?->getLabel() ?? (string) $value,
            $field === 'kind' => AnnouncementKind::tryFrom((string) $value)?->getLabel() ?? (string) $value,
            $field === 'audience' => Audience::tryFrom((string) $value)?->getLabel() ?? (string) $value,
            $field === 'report' => ReportType::tryFrom((string) $value)?->getLabel() ?? (string) $value,
            $field === 'chapter_id' => self::nameOf('Chapter', $value) ?? $value,
            $field === 'topic_id' => self::nameOf('Topic', $value) ?? $value,
            $field === 'locale' => $value === 'ar' ? 'العربية' : 'English',
            $field === 'academic_year_id' => self::nameOf('AcademicYear', $value) ?? $value,
            $field === 'course_id' => self::nameOf('Course', $value) ?? $value,
            $field === 'course_section_id' => self::nameOf('CourseSection', $value) ?? $value,
            $field === 'lecture_id' => self::nameOf('Lecture', $value) ?? $value,
            $field === 'video_asset_id' => self::nameOf('VideoAsset', $value) ?? $value,
            $field === 'subscription_id' => self::nameOf('Subscription', $value) ?? $value,
            $field === 'subject_id' => self::nameOf('Subject', $value) ?? $value,
            in_array($field, ['user_id', 'handled_by', 'stopped_by'], true) => self::nameOf('User', $value) ?? $value,
            str_ends_with($field, '_at'), $field === 'available_from' => CarbonImmutable::parse($value, 'UTC')->timezone(config('app.display_timezone'))->translatedFormat('j F Y, g:i a'),
            str_ends_with($field, '_on') => CarbonImmutable::parse($value)->translatedFormat('j F Y'),
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE),
            default => (string) $value,
        };
    }

    private static function nameOf(string $type, ?string $id): ?string
    {
        return once(function () use ($type, $id) {
            $class = $type === 'Role' ? RoleModel::class : 'App\\Models\\'.$type;
            $record = is_subclass_of($class, Model::class) && $id ? $class::find($id) : null;

            return match (true) {
                $record === null => null,
                $record instanceof RoleModel => Role::tryFrom($record->name)?->label(),
                $record instanceof User => $record->name,
                $record instanceof Student => User::find($record->user_id)?->name,
                in_array($type, ['Course', 'CourseSection', 'Lecture', 'Material', 'Game', 'Exam', 'Announcement'], true) => $record->text('title'),
                $record instanceof Question => Str::limit((string) $record->wording(), 80),
                $record instanceof ExamRule => self::nameOf('Exam', $record->exam_id),
                $record instanceof ExamAttempt => self::nameOf('Student', $record->student_id).' - '.self::nameOf('Exam', $record->exam_id),
                $record instanceof VideoAsset => $record->title,
                $record instanceof Enrollment => User::find(Student::find($record->student_id)?->user_id)?->name.' - '.Course::find($record->course_id)?->text('title'),
                $record instanceof Payment => self::nameOf('Student', $record->student_id).' - '.self::nameOf('Course', $record->course_id),
                $record instanceof Subscription => self::nameOf('Enrollment', $record->enrollment_id),
                $type === 'Inquiry' => $record->name,
                $type === 'Setting' => match ($record->key) {
                    'contact_email' => __('Email address'),
                    'whatsapp' => __('WhatsApp'),
                    'slogan_en', 'slogan_ar' => __('Slogan under the logo'),
                    'video_rule_en', 'video_rule_ar' => __('Rule for videos'),
                    'instapay_name' => __('Account name'),
                    'instapay_address' => __('InstaPay address'),
                    'instapay_phone' => __('Mobile number for InstaPay'),
                    'instapay_link' => __('InstaPay payment link'),
                    'payment_note_en', 'payment_note_ar' => __('Payment instructions'),
                    default => SocialNetwork::tryFrom($record->key)?->label() ?? $record->key,
                },
                default => $record->text('name'),
            };
        });
    }
}
