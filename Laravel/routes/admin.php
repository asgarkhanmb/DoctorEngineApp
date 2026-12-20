<?php

use App\Http\Controllers\Admin\AdminRouter;
use Illuminate\Support\Facades\Route;

// Admin area (Areas/Admin): role "Admin" only
Route::prefix('Admin')->middleware(['auth.de', 'admin', \App\Http\Middleware\AdminFlash::class])->group(function () {
    Route::get('/', fn () => redirect('/Admin/Dashboard'));
    Route::match(['get', 'post'], '/{c}/{a?}/{id?}', AdminRouter::class);
});
