<?php

namespace App\Actions\Fortify;

use App\Models\AcademicYear;
use App\Models\User;
use App\Rules\PhoneNumber;
use Illuminate\Validation\Rule;

trait ProfileValidationRules
{
    /** @return array<string, array<int, mixed>> */
    protected function profileRules(?User $existing = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc,filter', 'max:255', Rule::unique(User::class)->ignore($existing)],
            'phone' => ['required', 'string', new PhoneNumber],
        ];
    }

    /** @return array<int, mixed> */
    protected function yearRules(): array
    {
        return ['required', 'uuid', Rule::exists(AcademicYear::class, 'id')->where('is_active', true)];
    }
}
