@php
    $wantedId = $courses->firstWhere('slug', $wanted)?->id;
    $messages = [
        'place-requested' => __('Your request has reached us. We will reply to confirm the dates, the price and your place.'),
        \Laravel\Fortify\Fortify::PROFILE_INFORMATION_UPDATED => __('Your details are saved.'),
        \Laravel\Fortify\Fortify::PASSWORD_UPDATED => __('Your new password is saved.'),
    ];
@endphp
<x-layout :title="__('My Account')" private>
  <x-banner photo="library" :title="__('Welcome, :name', ['name' => $user->name])" :text="$user->student?->academicYear->text('name') ?? $user->roles->map(fn ($role) => \App\Enums\Role::from($role->name)->label())->join(__(', '))"/>
  <div class="band">
    <div class="wrap account">
      <div>
        @isset($messages[session('status')])
          <p class="notice" role="status">{{ $messages[session('status')] }}</p>
        @endisset

        @if ($user->student)
          <section>
            <h2>{{ __('Join a course') }}</h2>
            <p>{{ __('Choose a course to see its details, its price and how to join.') }}</p>
            <a class="button dark join-link" href="{{ route('courses') }}">{{ __('See all courses') }}</a>
          </section>

          @if ($courses->isNotEmpty())
            <section id="place">
              <h2>{{ __('Ask for a place in a course') }}</h2>
              <p class="note">{{ __('For courses whose price is not on the website yet.') }}</p>
              <form method="post" action="{{ route('course-requests.store') }}#place">
                @csrf
                <x-field name="course_id" type="select" bag="place" :label="__('Course')" required><x-course-options :courses="$courses" :selected="$wantedId" :empty="__('Choose a course')"/></x-field>
                <x-field name="study_mode" type="select" bag="place" :label="__('How would you like to study?')">
                  <option value="">{{ __('No preference') }}</option>
                  @foreach (\App\Enums\StudyMode::cases() as $mode)
                    <option value="{{ $mode->value }}" @selected(old('study_mode') === $mode->value)>{{ $mode->label() }}</option>
                  @endforeach
                </x-field>
                <x-field name="message" type="textarea" bag="place" :label="__('Anything we should know? (optional)')" rows="3" maxlength="5000" wide/>
                <div class="wide">
                  <p class="note">{{ __('This form is a request. Your place is confirmed only when we reply to you.') }}</p>
                  <button class="button dark" type="submit">{{ __('Send request') }}</button>
                </div>
              </form>
            </section>
          @endif

          <section>
            <h2>{{ __('My requests') }}</h2>
            @if ($requests->isEmpty())
              <p class="empty">{{ __('You have not asked for a place yet.') }}</p>
            @else
              <ul class="rows">
                @foreach ($requests as $item)
                  <li>
                    <div><h3><x-course-title :course="$item->course"/></h3><p>{{ __('Sent on :date', ['date' => $item->created_at->timezone(config('app.display_timezone'))->translatedFormat('j F Y')]) }}</p></div>
                    <span>{{ $item->handled_at ? __('Answered') : __('Waiting for our reply') }}</span>
                  </li>
                @endforeach
              </ul>
            @endif
          </section>
        @else
          <section>
            <h2>{{ __('Staff account') }}</h2>
            @php($panel = fn (string $id) => $user->canAccessPanel(\Filament\Facades\Filament::getPanel($id)))
            @if ($panel('teach'))
              <p>{{ __('Add lectures and study materials to your courses, and see how your students are doing.') }}</p>
              <a class="button dark" href="{{ route('filament.teach.pages.dashboard') }}">{{ __('Open my teaching pages') }}</a>
            @endif
            @if ($panel('admin'))
              <p>{{ __('Manage courses, students and requests in the administration pages.') }}</p>
              <a class="button dark" href="{{ route('filament.admin.pages.dashboard') }}">{{ __('Open the administration pages') }}</a>
            @elseif (! $panel('teach'))
              <p>{{ __('Your account is ready. The pages for your role are not open yet.') }}</p>
            @endif
          </section>
        @endif
      </div>

      <div>
        <section>
          <h2>{{ __('My details') }}</h2>
          <form class="single" method="post" action="{{ route('user-profile-information.update') }}">
            @csrf @method('put')
            <x-field name="name" bag="profile" :label="__('Full name')" :value="$user->name" autocomplete="name" maxlength="255" required/>
            <x-field name="phone" type="tel" bag="profile" :label="__('Phone number')" :value="$user->phone" dir="ltr" autocomplete="tel" required/>
            <x-field name="email" type="email" bag="profile" :label="__('Email address')" :value="$user->email" dir="ltr" autocomplete="username" maxlength="255" :hint="__('If you change it, you will need to confirm the new address.')" required/>
            <x-field name="current_password" id="details-password" type="password" bag="profile" :label="__('Your password')" dir="ltr" autocomplete="current-password" :hint="__('Only needed if you change the email address.')"/>
            @if ($user->student)
              <p>{{ __('Academic year') }}: <strong>{{ $user->student->academicYear->text('name') }}</strong><br><span class="note">{{ __('Only the center can change your year.') }} <a class="text-link" href="{{ route('learn.help') }}">{{ __('Is your year wrong? Write to us') }}</a></span></p>
            @endif
            <button class="button dark" type="submit">{{ __('Save details') }}</button>
          </form>
        </section>
        <section>
          <h2>{{ __('Change password') }}</h2>
          <form class="single" method="post" action="{{ route('user-password.update') }}">
            @csrf @method('put')
            <x-field name="current_password" type="password" bag="password" :label="__('Current password')" dir="ltr" autocomplete="current-password" required/>
            <x-field name="password" type="password" bag="password" :label="__('New password')" dir="ltr" autocomplete="new-password" minlength="10" :hint="__('At least 10 characters.')" required/>
            <x-field name="password_confirmation" type="password" bag="password" :label="__('The same password again')" dir="ltr" autocomplete="new-password" required/>
            <button class="button dark" type="submit">{{ __('Save new password') }}</button>
          </form>
        </section>
        @if ($user->isStaff())
          <section>
            <h2>{{ __('Two-step sign-in') }}</h2>
            <p class="note">{{ $user->hasEnabledTwoFactorAuthentication() ? __('It is on. Signing in needs your password and a code from your phone.') : __('It is off. Turn it on so that a stolen password alone opens nothing.') }}</p>
            <a class="button dark" href="{{ route('two-step') }}">{{ $user->hasEnabledTwoFactorAuthentication() ? __('Manage it') : __('Turn it on') }}</a>
          </section>
        @endif
      </div>
    </div>
  </div>
</x-layout>
