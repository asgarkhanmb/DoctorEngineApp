<?php

use App\Http\Controllers\AccountController as A;
use App\Http\Controllers\ErrorController;
use App\Http\Controllers\HubController;
use App\Http\Controllers\SiteController as S;
use Illuminate\Support\Facades\Route;

Route::get('/', [S::class, 'home']);
Route::post('/Home/CreateReservation', [S::class, 'createReservation'])->middleware('throttle:forms');
Route::get('/About', [S::class, 'about']);
Route::get('/Service', [S::class, 'service']);
Route::get('/Contact', [S::class, 'contact']);
Route::post('/Contact/SendMessage', [S::class, 'sendMessage'])->middleware('throttle:forms');

Route::get('/Reservation', [S::class, 'reservation']);
Route::post('/Reservation/CreateReservation', [S::class, 'createReservation'])->middleware('throttle:forms');
Route::get('/Reservation/Slots', [S::class, 'slots']);
Route::get('/Reservation/Lookup', [S::class, 'lookup'])->middleware('throttle:lookup');
Route::get('/Reservation/Status/{id?}', [S::class, 'status'])->middleware('throttle:lookup');

Route::get('/Assistant', [S::class, 'assistant']);
Route::get('/Call', [S::class, 'call']);
Route::get('/Chat', [S::class, 'chat'])->middleware('auth.de');
Route::get('/My', [S::class, 'my']);
Route::get('/track', [S::class, 'track']);
Route::get('/warranty', [S::class, 'warranty']);
Route::get('/reel', [S::class, 'reel']);

Route::get('/Language/Set', [S::class, 'setLanguage']);
Route::get('/Language/Js', [S::class, 'languageJs']);
Route::get('/Error/{code?}', [ErrorController::class, 'status']);

// files saved under storage/app/uploads (on the server public/uploads is a symlink, this is the fallback)
Route::get('/uploads/{path}', function (string $path) {
    $p = storage_path('app/uploads/' . $path);
    if (str_contains($path, '..') || !is_file($p)) abort(404);
    $h = ['Cache-Control' => 'public, max-age=2592000', 'X-Content-Type-Options' => 'nosniff'];
    // chat files are user content: never run as a page
    if (str_starts_with($path, 'chat/')) $h['Content-Security-Policy'] = "default-src 'none'; img-src 'self'; media-src 'self'; sandbox";
    return response()->file($p, $h);
})->where('path', '.*');

// SignalR replacement (public/js/signalr-poll.js)
Route::post('/hub/{hub}/connect', [HubController::class, 'connect'])->middleware('throttle:hub-connect');
Route::get('/hub/{hub}/poll', [HubController::class, 'poll']);
Route::post('/hub/{hub}/invoke', [HubController::class, 'invoke'])->middleware('throttle:hub-invoke');
Route::post('/hub/{hub}/disconnect', [HubController::class, 'disconnect']);

// ================= ACCOUNT =================
Route::prefix('Account')->group(function () {
    Route::middleware('throttle.auth')->group(function () {
        Route::match(['get', 'post'], '/Login', [A::class, 'login']);
        Route::match(['get', 'post'], '/Register', [A::class, 'register']);
        Route::match(['get', 'post'], '/ForgotPassword', [A::class, 'forgotPassword']);
        Route::match(['get', 'post'], '/ResetPassword', [A::class, 'resetPassword']);
    });
    Route::post('/Logout', [A::class, 'logout']);
    Route::get('/VerifyEmail', [A::class, 'verifyEmail']);
    Route::get('/ConfirmEmail', [A::class, 'confirmEmail']);
    Route::get('/ConfirmEmailChange', [A::class, 'confirmEmailChange']);
    Route::middleware('auth.de')->group(function () {
        Route::get('/Profile', [A::class, 'profile']);
        Route::post('/UpdateProfile', [A::class, 'updateProfile']);
        Route::post('/ChangeEmail', [A::class, 'changeEmail']);
        Route::post('/ChangePassword', [A::class, 'changePassword']);
        Route::post('/UploadAvatar', [A::class, 'uploadAvatar'])->middleware('throttle:upload');
        Route::post('/RemoveAvatar', [A::class, 'removeAvatar']);
    });
});

// health check for tools/deploy.sh (also confirms the database opens)
Route::get('/health', function () {
    \Illuminate\Support\Facades\DB::table('AspNetUsers')->limit(1)->count();
    return response()->json(['status' => 'ok']);
});

// search engines
Route::get('/robots.txt', fn () => response(\App\Support\Seo::robots(), 200, ['Content-Type' => 'text/plain; charset=utf-8']));
Route::get('/sitemap.xml', fn () => response(\App\Support\Seo::sitemap(), 200, ['Content-Type' => 'application/xml; charset=utf-8']));
Route::get('/indexnow.txt', fn () => config('services.indexnow') ? response(config('services.indexnow'), 200, ['Content-Type' => 'text/plain']) : abort(404));
