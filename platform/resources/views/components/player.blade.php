@props(['lecture', 'tracked' => null])
{{-- Our own player. The browser's own full screen would show the video without the name on it. --}}
@php($user = auth()->user())
<div class="player" id="player" dir="ltr">
  <video playsinline preload="metadata" disablepictureinpicture disableremoteplayback x-webkit-airplay="deny" controlslist="nodownload nofullscreen noremoteplayback" src="{{ route('learn.video', $lecture) }}"
    @if ($tracked)
      data-save="{{ route('learn.progress.save', $lecture) }}" data-token="{{ csrf_token() }}" data-start="{{ $tracked->completed_at ? 0 : $tracked->position_seconds }}"
    @endif
  ></video>
  <p class="player-name" aria-hidden="true"><bdi>{{ $user->name }}</bdi><bdi>{{ $user->phone ?: $user->email }}</bdi></p>
  <div class="player-bar">
    <button type="button" data-do="play" aria-label="{{ __('Play') }}" data-on="{{ __('Pause') }}"><x-icon name="start"/><x-icon name="pause"/></button>
    <input type="range" data-do="seek" min="0" max="0" step="1" value="0" aria-label="{{ __('Place in the video') }}">
    <span class="player-time">0:00</span>
    <button type="button" data-do="mute" aria-label="{{ __('Turn the sound off') }}" data-on="{{ __('Turn the sound on') }}"><x-icon name="sound"/><x-icon name="sound-off"/></button>
    <input type="range" data-do="volume" min="0" max="1" step="0.05" value="1" aria-label="{{ __('Volume') }}">
    <select data-do="speed" aria-label="{{ __('Speed') }}">
      @foreach (['0.75', '1', '1.25', '1.5', '1.75', '2'] as $speed)<option value="{{ $speed }}" @selected($speed === '1')>{{ $speed }}×</option>@endforeach
    </select>
    <button type="button" data-do="full" aria-label="{{ __('Full screen') }}" data-on="{{ __('Leave full screen') }}"><x-icon name="full"/><x-icon name="full-off"/></button>
  </div>
</div>
