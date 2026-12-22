<?php

namespace App\Http\Middleware;

use App\Rules\PhoneNumber;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ConvertArabicDigits
{
    public function handle(Request $request, Closure $next): Response
    {
        if (is_string($phone = $request->input('phone'))) {
            $request->merge(['phone' => PhoneNumber::latinDigits($phone)]);
        }

        return $next($request);
    }
}
