{{-- The owner's slogan, under the logo. Written at /admin, under "Contact details"; empty hides it. --}}
@php
    $slogan = \App\Models\Setting::read('slogan_'.app()->getLocale()) ?: \App\Models\Setting::read('slogan_en') ?: \App\Models\Setting::read('slogan_ar');
@endphp
@if ($slogan)<span {{ $attributes->class('slogan') }} dir="auto">{{ $slogan }}</span>@endif
