<?php

namespace App\Filament\Support;

use App\Enums\AccessState;
use App\Enums\InquiryTopic;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Inquiry;
use App\Models\Student;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/** Giving, extending and stopping a student's access to a course. */
class AccessActions
{
    /** @param Closure(): ?Student $student the student whose page this is, or empty to choose one */
    public static function give(?Closure $student = null): Action
    {
        return self::giving()
            ->schema([
                Select::make('student_id')->label(__('Student'))->required()->searchable()->visible($student === null)
                    ->getSearchResultsUsing(fn (string $search) => Student::with('user')->whereHas('user', fn (Builder $query) => $query
                        ->whereNull('deactivated_at')
                        ->whereAny(['name', 'email', 'phone'], $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like', "%$search%"))
                        ->limit(20)->get()->mapWithKeys(fn (Student $found) => [$found->id => self::name($found)]))
                    ->getOptionLabelUsing(fn ($value) => ($found = Student::with('user')->find($value)) ? self::name($found) : null)
                    ->placeholder(__('Type a name, an email address or a phone number')),
                Select::make('course_id')->label(__('Course'))->required()->searchable()->live()
                    ->options(fn () => Course::where('status', '!=', 'draft')->orderBy('position')->get()->mapWithKeys(fn (Course $course) => [$course->id => $course->text('title')]))
                    ->helperText(__('A draft course is not listed. Publish it first.'))
                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('ends_on', self::usualLastDay(Course::find($state)))),
                self::days(),
            ])
            ->fillForm(['starts_on' => Subscription::today()->toDateString()])
            ->action(fn (Action $action, array $data) => self::open($action, $student ? $student() : Student::findOrFail($data['student_id']), Course::findOrFail($data['course_id']), $data));
    }

    /** On a student's request for a place: opens the wanted course and marks the request as answered. */
    public static function giveRequested(): Action
    {
        return self::giving()
            ->visible(fn (Inquiry $record) => $record->topic === InquiryTopic::PlaceRequest && $record->user?->student && $record->handled_at === null)
            ->modalDescription(fn (Inquiry $record) => __(':student will be able to open ":course". Do this only after you have agreed on the payment.', [
                'student' => $record->name, 'course' => $record->course->text('title'),
            ]))
            ->schema([self::days()])
            ->fillForm(fn (Inquiry $record) => ['starts_on' => Subscription::today()->toDateString(), 'ends_on' => self::usualLastDay($record->course)])
            ->action(function (Action $action, Inquiry $record, array $data) {
                self::open($action, $record->user->student, $record->course, $data);
                $record->markAnswered(auth()->user());
            });
    }

    public static function extend(): Action
    {
        return Action::make('extend')->label(__('Extend'))->icon(Heroicon::OutlinedCalendarDays)
            ->authorize('update')
            ->visible(fn (Enrollment $record) => ! ($record->isOpen() && $record->lastDay() === null))
            ->modalWidth('lg')
            ->modalDescription(fn (Enrollment $record) => ($day = $record->lastDay())
                ? __('The last day now is :date.', ['date' => $day->translatedFormat('j F Y')])
                : null)
            ->schema([
                DatePicker::make('ends_on')->label(__('New last day'))->required()
                    ->minDate(fn (Enrollment $record) => max(Subscription::today(), $record->lastDay()?->addDay() ?? Subscription::today())),
            ])
            ->action(fn (Action $action, Enrollment $record, array $data) => self::orExplain($action,
                fn () => $record->extend(CarbonImmutable::parse($data['ends_on']), auth()->user())))
            ->successNotificationTitle(__('The student has more time'));
    }

    public static function stop(): Action
    {
        return Action::make('stop')->label(__('Stop access'))->icon(Heroicon::OutlinedNoSymbol)->color('danger')
            ->authorize('update')
            ->visible(fn (Enrollment $record) => in_array($record->state(), [AccessState::Active, AccessState::Upcoming], true))
            ->requiresConfirmation()
            ->modalDescription(__('The student cannot open this course any more. Their progress is kept, and you can open the course again with "Extend".'))
            ->action(fn (Enrollment $record) => $record->stop(auth()->user()))
            ->successNotificationTitle(__('Access stopped'));
    }

    private static function giving(): Action
    {
        return Action::make('giveAccess')->label(__('Open a course'))->icon(Heroicon::OutlinedLockOpen)
            ->authorize(fn () => auth()->user()->can('create', Enrollment::class))
            ->modalHeading(__('Open a course for a student'))->modalSubmitActionLabel(__('Open the course'))->modalWidth('xl')
            ->successNotificationTitle(__('The course is open, and an email is on its way to the student'));
    }

    private static function days(): Component
    {
        return Grid::make(2)->schema([
            DatePicker::make('starts_on')->label(__('First day'))->required(),
            DatePicker::make('ends_on')->label(__('Last day'))->afterOrEqual('starts_on')
                ->validationMessages(['after_or_equal' => __('The last day must not be before the first day.')])
                ->helperText(__('Empty means it stays open.')),
        ]);
    }

    /** @param array{starts_on: string, ends_on: ?string} $data */
    private static function open(Action $action, Student $student, Course $course, array $data): void
    {
        self::orExplain($action, fn () => Enrollment::give($student, $course, CarbonImmutable::parse($data['starts_on']),
            filled($data['ends_on'] ?? null) ? CarbonImmutable::parse($data['ends_on']) : null, auth()->user()));
    }

    /** Keeps the window open and says why something was refused. */
    private static function orExplain(Action $action, Closure $change): void
    {
        try {
            $change();
        } catch (ValidationException $refused) {
            Notification::make()->danger()->title($refused->getMessage())->persistent()->send();
            $action->halt();
        }
    }

    private static function usualLastDay(?Course $course): ?string
    {
        return $course?->access_days
            ? Subscription::today()->addDays($course->access_days - 1)->toDateString()
            : ($course?->ends_on?->toDateString() >= Subscription::today()->toDateString() ? $course?->ends_on?->toDateString() : null);
    }

    private static function name(Student $student): string
    {
        return $student->user->name.' ('.$student->user->email.')';
    }
}
