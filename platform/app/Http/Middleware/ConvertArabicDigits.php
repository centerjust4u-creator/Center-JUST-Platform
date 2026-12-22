<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Arabic keyboards type phone numbers as ٠١٢; they are stored as 012. */
class ConvertArabicDigits
{
    public function handle(Request $request, Closure $next): Response
    {
        if (is_string($phone = $request->input('phone'))) {
            $request->merge(['phone' => strtr($phone, array_combine(
                mb_str_split('٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹'),
                str_split('01234567890123456789'),
            ))]);
        }

        return $next($request);
    }
}
