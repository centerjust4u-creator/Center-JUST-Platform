<?php

namespace Tests\Feature;

use App\Backups\DatabaseCopy;
use App\Enums\Role;
use App\Filament\Pages\Backups;
use App\Models\AuditLog;
use App\Models\BackupLog;
use App\Models\Setting;
use App\Notifications\BackupFailed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class BackupTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folder = sys_get_temp_dir().'/center-just-backups-'.getmypid();
        config(['backup.path' => $this->folder]);
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Copies are made of MySQL and MariaDB only.');
        }
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    private function fake(string $name, string $madeAt): BackupLog
    {
        File::ensureDirectoryExists($this->folder);
        File::put("$this->folder/$name", 'x');
        $log = new BackupLog(['file_name' => $name, 'size_bytes' => 1]);
        $log->created_at = $madeAt;
        $log->save();

        return $log;
    }

    public function test_a_copy_is_whole_and_only_the_owner_downloads_it(): void
    {
        $log = BackupLog::make();
        $this->assertNull($log->error);
        $this->assertTrue($log->exists());
        $this->assertTrue(DatabaseCopy::isComplete($log->path()));
        $this->assertStringContainsString('CREATE TABLE `student_answers`', gzdecode(file_get_contents($log->path())));

        $confirmed = ['auth.password_confirmed_at' => time()];
        $this->get(route('backup.download', $log))->assertRedirect('/login');
        $this->actingAs($this->staff(Role::AcademicAdministrator))->withSession($confirmed)->get(route('backup.download', $log))->assertForbidden();
        $this->get('/admin/backups')->assertForbidden();
        $this->actingAs($this->staff(Role::SuperAdministrator))->withSession(['auth.password_confirmed_at' => 0])->get(route('backup.download', $log))->assertRedirect('/user/confirm-password');
        $this->withSession($confirmed)->get(route('backup.download', $log))->assertOk()->assertDownload($log->file_name);
        $this->assertDatabaseHas(AuditLog::class, ['action' => 'backup-downloaded']);
    }

    public function test_a_copy_that_was_cut_off_is_refused(): void
    {
        $log = BackupLog::make();
        file_put_contents($log->path(), substr(file_get_contents($log->path()), 0, -200));
        $this->assertFalse(DatabaseCopy::isComplete($log->path()));
        $this->artisan('backup:restore', ['file' => $log->file_name, '--force' => true])->assertFailed();
        $this->assertDatabaseCount('courses', 14);
    }

    public function test_old_copies_go_except_one_of_each_month(): void
    {
        $this->travelTo('2027-03-20 10:00');
        $veryOld = $this->fake('very-old', '2026-08-01 03:30');
        $january = $this->fake('january', '2027-01-01 03:30');
        $alsoJanuary = $this->fake('also-january', '2027-01-15 03:30');
        $recent = $this->fake('recent', '2027-03-10 03:30');
        BackupLog::make();
        $this->assertModelMissing($veryOld);
        $this->assertModelMissing($alsoJanuary);
        $this->assertFileDoesNotExist($alsoJanuary->path());
        $this->assertModelExists($january);
        $this->assertModelExists($recent);
    }

    public function test_the_owner_hears_when_a_copy_fails(): void
    {
        Notification::fake();
        // A file stands where the folder should be.
        config(['backup.path' => __FILE__]);
        $log = BackupLog::make();
        $this->assertNotNull($log->error);
        Notification::assertSentOnDemand(BackupFailed::class, fn ($mail, $channels, $to) => $to->routes['mail'] === Setting::read('contact_email'));
        $this->assertStringContainsString('/admin/backups', (new BackupFailed)->toMail(new \stdClass)->actionUrl);

        $this->actingAs($this->staff(Role::SuperAdministrator));
        $this->get('/admin')->assertSee('There is no fresh copy of the database');
        $this->get('/admin/backups?lang=ar')->assertOk()->assertSee('النسخ الاحتياطية');
    }

    public function test_the_owner_makes_a_copy_with_the_button(): void
    {
        $this->actingAs($this->staff(Role::SuperAdministrator));
        Livewire::test(Backups::class)->callAction('make')->assertNotified('The copy is ready');
        $this->assertFalse(BackupLog::isLate());
        $this->get('/admin')->assertDontSee('There is no fresh copy of the database')->assertSee('Protect your account with two-step sign-in');
    }
}
