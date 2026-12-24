@props(['course'])
{{-- Signed-in students go straight to the course's own page for joining; everyone else creates an account first. --}}
<a {{ $attributes }} href="{{ auth()->check() ? route('learn.join', $course) : route('register', ['course' => $course->slug]) }}">{{ $slot }}</a>
