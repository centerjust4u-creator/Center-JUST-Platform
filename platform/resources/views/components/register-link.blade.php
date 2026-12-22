@props(['course'])
{{-- Signed-in students go straight to the request form; everyone else creates an account first. --}}
<a {{ $attributes }} href="{{ auth()->check() ? route('account', ['course' => $course->slug]).'#place' : route('register', ['course' => $course->slug]) }}">{{ $slot }}</a>
