<?php

namespace Tests\Feature;

use App\Enums\QuestionType;
use App\Enums\Role;
use App\Filament\Pages\Reports;
use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Models\AuditLog;
use App\Models\ExamAttempt;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use App\Reports\Report;
use App\Reports\ReportBuilder;
use App\Reports\ReportFile;
use App\Reports\ReportType;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class ReportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('uploads');
    }

    private function report(ReportType $type, array $chosen = [], ?User $reader = null): Report
    {
        return (new ReportBuilder($reader ?? $this->staff(Role::SuperAdministrator), null, $chosen))->build($type);
    }

    private function paid(string $course, string $reference, string $amount, string $moment, bool $approve = true): Payment
    {
        $this->travelTo($moment);
        $this->course($course)->update(['price_egp' => $amount]);
        $payment = Payment::submit($this->student()->student, $this->course($course), ['reference' => $reference], UploadedFile::fake()->image('a.png'));
        if ($approve) {
            $payment->approve($this->staff(Role::FinancialStaff), $amount, null);
        }

        return $payment;
    }

    private function taken(string $course = 'ai-law'): User
    {
        $exam = $this->exam([QuestionType::TrueFalse], course: $this->course($course));
        $student = $this->enrolled($this->course($course));
        ExamAttempt::start($exam, $student->student)->submit();

        return $student;
    }

    public function test_money_is_counted_by_the_day_of_approval_in_egypt(): void
    {
        $this->paid('ai-law', 'AAAAAA1', '1000', '2027-01-31 21:30:00');
        // Half past midnight in Cairo, so already February.
        $this->paid('ai-law', 'AAAAAA2', '500.50', '2027-01-31 22:30:00');
        $this->paid('international-law', 'AAAAAA3', '2000', '2027-02-10 10:00:00');
        $this->paid('ai-law', 'AAAAAA4', '700', '2027-02-10 10:00:00', approve: false);
        $this->paid('ai-law', 'AAAAAA5', '900', '2027-02-10 10:00:00')->reverse($this->staff(Role::FinancialStaff), 'Wrong');

        $months = $this->report(ReportType::RevenueByMonth);
        $this->assertSame([['January 2027', 1, 1000.0], ['February 2027', 2, 2500.5]], $months->rows->all());
        $this->assertSame(['Total', 3, 3500.5], $months->totals);
        $this->assertSame([['International Law', 1, 2000.0], ['AI & Law', 2, 1500.5]], $this->report(ReportType::RevenueByCourse)->rows->all());
        $this->assertSame(['2027-01-31', '2027-02-01', '2027-02-10'], $this->report(ReportType::RevenueByDay)->rows->map(fn (array $row) => $row[0]->toDateString())->all());
        $this->assertSame(500.5, $this->report(ReportType::RevenueByMonth, ['from' => '2027-02-01', 'until' => '2027-02-09'])->totals[2]);
        $this->assertCount(5, $this->report(ReportType::Payments)->rows->all());
        $this->assertCount(1, $this->report(ReportType::Payments, ['payment' => 'pending'])->rows->all());
        $this->assertCount(1, $this->report(ReportType::Payments, ['course' => $this->course('international-law')->id])->rows->all());
    }

    public function test_results_and_progress_are_reported(): void
    {
        $student = $this->taken();
        $this->taken('international-law');
        $this->instructor($this->course());
        $this->instructor($this->course(), $this->course('international-law'));
        $done = $this->lecture();
        $this->lecture(['title_en' => 'Second']);
        $done->progress()->create(['student_id' => $student->student->id, 'completed_at' => now()]);

        $access = $this->report(ReportType::CourseAccess, ['course' => $this->course()->id])->rows->all();
        $this->assertCount(1, $access);
        $this->assertSame([$student->name, $student->email], array_slice($access[0], 0, 2));
        $this->assertSame([1, 2, 50], array_slice($access[0], -4, 3));
        $this->assertCount(2, $this->report(ReportType::CourseAccess, ['access' => 'active'])->rows->all());
        $this->assertCount(0, $this->report(ReportType::CourseAccess, ['access' => 'ended'])->rows->all());
        $this->assertCount(0, $this->report(ReportType::Subscriptions, ['from' => Subscription::today()->toDateString()])->rows->all());
        $this->assertSame([1, 2], $this->report(ReportType::Instructors)->rows->pluck(1)->sort()->values()->all());
        foreach ([ReportType::ExamResults, ReportType::Exams, ReportType::Courses, ReportType::Subjects, ReportType::Students] as $type) {
            $this->assertCount(2, $this->report($type)->rows->all(), $type->value);
            $this->assertCount(1, $this->report($type, ['course' => $this->course()->id])->rows->all(), $type->value);
        }
        $this->assertCount(2, $this->report(ReportType::Registrations)->rows->all());
    }

    public function test_every_report_can_be_opened_and_written_in_both_languages(): void
    {
        $this->taken();
        $this->paid('international-law', 'AAAAAA1', '1000', now()->toDateTimeString());
        $this->paid('international-law', 'AAAAAA2', '1000', now()->toDateTimeString(), approve: false);
        $owner = $this->staff(Role::SuperAdministrator);
        foreach (['en', 'ar'] as $locale) {
            $owner->update(['locale' => $locale]);
            $this->actingAs($owner);
            app()->setLocale($locale);
            foreach (ReportType::cases() as $type) {
                $report = $this->report($type, reader: $owner);
                foreach ($report->rows as $row) {
                    $this->assertCount(count($report->columns), $row, $type->value);
                }
                Livewire::test(Reports::class)->set('data.type', $type->value)->assertOk()->assertSee($type->explanation());
                foreach ([ReportFile::xlsx($report), ReportFile::csv($report)] as $path) {
                    $this->assertGreaterThan(20, filesize($path));
                    unlink($path);
                }
            }
        }
    }

    public function test_the_files_hold_real_numbers_and_no_formulas(): void
    {
        $student = $this->student(['name' => '=HYPERLINK("http://bad.example")']);
        $csv = file_get_contents($path = ReportFile::csv($this->report(ReportType::Registrations)));
        unlink($path);
        $this->assertStringStartsWith("\u{FEFF}", $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);

        $this->paid('ai-law', 'AAAAAA1', '1000.50', '2027-01-31 21:30:00');
        $rows = $this->sheet(ReportFile::xlsx($this->report(ReportType::Payments)));
        $this->assertSame([1000.5, 1000.5], [$rows[1][4], $rows[1][5]]);
        $this->assertSame('2027-01-31 23:30', $rows[1][0]->format('Y-m-d H:i'));
        $names = array_column($this->sheet(ReportFile::xlsx($this->report(ReportType::Registrations))), 0);
        $this->assertContains($student->name, $names);
    }

    private function sheet(string $path): array
    {
        $reader = new Reader;
        $reader->open($path);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
        }
        $reader->close();
        unlink($path);

        return $rows;
    }

    public function test_each_role_gets_only_its_own_reports(): void
    {
        $values = fn (Role $role) => array_map(fn (ReportType $type) => $type->group(), ReportType::allowed($this->staff($role), false));
        $this->assertSame(['Money'], array_values(array_unique($values(Role::FinancialStaff))));
        $this->assertNotContains('Money', $values(Role::AcademicAdministrator));
        $this->assertSame(['Students'], array_values(array_unique($values(Role::SupportStaff))));
        $this->assertCount(count(ReportType::cases()), $values(Role::SuperAdministrator));

        $this->actingAs($this->staff(Role::FinancialStaff))->get('/admin/reports')->assertOk();
        // A report that is not theirs, sent by hand, gives their own first report instead.
        Livewire::test(Reports::class)->set('data.type', 'registrations')->assertOk()->assertDontSee(ReportType::Registrations->explanation());
        $this->flushSession()->actingAs($this->student())->get('/admin/reports')->assertForbidden();
    }

    public function test_instructors_see_only_their_own_courses_and_no_addresses(): void
    {
        $mine = $this->taken();
        $other = $this->taken('international-law');
        $this->actingAs($this->instructor($this->course()));
        Filament::setCurrentPanel('teach');
        $this->get('/teach/reports')->assertOk()->assertSee($mine->name)->assertDontSee($other->name)->assertDontSee($mine->email);
        foreach (['course-access', 'exam-results', 'students'] as $type) {
            Livewire::test(Reports::class)->set('data.type', $type)->assertSee($mine->name)->assertDontSee($other->name)
                ->set('data.course', $this->course('international-law')->id)->assertDontSee($other->name);
        }
        Livewire::test(Reports::class)->set('data.type', 'payments')->assertDontSee(ReportType::Payments->explanation());
    }

    public function test_a_download_is_written_in_the_activity_record(): void
    {
        $this->actingAs($this->staff(Role::SuperAdministrator));
        Livewire::test(Reports::class)->callAction('excel')->assertFileDownloaded();
        Livewire::test(Reports::class)->callAction('csv')->assertFileDownloaded();
        $this->assertSame(['xlsx', 'csv'], AuditLog::where('action', 'report-exported')->orderBy('created_at')->orderBy('id')->get()->map(fn (AuditLog $entry) => $entry->changes['format'])->all());
        $this->get(AuditLogResource::getUrl())->assertOk();
    }
}
