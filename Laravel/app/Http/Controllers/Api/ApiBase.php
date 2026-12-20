<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\L;
use App\Support\Me;

/** /api/v1 (site side, cookie auth): ApiError { error, code } and 204 No Content like the ASP.NET API. */
abstract class ApiBase extends Controller
{
    protected function me(): ?string { return Me::name(); }
    protected function fail(int $code, string $message) { return $this->json(['error' => $message, 'code' => $code], $code); }
    protected function noContent() { return response()->noContent(); }
    protected function t(string $s, ...$a): string { return L::t($s, ...$a); }
    /** System.Text.Json DateTime: "yyyy-MM-ddTHH:mm:ss" */
    protected static function iso(?string $d): ?string { return $d === null ? null : str_replace(' ', 'T', substr($d, 0, 19)); }
}
