<?php

namespace App\Console\Commands;

use App\Backups\DatabaseCopy;
use App\Models\BackupLog;
use Illuminate\Console\Command;
use Throwable;

class RestoreBackup extends Command
{
    protected $signature = 'backup:restore {file : The .sql.gz file, by its name in the backup folder or its full path}
        {--into= : Another, empty database, to try the copy without touching the real one}
        {--force : Do not ask}';

    protected $description = 'Replace the database with one of its copies';

    public function handle(): int
    {
        $path = is_file($this->argument('file')) ? $this->argument('file') : BackupLog::folder().'/'.basename($this->argument('file'));
        if (! DatabaseCopy::isComplete($path)) {
            $this->error("This is not a complete copy: $path");

            return self::FAILURE;
        }

        if ($into = $this->option('into')) {
            DatabaseCopy::restore($path, $into);
            $this->info("The copy is now in the database $into. The real one was not touched.");

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Everything that happened after this copy was made will be lost. Go on?')) {
            return self::FAILURE;
        }
        $this->call('down');
        try {
            // The way back, if this turns out to be the wrong file.
            $before = BackupLog::folder().'/before-restore-'.now()->utc()->format('Y-m-d-His').'.sql.gz';
            try {
                DatabaseCopy::write($before);
                $this->line("The database as it was until now is kept in $before");
            } catch (Throwable $problem) {
                $this->warn('The present database could not be copied first: '.$problem->getMessage());
                if (! $this->option('force') && ! $this->confirm('Go on without that copy?')) {
                    $this->call('up');

                    return self::FAILURE;
                }
            }
            DatabaseCopy::restore($path);
        } catch (Throwable $problem) {
            $this->error('The copy was not put back completely. The website stays closed. '.$problem->getMessage());

            return self::FAILURE;
        }
        // The copy may be older than the present code.
        $this->call('migrate', ['--force' => true]);
        $this->call('cache:clear');
        $this->call('up');
        $this->info('Done. Everybody has to sign in again.');

        return self::SUCCESS;
    }
}
