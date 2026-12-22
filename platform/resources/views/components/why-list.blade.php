@php
    $reasons = [
        ['scale', 'Specialized English law education', "Everything is built around the English Section at Cairo University's Faculty of Law."],
        ['people', 'Experienced legal instructors', 'Learn from instructors who know the subjects and how to explain them.'],
        ['book', 'Comprehensive academic content', 'Lectures and study materials organized by year and subject.'],
        ['screen', 'In-center and online learning', 'Study in the way that suits your schedule.'],
        ['chat', 'Student-focused support', 'Ask when a topic is unclear and get guidance.'],
    ];
@endphp
<ul class="why-list">
  @foreach ($reasons as [$icon, $title, $text])
    <li><x-icon :name="$icon"/><div><h3>{{ __($title) }}</h3><p>{{ __($text) }}</p></div></li>
  @endforeach
</ul>
