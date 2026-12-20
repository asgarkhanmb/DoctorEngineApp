<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/** Shared helpers for the admin area (port of the Areas/Admin controllers). */
abstract class AdminBase extends Controller
{
    protected function page(string $view, $model = null, array $extra = [])
    {
        return response()->view('admin.' . $view, ['Model' => $model] + $extra);
    }

    /** Request data as an object (re-shown on validation errors). */
    protected function input(Request $r, array $keys): object
    {
        $o = new \stdClass();
        foreach ($keys as $k) $o->$k = is_string($r->input($k)) ? $r->input($k) : $r->input($k);
        return $o;
    }

    protected function trim(?string $v): string { return trim((string)$v); }

    /** [Required] / [StringLength] / [Url] style checks; returns the error list. */
    protected function check(array $rules, Request $r): array
    {
        $err = [];
        foreach ($rules as $field => $checks) {
            $v = $r->input($field);
            $s = is_string($v) ? trim($v) : $v;
            foreach ($checks as $c => $msg) {
                $fail = false;
                if ($c === 'required') $fail = $s === null || $s === '' || $s === [];
                elseif (str_starts_with($c, 'max:')) $fail = is_string($v) && mb_strlen($v) > (int)substr($c, 4);
                elseif (str_starts_with($c, 'min:')) $fail = is_string($v) && $v !== '' && mb_strlen($v) < (int)substr($c, 4);
                elseif ($c === 'url') $fail = is_string($s) && $s !== '' && !preg_match('#^https?://[^\s]+$#i', $s);
                elseif ($c === 'email') $fail = is_string($s) && $s !== '' && !filter_var($s, FILTER_VALIDATE_EMAIL);
                elseif (str_starts_with($c, 'regex:')) $fail = is_string($s) && $s !== '' && !preg_match(substr($c, 6), $s);
                elseif (str_starts_with($c, 'range:')) { [$a, $b] = explode(',', substr($c, 6)); $fail = !is_numeric($s) || $s < $a || $s > $b; }
                if ($fail) { $err[$field] ??= $msg; break; }
            }
        }
        return $err;
    }

    /** [AllowedUpload] on an optional file. */
    protected function file(Request $r, string $field, string $kind, array &$err): ?UploadedFile
    {
        $f = $r->file($field);
        if (!$f) return null;
        if ($e = Upload::error($f, $kind)) { $err[$field] ??= $e; return null; }
        return $f;
    }

    protected function toIndex(string $ctrl) { return redirect('/Admin/' . $ctrl); }

    protected function localUrl(?string $u): bool
    {
        return \App\Http\Controllers\SiteController::isLocalUrl($u);
    }
}
