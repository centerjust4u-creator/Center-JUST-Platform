<x-error title="Not allowed" title_ar="غير مسموح"
  text="Your account does not have access to this page."
  text_ar="حسابك لا يملك صلاحية فتح هذه الصفحة.">
  @if (request()->hasSession() && auth()->check())
    <p>You are signed in as<br><span lang="ar" dir="rtl">أنت مسجل الدخول باسم</span><br><strong><bdi>{{ auth()->user()->email }}</bdi></strong></p>
    <form method="post" action="{{ route('account.switch') }}">
      @csrf
      <button class="button gold" type="submit"><span>Use another account<br><span lang="ar" dir="rtl">استخدام حساب آخر</span></span></button>
    </form>
  @endif
</x-error>
