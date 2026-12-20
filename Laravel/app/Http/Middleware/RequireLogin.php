<?php
namespace App\Http\Middleware;

use App\Support\Me;
use Closure;
use Illuminate\Http\Request;

/** [Authorize]: pages → /Account/Login?ReturnUrl=..., API / AJAX → 401 JSON. */
class RequireLogin
{
    public function handle(Request $request, Closure $next)
    {
        if (Me::check()) return $next($request);
        if (\App\Http\Controllers\ErrorController::wantsJson($request)) {
            return response()->json(['error' => \App\Support\L::t('Daxil olmaq lazımdır'), 'code' => 401], 401);
        }
        return redirect('/Account/Login?ReturnUrl=' . rawurlencode($request->getRequestUri()));
    }
}
