<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\WebsiteController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Sign-in, registration and password pages are added by Laravel Fortify (config/fortify.php).

Route::controller(WebsiteController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/programs', 'programs')->name('programs');
    Route::get('/courses', 'courses')->name('courses');
    Route::get('/courses/{course}', 'course')->name('course');
    Route::get('/instructors', 'instructors')->name('instructors');
});
Route::view('/about', 'pages.about')->name('about');
Route::view('/student-success', 'pages.student-success')->name('student-success');

Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:inquiries')->name('contact.store');

// From the "Not allowed" page: leave this account and sign in with another one.
Route::post('/switch-account', function (Request $request) {
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->name('account.switch');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::post('/account/course-requests', [AccountController::class, 'requestPlace'])
        ->middleware('throttle:inquiries')->name('course-requests.store');
});

// Addresses of the earlier static website keep working.
Route::get('/{page}.html', function (Request $request, string $page) {
    $path = ['index' => '/', 'student-login' => '/login'][$page] ?? '/'.$page;

    return redirect()->to($path.($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301);
})->whereIn('page', ['index', 'about', 'programs', 'courses', 'instructors', 'student-success', 'contact', 'register', 'student-login']);
