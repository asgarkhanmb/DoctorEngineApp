<?php

use App\Http\Controllers\ChatApiController as C;
use Illuminate\Support\Facades\Route;

Route::prefix('api/chat')->middleware('auth.de')->group(function () {
    Route::get('messages', [C::class, 'messages']);
    Route::get('conversations', [C::class, 'conversations']);
    Route::get('search', [C::class, 'search']);
    Route::get('unread', [C::class, 'unread']);
    Route::post('read', [C::class, 'read']);
    Route::post('delivered', [C::class, 'delivered']);
    Route::post('send', [C::class, 'send'])->middleware('throttle:write');
    Route::post('edit', [C::class, 'edit'])->middleware('throttle:write');
    Route::post('delete/{id}', [C::class, 'delete'])->whereNumber('id');
    Route::post('react', [C::class, 'react']);
    Route::post('clear', [C::class, 'clear']);
    Route::get('users', [C::class, 'users']);
    Route::get('people', [C::class, 'people']);
    Route::post('direct', [C::class, 'direct'])->middleware('throttle:write');
    Route::get('groups/{id}', [C::class, 'group'])->whereNumber('id');
    Route::post('groups', [C::class, 'createGroup'])->middleware('throttle:write');
    Route::post('groups/{id}', [C::class, 'updateGroup'])->whereNumber('id');
    Route::post('groups/{id}/remove', [C::class, 'removeMember'])->whereNumber('id');
    Route::post('groups/{id}/delete', [C::class, 'deleteGroup'])->whereNumber('id');
    Route::get('profile', [C::class, 'profile']);
    Route::post('profile', [C::class, 'saveProfile']);
    Route::post('profile/avatar', [C::class, 'uploadAvatar'])->middleware('throttle:upload');
    Route::post('profile/avatar/delete', [C::class, 'removeAvatar']);
    Route::get('contact', [C::class, 'contact']);
    Route::get('media', [C::class, 'media']);
    Route::post('broadcast', [C::class, 'broadcast'])->middleware('throttle:write');
    Route::post('push/subscribe', [C::class, 'pushSubscribe']);
    Route::post('push/unsubscribe', [C::class, 'pushUnsubscribe']);
});

Route::post('api/ai/chat', [\App\Http\Controllers\AiController::class, 'chat'])->middleware('throttle:write');

// ================= /api/v1 (site side; the mobile apps use Server/Api) =================
use App\Http\Controllers\Api\GarageController as Gar;
use App\Http\Controllers\Api\NotificationsController as Nt;
use App\Http\Controllers\Api\ReelsController as Rl;
use App\Http\Controllers\Api\RepairsController as Rp;
use App\Http\Controllers\Api\ReviewsController as Rv;
use App\Http\Controllers\Api\WarrantyCardsController as Wc;

Route::prefix('api/v1')->group(function () {
    Route::middleware('auth.de')->group(function () {
        Route::get('garage', [Gar::class, 'list']);
        Route::post('garage', [Gar::class, 'create']);
        Route::get('garage/{id}', [Gar::class, 'get'])->whereNumber('id');
        Route::put('garage/{id}', [Gar::class, 'update'])->whereNumber('id');
        Route::put('garage/{id}/mileage', [Gar::class, 'mileage'])->whereNumber('id');
        Route::delete('garage/{id}', [Gar::class, 'delete'])->whereNumber('id');
        Route::post('garage/{id}/records', [Gar::class, 'addRecord'])->whereNumber('id')->middleware('throttle:upload');
        Route::put('garage/records/{recordId}', [Gar::class, 'updateRecord'])->whereNumber('recordId');
        Route::delete('garage/records/{recordId}', [Gar::class, 'deleteRecord'])->whereNumber('recordId');

        Route::get('notifications', [Nt::class, 'list']);
        Route::get('notifications/unread-count', [Nt::class, 'unreadCount']);
        Route::post('notifications/read-all', [Nt::class, 'readAll']);
        Route::post('notifications/{id}/read', [Nt::class, 'read'])->whereNumber('id');
        Route::delete('notifications/{id}', [Nt::class, 'delete'])->whereNumber('id');
        Route::delete('notifications', [Nt::class, 'deleteAll']);

        Route::get('warranty-cards/mine', [Wc::class, 'mine']);
        Route::post('warranty-cards/claim', [Wc::class, 'claim'])->middleware('throttle:lookup');

        Route::get('reservations/mine', [Rp::class, 'mine']);
        Route::get('reservations/mine/{id}', [Rp::class, 'mineOne'])->whereNumber('id');
        Route::post('reservations/mine/claim', [Rp::class, 'claim']);

        Route::get('reviews/mine', [Rv::class, 'mine']);
        Route::post('reviews', [Rv::class, 'create'])->middleware('throttle:write');

        Route::post('reels/{id}/like', [Rl::class, 'like'])->whereNumber('id');
        Route::post('reels/{id}/comments', [Rl::class, 'addComment'])->whereNumber('id')->middleware('throttle:write');
        Route::put('reels/comments/{commentId}', [Rl::class, 'editComment'])->whereNumber('commentId');
        Route::delete('reels/comments/{commentId}', [Rl::class, 'deleteComment'])->whereNumber('commentId');
        Route::post('reels/comments/{commentId}/like', [Rl::class, 'likeComment'])->whereNumber('commentId');
        Route::post('reels/{id}/save', [Rl::class, 'save'])->whereNumber('id');
        Route::get('reels/saved', [Rl::class, 'saved']);
    });
    Route::middleware(['auth.de', 'admin'])->group(function () {
        Route::get('admin/reservations/{id}', [Rp::class, 'detail'])->whereNumber('id');
        Route::post('admin/reservations/{id}/stage', [Rp::class, 'addStage'])->whereNumber('id');
        Route::get('admin/scan', [Rp::class, 'scan']);
        Route::get('reviews/admin', [Rv::class, 'adminList']);
        Route::post('reviews/{id}/approve', [Rv::class, 'approve'])->whereNumber('id');
        Route::post('reviews/{id}/reject', [Rv::class, 'reject'])->whereNumber('id');
        Route::delete('reviews/{id}', [Rv::class, 'delete'])->whereNumber('id');
        Route::post('reels', [Rl::class, 'create']);
        Route::put('reels/{id}', [Rl::class, 'update'])->whereNumber('id');
        Route::delete('reels/{id}', [Rl::class, 'delete'])->whereNumber('id');
    });
    Route::get('warranty-cards/{code}', [Wc::class, 'get'])->middleware('throttle:lookup');
    Route::get('warranty-cards/{code}/qr', [Wc::class, 'qr']);
    Route::get('warranty-cards/{code}/pdf', [Wc::class, 'pdf'])->middleware('throttle:lookup');
    Route::get('reservations/track/{code}', [Rp::class, 'track'])->middleware('throttle:lookup');
    Route::get('reviews', [Rv::class, 'list']);
    Route::get('reels', [Rl::class, 'feed']);
    Route::get('reels/tags', [Rl::class, 'tags']);
    Route::get('reels/{id}', [Rl::class, 'get'])->whereNumber('id');
    Route::post('reels/{id}/view', [Rl::class, 'view'])->whereNumber('id');
});
