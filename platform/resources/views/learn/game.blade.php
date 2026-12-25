<x-portal :title="$game->text('title')">
  <p class="crumbs"><a class="text-link" href="{{ route('learn.course', $game->course) }}"><x-course-title :course="$game->course"/></a></p>
  {{-- js/learn.js starts the game, and gives it what this person saved in it earlier. --}}
  <div class="game" id="game" data-saved="game:{{ $game->id }}:{{ auth()->id() }}">
    <iframe title="{{ $game->text('title') }}" data-src="{{ $address }}" sandbox="allow-scripts allow-modals allow-pointer-lock" allow="autoplay; gamepad" referrerpolicy="no-referrer"></iframe>
    <div class="game-bar">
      <button type="button" id="game-full" data-on="{{ __('Leave full screen') }}"><x-icon name="full"/><x-icon name="full-off"/><span>{{ __('Full screen') }}</span></button>
    </div>
  </div>
  <p class="game-note">{{ __('This is for practice. Its score does not count in your results.') }}</p>
</x-portal>
