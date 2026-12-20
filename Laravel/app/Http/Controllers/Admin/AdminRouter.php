<?php
namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;

/** Conventional MVC routing for the admin area: /Admin/{Controller}/{Action}/{id?}; POST goes to "{action}Post" when it exists. */
class AdminRouter
{
    private const CONTROLLERS = ['dashboard' => 'Dashboard', 'about' => 'About', 'category' => 'Category', 'contact' => 'Contact',
        'contactmessage' => 'ContactMessage', 'contactphone' => 'ContactPhone', 'inform' => 'Inform', 'map' => 'Map',
        'reservation' => 'Reservation', 'service' => 'Service', 'sitesetting' => 'SiteSetting', 'slider' => 'Slider',
        'subservice' => 'SubService', 'technician' => 'Technician', 'user' => 'User', 'warranty' => 'Warranty', 'whatsapp' => 'WhatsApp'];

    public function __invoke(Request $request, string $c, ?string $a = null, ?string $id = null)
    {
        $name = self::CONTROLLERS[strtolower($c)] ?? null;
        if (!$name) abort(404);
        $class = __NAMESPACE__ . '\\' . $name . 'Controller';
        if (!class_exists($class)) abort(404);
        $ctrl = app($class);
        $action = lcfirst($a ?: 'Index');
        if (!preg_match('/^[a-zA-Z]+$/', $action)) abort(404);
        $method = $request->isMethod('post') && method_exists($ctrl, $action . 'Post') ? $action . 'Post' : ($request->isMethod('get') ? $action : null);
        if ($method === null && $request->isMethod('post') && in_array($action, $ctrl->postOnly ?? [], true)) $method = $action;
        if ($method === null || !method_exists($ctrl, $method) || str_starts_with($method, '__')) abort($request->isMethod('post') ? 405 : 404);
        $request->attributes->set('admin.action', ucfirst($action));
        return app()->call([$ctrl, $method], ['id' => $id ?? $request->input('id')]);
    }
}
