<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\LearnController;
use App\Http\Controllers\LearningFileController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\VideoUploadController;
use App\Http\Controllers\WebsiteController;
use App\Http\Middleware\OwnYearOnly;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Sign-in, registration and password pages are added by Laravel Fortify (config/fortify.php).

Route::controller(WebsiteController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/programs', 'programs')->name('programs');
    Route::get('/courses', 'courses')->name('courses');
    Route::get('/courses/{course}', 'course')->middleware(OwnYearOnly::class)->name('course');
    Route::get('/instructors', 'instructors')->name('instructors');
});
Route::get('/instructors/{instructor}/photo', [LearningFileController::class, 'photo'])->name('instructor.photo');
Route::view('/about', 'pages.about')->name('about');
Route::view('/student-success', 'pages.student-success')->name('student-success');
Route::view('/app', 'pages.app')->name('app');
// Where the icon on a phone's home screen leads (public/manifest.json): to the person's own pages, or to the website.
Route::get('/open', fn (Request $request) => redirect()->to($request->user()?->homeUrl() ?? route('home')))->name('open');

Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:inquiries')->name('contact.store');

// Sent once a day by each browser (public/js/site.js), for the number of visitors at /admin/visitors.
Route::post('/visit', function (Request $request) {
    Visit::record($request);

    return response()->noContent();
})->middleware('throttle:200,1,visit')->name('visit');

// From the "Not allowed" page: leave this account and sign in with another one.
Route::post('/switch-account', function (Request $request) {
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->name('account.switch');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::controller(LearnController::class)->prefix('learn')->group(function () {
        Route::get('/', 'dashboard')->name('learn');
        Route::get('/courses', 'courses')->name('learn.courses');
        Route::get('/courses/{course}', 'course')->name('learn.course');
        Route::get('/lectures', 'lectures')->name('learn.lectures');
        Route::get('/lectures/{lecture}', 'lecture')->name('learn.lecture');
        Route::post('/lectures/{lecture}/progress', 'saveProgress')->middleware('throttle:60,1')->name('learn.progress.save');
        Route::post('/lectures/{lecture}/video-rule', 'acceptVideoRule')->name('learn.video-rule');
        Route::post('/lectures/{lecture}/complete', 'complete')->name('learn.complete');
        Route::get('/materials', 'materials')->name('learn.materials');
        Route::get('/progress', 'progress')->name('learn.progress');
    });
    Route::controller(NewsController::class)->prefix('learn')->group(function () {
        Route::get('/announcements', 'announcements')->name('learn.announcements');
        Route::get('/announcements/{announcement}', 'announcement')->name('learn.announcement');
        Route::get('/notifications', 'notices')->name('learn.notifications');
        Route::post('/notifications/read', 'readAll')->name('learn.notifications.read');
        Route::get('/notifications/{notice}', 'open')->name('learn.notification');
    });
    Route::controller(HelpController::class)->prefix('learn/help')->group(function () {
        Route::get('/', 'index')->name('learn.help');
        Route::post('/', 'store')->middleware('throttle:10,1,help')->name('learn.help.store');
        Route::get('/{inquiry}', 'show')->name('learn.help.show');
        Route::post('/{inquiry}', 'reply')->middleware('throttle:10,1,help')->name('learn.help.reply');
    });
    Route::controller(PaymentController::class)->group(function () {
        Route::get('/learn/payments', 'index')->name('learn.payments');
        Route::get('/learn/join/{course}', 'create')->middleware(OwnYearOnly::class)->name('learn.join');
        Route::post('/learn/join/{course}', 'store')->middleware([OwnYearOnly::class, 'throttle:10,1,payment'])->name('learn.pay');
    });
    Route::get('/payments/{payment}/receipt', [LearningFileController::class, 'receipt'])->name('payment.receipt');
    Route::controller(ExamController::class)->prefix('learn')->group(function () {
        Route::get('/exams', 'index')->name('learn.exams');
        Route::get('/exams/{exam}', 'show')->name('learn.exam');
        Route::post('/exams/{exam}/start', 'start')->middleware('throttle:20,1,exam-start')->name('learn.exam.start');
        Route::get('/exams/{exam}/preview', 'preview')->name('learn.exam.preview');
        Route::get('/attempts/{attempt}', 'attempt')->name('learn.attempt');
        Route::post('/attempts/{attempt}/save', 'save')->middleware('throttle:120,1,exam-save')->name('learn.attempt.save');
        Route::post('/attempts/{attempt}/submit', 'submit')->middleware('throttle:30,1,exam-submit')->name('learn.attempt.submit');
        Route::get('/results', 'results')->name('learn.results');
    });
    Route::controller(LearningFileController::class)->group(function () {
        Route::get('/learn/lectures/{lecture}/video', 'video')->name('learn.video');
        Route::get('/learn/materials/{material}', 'view')->name('learn.material');
        Route::get('/learn/materials/{material}/download', 'download')->name('learn.material.download');
    });
    Route::get('/learn/games/{game}', [GameController::class, 'show'])->name('learn.game');
    Route::controller(VideoUploadController::class)->group(function () {
        Route::post('/video-uploads/{lecture}', 'start')->middleware('throttle:60,1')->name('video-uploads.start');
        Route::put('/video-uploads/{video}', 'piece')->name('video-uploads.piece');
    });

    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::get('/account/two-step', [AccountController::class, 'twoStep'])->middleware('password.confirm')->name('two-step');
    Route::get('/backups/{backup}', BackupController::class)->middleware('password.confirm')->name('backup.download');
    Route::post('/account/course-requests', [AccountController::class, 'requestPlace'])
        ->middleware('throttle:inquiries')->name('course-requests.store');
});

// The game inside its closed frame, which has no cookies. Without the web group a stranger's code can never touch a session.
Route::get('/learn/games/{game}/file', [GameController::class, 'file'])->withoutMiddleware('web')->middleware('signed:relative')->name('learn.game.file');

// Addresses of the earlier static website keep working.
Route::get('/{page}.html', function (Request $request, string $page) {
    $path = ['index' => '/', 'student-login' => '/login'][$page] ?? '/'.$page;

    return redirect()->to($path.($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301);
})->whereIn('page', ['index', 'about', 'programs', 'courses', 'instructors', 'student-success', 'contact', 'register', 'student-login']);
