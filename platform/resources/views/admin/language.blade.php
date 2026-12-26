<x-theme/>
@php($other = app()->getLocale() === 'ar' ? 'en' : 'ar')
<a class="cj-language" href="?lang={{ $other }}" lang="{{ $other }}">{{ $other === 'ar' ? 'العربية' : 'English' }}</a>
