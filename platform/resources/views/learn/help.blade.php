<x-portal :title="__('Help & Support')" :intro="__('Write to us, or ask the instructor of your course.')">
  <section>
    <form method="post" action="{{ route('learn.help.store') }}">
      @csrf
      <x-field name="topic" type="select" :label="__('What is it about?')" required>
        @foreach ($topics as $topic)
          @continue($topic === \App\Enums\InquiryTopic::CourseQuestion && $courses->isEmpty())
          <option value="{{ $topic->value }}" @selected(old('topic') === $topic->value)>{{ $topic->label() }}</option>
        @endforeach
      </x-field>
      @if ($courses->isNotEmpty())
        <x-field name="course_id" type="select" :label="__('Course')">
          <option value="">{{ __('Not about one course') }}</option>
          @foreach ($courses as $course)<option value="{{ $course->id }}" @selected(old('course_id', $courses->count() === 1 ? $course->id : null) === $course->id)>{{ $course->text('title') }}</option>@endforeach
        </x-field>
      @endif
      <x-field name="message" type="textarea" :label="__('Your message')" rows="5" maxlength="5000" dir="auto" wide required/>
      <div class="wide"><button class="button dark" type="submit">{{ __('Send message') }}</button></div>
    </form>
  </section>
  <section class="panel">
    <h2>{{ __('My messages') }}</h2>
    <ul class="items">
      @forelse ($inquiries as $inquiry)
        <li>
          <x-icon name="chat"/>
          <div>
            <h3><a href="{{ route('learn.help.show', $inquiry) }}">{{ $inquiry->topic->label() }}@if ($inquiry->course): <x-course-title :course="$inquiry->course"/>@endif</a></h3>
            <p dir="auto">{{ \Illuminate\Support\Str::limit($inquiry->messages->last()?->body ?? $inquiry->message ?? '', 110) }}</p>
          </div>
          <span class="state">{{ $inquiry->handled_at ? __('Answered') : __('Waiting for our reply') }}</span>
        </li>
      @empty
        <li class="none">{{ __('You have not written to us yet.') }}</li>
      @endforelse
    </ul>
  </section>
  @if (\App\Models\Setting::read('whatsapp'))
    <p class="help-more">{{ __('You can also write to us here:') }} <x-whatsapp class="text-link"/></p>
  @endif
</x-portal>
