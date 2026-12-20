<?php
namespace App\Http\Controllers;

use Illuminate\Support\MessageBag;

abstract class Controller
{
    /** JSON like ASP.NET (UTF-8 text, no escaped slashes). */
    protected function json($data, int $status = 200, array $headers = [])
    {
        return response()->json($data, $status, $headers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** { error } with a status (BadRequest / NotFound / Forbid with a message). */
    protected function error(string $message, int $status = 400)
    {
        return $this->json(['error' => $message], $status);
    }

    /** Back to the form with ModelState errors (key "_" = summary) and the old input (files and passwords are not kept). */
    protected function invalid(array|MessageBag $errors, ?string $to = null, array $except = [])
    {
        $bag = $errors instanceof MessageBag ? $errors : new MessageBag($errors);
        $r = $to ? redirect($to) : back();
        $old = array_diff_key(request()->except(array_merge(['__RequestVerificationToken', '_token'], $except)), request()->allFiles());
        foreach (array_keys($old) as $k) if (stripos($k, 'password') !== false) unset($old[$k]);
        return $r->withErrors($bag)->withInput($old);
    }

    /** Integer route / query value (C# int binding: invalid → 0). */
    protected function int($v): int
    {
        return is_numeric($v) ? (int)$v : 0;
    }

    protected function bool($v): bool
    {
        return filter_var($v, FILTER_VALIDATE_BOOLEAN);
    }
}
