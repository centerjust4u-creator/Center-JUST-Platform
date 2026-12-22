<?php

namespace App\Filament\Support;

use App\Enums\CourseStatus;
use App\Enums\Permission;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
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
            'Inquiry' => __('Request or message'),
            'Setting' => __('Contact details'),
            'Role' => __('Role'),
        ];
    }

    /** @return array<string, string> */
    private static function fields(): array
    {
        return [
            'name' => __('Full name'), 'email' => __('Email address'), 'phone' => __('Phone number'),
            'password' => __('Password'), 'locale' => __('Language'),
            'email_verified_at' => __('Email confirmed on'), 'deactivated_at' => __('Deactivated on'),
            'name_en' => __('English name'), 'name_ar' => __('Arabic name'),
            'title_en' => __('English title'), 'title_ar' => __('Arabic title'),
            'summary_en' => __('Short English description'), 'summary_ar' => __('Short Arabic description'),
            'description_en' => __('English description'), 'description_ar' => __('Arabic description'),
            'bio_en' => __('About the instructor, in English'), 'bio_ar' => __('About the instructor, in Arabic'),
            'position' => __('Place in the list'), 'is_active' => __('In use'), 'is_published' => __('On the website'),
            'academic_year_id' => __('Academic year'), 'subject_id' => __('Subject'), 'user_id' => __('Sign-in account'),
            'price_egp' => __('Price'), 'access_days' => __('Days of access after joining'),
            'starts_on' => __('Start date'), 'ends_on' => __('End date'), 'status' => __('Publication'),
            'is_enrollment_open' => __('Registration is open'), 'is_featured' => __('Show on the home page'),
            'handled_at' => __('Answered on'), 'handled_by' => __('Answered by'), 'staff_note' => __('Our private note'),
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
            str_starts_with($field, 'is_') => $value ? __('Yes') : __('No'),
            $field === 'status' => CourseStatus::tryFrom((string) $value)?->getLabel() ?? (string) $value,
            $field === 'locale' => $value === 'ar' ? 'العربية' : 'English',
            $field === 'academic_year_id' => self::nameOf('AcademicYear', $value) ?? $value,
            $field === 'subject_id' => self::nameOf('Subject', $value) ?? $value,
            in_array($field, ['user_id', 'handled_by'], true) => self::nameOf('User', $value) ?? $value,
            str_ends_with($field, '_at') => CarbonImmutable::parse($value, 'UTC')->timezone(config('app.display_timezone'))->translatedFormat('j F Y, g:i a'),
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
                $type === 'Course' => $record->text('title'),
                $type === 'Inquiry' => $record->name,
                $type === 'Setting' => match ($record->key) {
                    'contact_email' => __('Email address'),
                    'whatsapp' => __('WhatsApp'),
                    default => $record->key,
                },
                default => $record->text('name'),
            };
        });
    }
}
