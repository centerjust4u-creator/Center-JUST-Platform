<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CreateAdministrator extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Create a Super Administrator account (the platform owner)';

    public function handle(): int
    {
        $input = [
            'name' => $this->ask('Full name'),
            'email' => mb_strtolower(trim((string) $this->ask('Email address'))),
            'password' => $this->secret('Password (at least 10 characters, nothing appears while you type)'),
            'password_confirmation' => $this->secret('The same password again'),
        ];
        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($input) {
            $user = new User(collect($input)->only('name', 'email', 'password')->all());
            $user->locale = 'en';
            $user->email_verified_at = now();
            $user->save();
            $user->assignRole(Role::SuperAdministrator);
        });
        $this->info('Done. You can sign in at '.route('login'));

        return self::SUCCESS;
    }
}
