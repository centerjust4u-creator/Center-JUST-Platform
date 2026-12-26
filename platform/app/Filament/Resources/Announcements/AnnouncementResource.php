<?php

namespace App\Filament\Resources\Announcements;

use App\Enums\AnnouncementKind;
use App\Enums\Audience;
use App\Enums\Permission;
use App\Filament\Support\AdminMenu;
use App\Filament\Support\Fields;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Course;
use App\Models\Notice;
use App\Models\Subject;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** News for students. In the instructors' pages it reaches only the students of their own courses. */
class AnnouncementResource extends Resource
{
    protected static ?string $model = Announcement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminMenu::group(AdminMenu::Students);
    }

    public static function getModelLabel(): string
    {
        return __('announcement');
    }

    public static function getPluralModelLabel(): string
    {
        return self::getNavigationLabel();
    }

    public static function getNavigationLabel(): string
    {
        return __('Announcements');
    }

    public static function hasRecordTitle(): bool
    {
        return true;
    }

    public static function getRecordTitle($record): ?string
    {
        return $record?->text('title');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->when(AdminMenu::isTeaching(), fn (Builder $query) => $query->where('created_by', auth()->id()));
    }

    public static function form(Schema $schema): Schema
    {
        $sent = fn (?Announcement $record) => $record?->sent_at !== null;

        return $schema->columns(1)->components([
            Section::make(__('What do you want to say?'))->columns(2)
                ->description(__('Write it in English, in Arabic, or in both. Each student sees their own language if it is there. Web addresses can be pressed.'))
                ->components([
                    ...self::title(), ...self::body(),
                    Radio::make('kind')->label(__('Kind'))->options(AnnouncementKind::class)->required()->inline()
                        ->default(fn () => AdminMenu::isTeaching() ? AnnouncementKind::Academic : AnnouncementKind::General),
                ]),
            Section::make(__('Who receives it?'))->columns(2)->components([
                Radio::make('audience')->label(__('Who receives it?'))->hiddenLabel()->required()->live()->disabled($sent)
                    ->options(fn () => collect(self::audiences())->mapWithKeys(fn (Audience $audience) => [$audience->value => $audience->getLabel()]))
                    ->default(self::audiences()[0]),
                self::choice('years', Audience::Years, __('Academic years'), fn (Builder $query) => $query->orderBy('position'))
                    ->getOptionLabelFromRecordUsing(fn (AcademicYear $record) => $record->text('name'))->disabled($sent),
                self::choice('subjects', Audience::Subjects, __('Subjects'), fn (Builder $query) => $query->orderByDesc('language')->orderBy('name_en'))
                    ->getOptionLabelFromRecordUsing(fn (Subject $record) => $record->text('name'))->disabled($sent),
                self::choice('courses', Audience::Courses, __('Courses'), fn (Builder $query) => $query
                    ->when(AdminMenu::isTeaching(), fn (Builder $query) => $query->taughtBy(auth()->user()))->with('academicYear')->orderBy('position'))
                    ->getOptionLabelFromRecordUsing(fn (Course $record) => $record->text('title').' ('.$record->academicYear->text('name').')')
                    ->helperText(__('Students whose access to the course is open.'))->disabled($sent),
                self::choice('people', Audience::People, __('Students'), fn (Builder $query) => $query->whereHas('student')->with('student.academicYear')->orderBy('name'))
                    ->getOptionLabelFromRecordUsing(fn (User $record) => $record->name.' ('.(self::seesStudents() ? $record->email : $record->student->academicYear->text('name')).')')
                    ->searchable(self::seesStudents() ? ['name', 'email'] : ['name'])->disabled($sent),
            ]),
            Section::make(__('By email too?'))->components([
                Toggle::make('send_email')->label(__('Also send it by email'))->disabled($sent)
                    ->helperText(fn () => __('Everyone sees it in the learning portal at once. By email, the mailbox can send about :count announcements a day, so a large group gets them over several days. Turn this on only for important news.', ['count' => config('mail.bulk_per_day')])),
            ]),
        ]);
    }

    /** @return array{TextInput, TextInput} */
    private static function title(): array
    {
        $box = fn (string $name, string $other, string $label, string $direction) => TextInput::make($name)->label($label)->maxLength(255)->trim()
            ->requiredWithout($other)->validationMessages(['required_without' => __('Write the title in at least one language.')])
            ->extraInputAttributes(['dir' => $direction, 'lang' => $direction === 'rtl' ? 'ar' : 'en']);

        return [$box('title_en', 'title_ar', __('English title'), 'ltr'), $box('title_ar', 'title_en', __('Arabic title'), 'rtl')];
    }

    /** The text must exist in every language that has a title. @return array{Textarea, Textarea} */
    private static function body(): array
    {
        return array_map(fn (Textarea $area) => $area->rows(8)
            ->requiredWith(str_replace('body', 'title', $area->getName()))
            ->validationMessages(['required_with' => __('Write the text in the same language as the title.')]),
            Fields::texts('body', __('Text in English'), __('Text in Arabic')));
    }

    private static function choice(string $relation, Audience $audience, string $label, \Closure $query): Select
    {
        return Select::make($relation)->label($label)->multiple()->required()->preload($audience !== Audience::People)
            ->relationship($relation, $audience === Audience::Courses ? 'title_en' : ($audience === Audience::People ? 'name' : 'name_en'), $query)
            ->visible(fn (Get $get) => ($get('audience') instanceof Audience ? $get('audience') : Audience::tryFrom((string) $get('audience'))) === $audience);
    }

    /** @return non-empty-list<Audience> */
    private static function audiences(): array
    {
        return AdminMenu::isTeaching() ? [Audience::Courses] : Audience::cases();
    }

    private static function seesStudents(): bool
    {
        return auth()->user()->canAny([Permission::ViewStudents, Permission::ManageStudents]);
    }

    /** Such as "Students of a course: AI & Law". */
    public static function audienceText(Announcement $record): string
    {
        $names = fn (string $relation, string $field = 'name') => $record->{$relation}->map(fn (Model $target) => $target instanceof User ? $target->name : $target->text($field))->take(3)->join(__(', '))
            .($record->{$relation}->count() > 3 ? ' '.__('and :count more', ['count' => $record->{$relation}->count() - 3]) : '');

        return match ($record->audience) {
            Audience::Everyone, Audience::Instructors => $record->audience->getLabel(),
            Audience::Years => $names('years'),
            Audience::Subjects => $names('subjects'),
            Audience::Courses => $names('courses', 'title'),
            Audience::People => $names('people'),
        };
    }

    /** What has happened to it so far. */
    public static function progress(Announcement $record): string
    {
        $people = $record->notices()->count();
        $count = fn (\Closure $only) => $record->notices()->where($only)->count();
        $wanted = $record->send_email ? $count(fn (Builder $query) => $query->where('wants_email', true)) : 0;

        return collect([
            $people === 1 ? __('Sent to one person') : __('Sent to :count people', ['count' => $people]),
            $record->audience === Audience::Instructors ? null : __('opened by :count', ['count' => $count(fn (Builder $query) => $query->whereNotNull('read_at'))]),
            $wanted ? __(':count emails sent, :waiting waiting', [
                'count' => $count(fn (Builder $query) => $query->whereNotNull('emailed_at')),
                'waiting' => Notice::waitingForEmail()->where('announcement_id', $record->id)->count(),
            ]) : null,
        ])->filter()->join(' · ');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['years', 'subjects', 'courses', 'people', 'author'])
                ->withCount(['notices', 'notices as read_count' => fn (Builder $query) => $query->whereNotNull('read_at')]))
            ->columns([
                TextColumn::make('title')->label(__('Announcement'))->weight('medium')->wrap()->state(fn (Announcement $record) => $record->text('title'))
                    ->searchable(['title_en', 'title_ar'])->description(fn (Announcement $record) => self::audienceText($record)),
                TextColumn::make('author.name')->label(__('Written by'))->visibleFrom('lg')->visible(! AdminMenu::isTeaching()),
                TextColumn::make('sent_at')->label(__('Goes out on'))->state(fn (Announcement $record) => $record->sent_at ?? $record->publish_at)->dateTime()->placeholder('-')->visibleFrom('sm'),
                TextColumn::make('read_count')->label(__('Opened by'))->visibleFrom('md')->placeholder('-')
                    ->state(fn (Announcement $record) => $record->sent_at && $record->audience !== Audience::Instructors ? __(':count of :total', ['count' => $record->read_count, 'total' => $record->notices_count]) : null),
                TextColumn::make('state')->label(__('State'))->badge()->state(fn (Announcement $record) => $record->state()),
            ])
            ->recordActions([
                EditAction::make()->label(__('Open the announcement')),
                DeleteAction::make()->iconButton()->tooltip(__('Delete'))->visible(fn (Announcement $record) => $record->sent_at === null),
            ])
            ->emptyStateIcon(Heroicon::OutlinedMegaphone)
            ->emptyStateHeading(__('No announcements yet'))
            ->emptyStateDescription(__('Write one, choose who receives it, then send it now or at a time you choose.'));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAnnouncements::route('/'),
            'create' => Pages\CreateAnnouncement::route('/create'),
            'edit' => Pages\EditAnnouncement::route('/{record}/edit'),
        ];
    }
}
