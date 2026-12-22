<?php

namespace App\Filament\Pages;

use App\Enums\Permission;
use App\Exams\Analysis;
use App\Exams\ResultFilters;
use App\Filament\Resources\ExamResults\ExamResultResource;
use App\Filament\Support\AdminMenu;
use App\Models\Student;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * How students do, by exam, subject, chapter, topic, student and month.
 *
 * @property-read Schema $form
 */
class ExamAnalysis extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 9;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()->can(Permission::ViewResults) && ExamResultResource::canViewAny();
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminMenu::group(AdminMenu::Exams);
    }

    public static function getNavigationLabel(): string
    {
        return __('Results analysis');
    }

    public function getTitle(): string
    {
        return __('Results analysis');
    }

    public function getSubheading(): string
    {
        return __('From papers that are fully marked. The weakest results come first.');
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        $choices = fn (string $filter) => fn () => once(fn () => ExamResultResource::choices())[$filter];

        return $schema->statePath('data')->components([
            Section::make(__('Show only'))->compact()->collapsible()->columns(['sm' => 2, 'lg' => 4])->components([
                Select::make('year')->label(__('Academic year'))->options($choices('year')),
                Select::make('subject')->label(__('Subject'))->options($choices('subject'))->searchable(),
                Select::make('course')->label(__('Course'))->options($choices('course'))->searchable(),
                Select::make('exam')->label(__('Exam'))->options($choices('exam'))->searchable(),
                Select::make('instructor')->label(__('Instructor'))->options($choices('instructor'))->searchable()->visible(! AdminMenu::isTeaching()),
                Select::make('student')->label(__('Student'))->searchable()
                    ->options(fn () => Student::whereIn('id', ExamResultResource::getEloquentQuery()->marked()->select('student_id'))->with('user')->get()->pluck('user.name', 'id')),
                DatePicker::make('from')->label(__('Handed in from')),
                DatePicker::make('until')->label(__('Handed in until')),
            ])->live(),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('form'),
            View::make('admin.exam-analysis')->viewData(['analysis' => new Analysis($this->papers())]),
        ]);
    }

    private function papers(): Builder
    {
        $chosen = array_map(fn ($value) => is_string($value) && $value !== '' ? $value : null, $this->data ?? []);

        return ResultFilters::apply(ExamResultResource::getEloquentQuery()->withoutEagerLoads()->marked(), $chosen);
    }
}
