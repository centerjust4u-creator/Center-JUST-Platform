<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ResetTwoStep extends Command
{
    protected $signature = 'admin:reset-two-step {email}';

    protected $description = 'Turn off two-step sign-in for someone who has lost their phone and their recovery codes';

    public function handle(): int
    {
        $user = User::firstWhere('email', Str::lower($this->argument('email')));
        if (! $user) {
            $this->error('There is no account with this address.');

            return self::FAILURE;
        }
        $user->resetTwoStep();
        $this->info('Done. The password alone is enough until they turn it on again.');

        return self::SUCCESS;
    }
}
