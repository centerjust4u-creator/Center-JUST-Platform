@props(['course'])
{{-- The name of a course inside a line of text. An Arabic name on an English page keeps the words and numbers around it in their order. --}}
@if ($course->language === \App\Enums\CourseLanguage::Arabic && app()->getLocale() !== 'ar')<bdi lang="ar">{{ $course->text('title') }}</bdi>@else{{ $course->text('title') }}@endif