<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** After a successful admin POST that redirects, sets a default success toast (port of AdminFlashFilter). */
class AdminFlash
{
    public function handle(Request $request, Closure $next)
    {
        $res = $next($request);
        if (!$request->isMethod('post') || !$res instanceof RedirectResponse) return $res;
        $s = $request->session();
        $new = $s->get('_flash.new', []);
        if (in_array('errors', $new, true) || in_array('Success', $new, true) || in_array('Error', $new, true)) return $res;
        $s->flash('Success', match ($request->attributes->get('admin.action')) {
            'Create' => 'Uğurla əlavə olundu.',
            'Edit', 'Update', 'Index' => 'Dəyişikliklər yadda saxlanıldı.',
            'Delete', 'DeleteConfirmed' => 'Uğurla silindi.',
            'Confirm' => 'Rezervasiya təsdiqləndi.',
            'Reject' => 'Rezervasiya rədd edildi.',
            'AddRole' => 'Rol əlavə olundu.',
            'RemoveRole' => 'Rol silindi.',
            default => 'Əməliyyat uğurla yerinə yetirildi.',
        });
        return $res;
    }
}
