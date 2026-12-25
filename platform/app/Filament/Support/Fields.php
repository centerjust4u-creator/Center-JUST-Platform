<?php

namespace App\Filament\Support;

use App\Enums\CourseLanguage;
use App\Models\Course;
use App\Models\User;
use App\Rules\PhoneNumber;
use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Form fields and table columns used on more than one page. */
class Fields
{
    /** @return array{TextInput, TextInput} */
    public static function names(string $field, string $english, string $arabic): array
    {
        return [
            TextInput::make($field.'_en')->label($english)->required()->maxLength(255)->trim()->extraInputAttributes(['dir' => 'ltr', 'lang' => 'en']),
            TextInput::make($field.'_ar')->label($arabic)->required()->maxLength(255)->trim()->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
        ];
    }

    /**
     * The titles of a course and of what is in it. Only a course taught in Arabic needs the Arabic one.
     * In other courses it is not asked for, but one saved earlier can still be changed or emptied.
     *
     * @param  Closure  $language  gives the language the course is taught in
     * @return array{TextInput, TextInput}
     */
    public static function titles(Closure $language, bool $showSaved = true): array
    {
        $isArabic = fn (TextInput $component) => in_array($component->evaluate($language), [CourseLanguage::Arabic, CourseLanguage::Arabic->value], true);
        $isAsked = fn (TextInput $component, ?Model $record) => $isArabic($component) || ($showSaved && filled($record?->title_ar));
        [$english, $arabic] = self::names('title', __('English title'), __('Arabic title'));

        return [
            $english->columnSpan(fn (TextInput $component, ?Model $record) => $isAsked($component, $record) ? 1 : 'full'),
            $arabic->required($isArabic)->visible($isAsked),
        ];
    }

    /** @return array{Textarea, Textarea} */
    public static function texts(string $field, string $english, string $arabic, int $max = 5000): array
    {
        return [
            Textarea::make($field.'_en')->label($english)->rows(4)->maxLength($max)->extraInputAttributes(['dir' => 'ltr', 'lang' => 'en']),
            Textarea::make($field.'_ar')->label($arabic)->rows(4)->maxLength($max)->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
        ];
    }

    /** Texts that may be in one language only. @return array{Textarea, Textarea} */
    public static function wording(string $field, string $english, string $arabic, int $rows = 1): array
    {
        return array_map(fn (Textarea $area) => $area->rows($rows)->autosize(), self::texts($field, $english, $arabic));
    }

    /** The courses this person works on, for a list of choices. @return array<string, string> */
    public static function courseChoices(): array
    {
        return self::courses()->with('academicYear')->orderBy('position')->get()
            ->mapWithKeys(fn (Course $course) => [$course->id => $course->titleAndYear()])->all();
    }

    /** @return Builder<Course> */
    public static function courses(): Builder
    {
        return AdminMenu::isTeaching() ? Course::taughtBy(auth()->user()) : Course::manageableBy(auth()->user());
    }

    /** A name in the reader's language, found by typing it in either language. */
    public static function nameColumn(string $label, string $field = 'name'): TextColumn
    {
        return TextColumn::make($field.'_'.app()->getLocale())->label($label)->weight('medium')->wrap()
            ->state(fn (Model $record) => $record->text($field))
            ->searchable([$field.'_en', $field.'_ar'])->sortable();
    }

    /** @return array{TextInput, TextInput, TextInput} */
    public static function person(): array
    {
        $lower = fn (?string $state) => $state === null ? null : Str::lower(trim($state));
        $digits = fn (?string $state) => $state === null ? null : PhoneNumber::latinDigits(trim($state));

        return [
            TextInput::make('name')->label(__('Full name'))->required()->maxLength(255)->trim(),
            TextInput::make('email')->label(__('Email address'))->required()->maxLength(255)
                ->rules(['email:rfc,filter'])
                ->mutateStateForValidationUsing($lower)->dehydrateStateUsing($lower)
                ->unique(User::class, 'email', ignorable: fn (?Model $record) => $record instanceof User ? $record : $record?->user)
                ->helperText(fn (string $operation) => $operation === 'edit' ? __('If you change it, the person must confirm the new address before signing in.') : null)
                ->extraInputAttributes(['dir' => 'ltr', 'inputmode' => 'email']),
            TextInput::make('phone')->label(__('Phone number'))->required()
                ->rules([new PhoneNumber])
                ->mutateStateForValidationUsing($digits)->dehydrateStateUsing($digits)
                ->extraInputAttributes(['dir' => 'ltr', 'inputmode' => 'tel']),
        ];
    }

    /** The address that opens a WhatsApp chat. Numbers written the Egyptian way, 010..., get the country code. */
    public static function whatsappUrl(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if ($digits === '') {
            return null;
        }
        $digits = str_starts_with($digits, '00') ? substr($digits, 2) : preg_replace('/^0/', '20', $digits);

        return 'https://wa.me/'.$digits;
    }
}
