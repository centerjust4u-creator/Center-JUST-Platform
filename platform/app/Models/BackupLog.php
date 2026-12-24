<?php

namespace App\Models;

use App\Backups\DatabaseCopy;
use App\Notifications\BackupFailed;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Throwable;

/** One copy of the database, made every night or by the owner's button. */
class BackupLog extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    /** Every copy of the last two weeks is kept, then one of each month for half a year. */
    private const KEEP_DAYS = 14;

    private const KEEP_MONTHS = 6;

    protected $guarded = [];

    /** Makes a copy, reads it again to be sure that it is whole, and deletes the ones that are too old. */
    public static function make(): self
    {
        $name = 'center-just-'.now()->utc()->format('Y-m-d-His').'.sql.gz';
        $path = self::folder()."/$name";

        try {
            File::ensureDirectoryExists(self::folder(), 0700);
            $count = DatabaseCopy::write("$path.part");
            if (! DatabaseCopy::isComplete("$path.part")) {
                throw new RuntimeException('The copy could not be read again after it was written.');
            }
            chmod("$path.part", 0600);
            rename("$path.part", $path);
        } catch (Throwable $problem) {
            File::delete("$path.part");
            report($problem);
            $log = self::create(['error' => mb_substr($problem->getMessage(), 0, 1000)]);
            if ($email = Setting::read('contact_email')) {
                Notification::route('mail', $email)->notify(new BackupFailed);
            }

            return $log;
        }

        $log = self::create([...$count, 'file_name' => $name, 'size_bytes' => filesize($path)]);
        self::deleteOld();

        return $log;
    }

    private static function deleteOld(): void
    {
        $old = self::whereNotNull('file_name')->oldest()->oldest('id')->get();
        $firstOfMonth = $old->unique(fn (self $log) => $log->created_at->format('Y-m'))->where('created_at', '>', now()->subMonths(self::KEEP_MONTHS));
        $old->where('created_at', '<', now()->subDays(self::KEEP_DAYS))->diff($firstOfMonth)->each(function (self $log) {
            File::delete($log->path());
            $log->delete();
        });
    }

    /** Whether the nightly copy has been missing for two days. */
    public static function isLate(): bool
    {
        return ! self::whereNotNull('file_name')->where('created_at', '>', now()->subDays(2))->exists();
    }

    public function path(): string
    {
        return self::folder().'/'.$this->file_name;
    }

    public function exists(): bool
    {
        return $this->file_name !== null && is_file($this->path());
    }

    public static function folder(): string
    {
        return rtrim(config('backup.path'), '/');
    }
}
