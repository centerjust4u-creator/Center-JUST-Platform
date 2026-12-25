{{-- Who is signed in, as a link to their account: in the bar at the top, or in a line under it where the bar is full. --}}
<a class="cj-my-name {{ $place }}" href="{{ route('account') }}" title="{{ auth()->user()->name }}"><span class="fi-sr-only">{{ __('My Account') }}:</span> <bdi>{{ auth()->user()->name }}</bdi></a>
