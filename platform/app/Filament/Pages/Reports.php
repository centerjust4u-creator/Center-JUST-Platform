<?php

namespace App\Filament\Pages;

use App\Enums\AccessState;
use App\Enums\PaymentStatus;
use App\Filament\Support\AdminMenu;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\Subject;
use App\Reports\Report;
use App\Reports\ReportBuilder;
use App\Reports\ReportFile;
use App\Reports\ReportType;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Choose a report, look at its first rows, and download all of it. @property-read Schema $form */
class Reports extends Page
{
    /** Rows shown on the page. The file has all of them. */
    private const SHOWN = 50;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?int $navigationSort = 10;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return self::allowed() !== [];
    }

    public static function getNavigationLabel(): string
    {
        return __('Reports');
    }

    public function getTitle(): string
    {
        return __('Reports');
    }

    public function getSubheading(): string
    {
        return __('Choose a report, narrow it if you like, then download it for Excel.');
    }

    public function mount(): void
    {
        $this->form->fill(['type' => self::allowed()[0]->value]);
    }

    public function form(Schema $schema): Schema
    {
        $uses = fn (string $filter) => fn (Get $get) => in_array($filter, $this->type($get('type'))->filters(), true);

        return $schema->statePath('data')->components([
            Section::make()->compact()->columns(['sm' => 2, 'lg' => 4])->components([
                Select::make('type')->label(__('Report'))->required()->selectablePlaceholder(false)->columnSpan(['sm' => 2])
                    ->options(collect(self::allowed())->groupBy(fn (ReportType $type) => $type->group())->map(fn ($types) => $types->mapWithKeys(fn (ReportType $type) => [$type->value => $type->getLabel()]))),
                DatePicker::make('from')->label(__('From')),
                DatePicker::make('until')->label(__('Until')),
                Select::make('year')->label(__('Academic year'))->visible($uses('year'))
                    ->options(fn () => AcademicYear::orderBy('position')->get()->mapWithKeys(fn (AcademicYear $year) => [$year->id => $year->text('name')])),
                Select::make('subject')->label(__('Subject'))->searchable()->visible($uses('subject'))
                    ->options(fn () => Subject::whereIn('id', self::courses()->select('subject_id'))->orderBy('name_en')->get()->mapWithKeys(fn (Subject $subject) => [$subject->id => $subject->text('name')])),
                Select::make('course')->label(__('Course'))->searchable()->visible($uses('course'))
                    ->options(fn () => self::courses()->with('academicYear')->orderBy('position')->get()->mapWithKeys(fn (Course $course) => [$course->id => $course->titleAndYear()])),
                Select::make('instructor')->label(__('Instructor'))->searchable()->visible(fn (Get $get) => ! AdminMenu::isTeaching() && $uses('instructor')($get))
                    ->options(fn () => Instructor::orderBy('position')->get()->mapWithKeys(fn (Instructor $instructor) => [$instructor->id => $instructor->text('name')])),
                Select::make('access')->label(__('Access'))->options(AccessState::class)->visible($uses('access')),
                Select::make('payment')->label(__('State'))->options(PaymentStatus::class)->visible($uses('payment')),
            ])->live(),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        $type = $this->type();
        $report = $this->report();
        $rows = $report->rows->take(self::SHOWN + 1)->values();

        return $schema->components([
            EmbeddedSchema::make('form'),
            View::make('admin.report')->viewData(['type' => $type, 'report' => $report, 'rows' => $rows->take(self::SHOWN), 'more' => $rows->count() > self::SHOWN, 'shown' => self::SHOWN]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('excel')->label(__('Download for Excel'))->icon(Heroicon::OutlinedArrowDownTray)
                ->action(fn () => $this->download('xlsx', ReportFile::xlsx(...), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')),
            Action::make('csv')->label(__('Download as CSV'))->icon(Heroicon::OutlinedDocumentText)->color('gray')
                ->action(fn () => $this->download('csv', ReportFile::csv(...), 'text/csv; charset=UTF-8')),
        ];
    }

    private function download(string $format, \Closure $write, string $mime): BinaryFileResponse
    {
        $type = $this->type();
        $path = $write($this->report());
        // The file holds personal details, so the record says who took it.
        AuditLog::record('report-exported', null, ['report' => $type->value, 'format' => $format]);
        $day = now(config('app.display_timezone'))->format('Y-m-d');

        return response()->download($path, "center-just-{$type->value}-$day.$format", ['Content-Type' => $mime])->deleteFileAfterSend();
    }

    private function report(): Report
    {
        $type = $this->type();
        $chosen = collect($this->data)->only(['from', 'until', ...$type->filters()])
            ->map(fn (mixed $value) => $value instanceof BackedEnum ? (string) $value->value : $value)
            ->filter(fn (mixed $value) => is_string($value) && $value !== '')->all();

        return (new ReportBuilder(auth()->user(), AdminMenu::isTeaching() ? self::courses() : null, $chosen))->build($type);
    }

    /** The chosen report, or the first allowed one. What the browser sends is never trusted. */
    private function type(mixed $value = null): ReportType
    {
        $value ??= $this->data['type'] ?? null;
        $chosen = $value instanceof ReportType ? $value : ReportType::tryFrom(is_string($value) ? $value : '');

        return in_array($chosen, self::allowed(), true) ? $chosen : (self::allowed()[0] ?? abort(403));
    }

    /** @return Builder<Course> */
    private static function courses(): Builder
    {
        return AdminMenu::isTeaching() ? Course::taughtBy(auth()->user()) : Course::query();
    }

    /** @return list<ReportType> */
    private static function allowed(): array
    {
        return ReportType::allowed(auth()->user(), AdminMenu::isTeaching());
    }
}
