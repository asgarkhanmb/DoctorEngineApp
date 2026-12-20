<?php
namespace App\Http\Middleware;

use App\Support\Me;
use Closure;
use Illuminate\Http\Request;

/** [Authorize(Roles = "Admin")]: not signed in → login (pages) / 401; signed in without the role → login page / 403. */
class RequireAdmin
{
    public function handle(Request $request, Closure $next)
    {
        if (Me::isAdmin()) return $next($request);
        $json = \App\Http\Controllers\ErrorController::wantsJson($request);
        if (!Me::check()) {
            if ($json) return response()->json(['error' => \App\Support\L::t('Daxil olmaq lazımdır'), 'code' => 401], 401);
            return redirect('/Account/Login?ReturnUrl=' . rawurlencode($request->getRequestUri()));
        }
        if ($json) return response()->json(['error' => \App\Support\L::t('Bu bölməyə daxil olmaq üçün icazəniz yoxdur.'), 'code' => 403], 403);
        return redirect('/Account/Login?ReturnUrl=' . rawurlencode($request->getRequestUri()));
    }
}
