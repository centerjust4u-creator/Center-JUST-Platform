<x-access :title="__('Create your student account')" :text="$course ? __('Next, you can ask for a place in: :course', ['course' => $course->text('title')]) : __('Use one account for all your courses.')" wide>
  <form class="main" method="post" action="{{ route('register.store') }}">
    @csrf
    <x-field name="name" :label="__('Full name')" autocomplete="name" maxlength="255" required/>
    <x-field name="phone" type="tel" :label="__('Phone number')" dir="ltr" autocomplete="tel" required/>
    <x-field name="email" type="email" :label="__('Email address')" dir="ltr" autocomplete="username" maxlength="255" :hint="__('We will send a link here to confirm it is yours.')" required/>
    <x-field name="academic_year_id" type="select" :label="__('Academic year')" required><x-year-options :years="$years" :selected="$course?->academic_year_id"/></x-field>
    <x-field name="password" type="password" :label="__('Password')" dir="ltr" autocomplete="new-password" minlength="10" :hint="__('At least 10 characters.')" required/>
    <x-field name="password_confirmation" type="password" :label="__('The same password again')" dir="ltr" autocomplete="new-password" required/>
    <div class="wide"><button class="button gold" type="submit">{{ __('Create account') }}</button></div>
  </form>
  <div class="links"><a href="{{ route('login') }}">{{ __('I already have an account') }}</a></div>
</x-access>
