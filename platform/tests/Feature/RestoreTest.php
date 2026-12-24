<?php

namespace Tests\Feature;

use App\Models\BackupLog;
use App\Models\Course;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Puts a real copy back. The last step leaves the database as every other test expects it. */
class RestoreTest extends TestCase
{
    /** Tables are deleted and made again here, which cannot happen inside the transaction that other tests use. */
    public function beginDatabaseTransaction(): void {}

    public function test_a_copy_brings_everything_back(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Copies are made of MySQL and MariaDB only.');
        }
        config(['backup.path' => $folder = sys_get_temp_dir().'/center-just-restore-'.getmypid()]);
        $all = fn () => collect(Schema::getTableListing(schemaQualified: false))->diff(['backup_logs'])->mapWithKeys(fn (string $table) => [$table => DB::table($table)->get()->map(fn ($row) => json_encode($row))->sort()->values()->all()])->all();

        try {
            $clean = BackupLog::make();
            // Signs that a careless copy would break.
            $difficult = "It's \"law\" \\ 100%;\nنص عربي ⚖️\r\n-- not a comment\t\0end";
            Setting::create(['key' => 'difficult', 'value' => $difficult]);
            Course::firstWhere('slug', 'ai-law')->update(['price_egp' => '1234.50']);
            $before = $all();
            $this->travel(1)->seconds();
            $copy = BackupLog::make();

            Setting::where('key', 'difficult')->delete();
            Course::query()->update(['title_en' => 'Lost']);
            DB::statement('create table made_later (id int)');

            $this->artisan('backup:restore', ['file' => $copy->file_name, '--force' => true])->assertSuccessful();
            $this->assertSame($before, $all());
            $this->assertSame($difficult, Setting::firstWhere('key', 'difficult')->value);
            $this->assertFalse(Schema::hasTable('made_later'));
            $this->get('/')->assertOk();
            $this->assertCount(1, File::glob("$folder/before-restore-*"));
        } finally {
            $this->artisan('backup:restore', ['file' => $clean->file_name, '--force' => true])->assertSuccessful();
            File::deleteDirectory($folder);
        }
    }
}
