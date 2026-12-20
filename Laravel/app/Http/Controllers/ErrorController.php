<?php
namespace App\Http\Controllers;

use App\Support\L;
use App\Support\Me;
use App\Support\Site;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Every error page (port of ErrorController + ErrorPages): pages get the friendly HTML page,
 * /api, hubs and AJAX get { error, code }. The page does not use the DB (works when the DB is down).
 */
class ErrorController extends Controller
{
    public static function info(int $code): array
    {
        $t = fn ($s) => L::t($s);
        return match (true) {
            $code === 400 => [$t('Sorğu düzgün deyil'), 'fa-solid fa-circle-question', $t('Göndərilən məlumat başa düşülmədi. Səhifəni yeniləyib yenidən cəhd edin.'), false, false],
            $code === 401 => [$t('Daxil olmaq lazımdır'), 'fa-solid fa-user-lock', $t('Bu səhifəyə baxmaq üçün hesabınıza daxil olun.'), false, true],
            $code === 403 => [$t('Giriş qadağandır'), 'fa-solid fa-lock', $t('Bu bölməyə daxil olmaq üçün icazəniz yoxdur.'), false, true],
            $code === 404 => [$t('Səhifə tapılmadı'), 'fa-solid fa-map-signs', $t('Axtardığınız səhifə mövcud deyil, silinib və ya ünvanı dəyişib.'), false, false],
            $code === 405 => [$t('Əməliyyata icazə yoxdur'), 'fa-solid fa-ban', $t('Bu ünvan belə sorğunu qəbul etmir.'), false, false],
            $code === 408 => [$t('Sorğunun vaxtı bitdi'), 'fa-solid fa-hourglass-end', $t('Server cavabı gecikdi. İnternet bağlantınızı yoxlayıb yenidən cəhd edin.'), true, false],
            $code === 413 => [$t('Fayl çox böyükdür'), 'fa-solid fa-file-circle-exclamation', $t('Göndərdiyiniz fayl icazə verilən həcmdən böyükdür. Daha kiçik fayl seçin.'), false, false],
            $code === 419 => [$t('Səhifənin vaxtı bitib'), 'fa-solid fa-hourglass-end', $t('Səhifə çox uzun müddət açıq qalıb. Səhifəni yeniləyib yenidən cəhd edin.'), true, false],
            $code === 429 => [$t('Çox sayda sorğu'), 'fa-solid fa-gauge-high', $t('Qısa müddətdə çox sorğu göndərildi. Bir neçə saniyə gözləyib yenidən cəhd edin.'), true, false],
            $code === 503 => [$t('Texniki işlər aparılır'), 'fa-solid fa-screwdriver-wrench', $t('Sayt müvəqqəti olaraq əlçatan deyil. Tezliklə qayıdacağıq.'), true, false],
            $code >= 500 => [$t('Serverdə xəta baş verdi'), 'fa-solid fa-server', $t('Gözlənilməz xəta baş verdi. Artıq məlumatlıyıq — bir azdan yenidən cəhd edin.'), true, false],
            default => [$t('Xəta baş verdi'), 'fa-solid fa-triangle-exclamation', $t('Sorğu yerinə yetirilmədi. Yenidən cəhd edin.'), true, false],
        };
    }

    public static function wantsJson(Request $r): bool
    {
        $path = '/' . ltrim($r->path(), '/');
        if (str_starts_with($path, '/api') || str_starts_with($path, '/hub/')) return true;
        if ($r->header('X-Requested-With') === 'XMLHttpRequest') return true;
        $accept = (string)$r->header('Accept');
        return str_contains($accept, 'application/json') && !str_contains($accept, 'text/html');
    }

    /** Uncaught exception / HTTP error → page or JSON. null = let Laravel handle it (validation, redirects). */
    public static function render(\Throwable $e, Request $r)
    {
        if ($e instanceof \Illuminate\Validation\ValidationException || $e instanceof \Illuminate\Http\Exceptions\HttpResponseException) return null;
        if ($e instanceof \Illuminate\Session\TokenMismatchException) $code = 419;
        elseif ($e instanceof \Illuminate\Http\Exceptions\PostTooLargeException) $code = 413;
        elseif ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) $code = 404;
        elseif ($e instanceof HttpExceptionInterface) $code = $e->getStatusCode();
        else {
            if (config('app.debug') && !self::wantsJson($r)) return null;   // developer page
            report($e);
            $code = 500;
        }
        // Admin panel: no error page — red toast and back (port of AdminExceptionFilter)
        if ($code >= 500 && str_starts_with('/' . ltrim($r->path(), '/'), '/Admin') && !self::wantsJson($r)
            && !($r->isMethod('GET') && preg_match('#^Admin(/Dashboard)?(/Index)?$#i', trim($r->path(), '/')))) {
            $msg = $e instanceof \App\Support\UserError ? $e->getMessage()
                : ($e instanceof \Illuminate\Database\QueryException
                    ? 'Əməliyyat yerinə yetirilmədi: bu element başqa məlumatlarla əlaqəlidir (məs. ona bağlı xidmət və ya rezervasiya var).'
                    : 'Gözlənilməz xəta baş verdi. Yenidən cəhd edin; problem davam edərsə, administratora bildirin.');
            $back = url()->previous();
            $same = $back && parse_url($back, PHP_URL_HOST) === $r->getHost() && parse_url($back, PHP_URL_PATH) !== '/' . $r->path();
            return redirect($same ? $back : '/Admin')->with('Error', $msg);
        }
        return self::page($code, $r);
    }

    public static function page(int $code, Request $r)
    {
        [$title, $icon, $message, $canRetry, $showLogin] = self::info($code);
        $requestId = substr(bin2hex(random_bytes(8)), 0, 16);
        if (self::wantsJson($r)) {
            return response()->json(['error' => $message, 'code' => $code, 'requestId' => $requestId], $code, [], JSON_UNESCAPED_UNICODE);
        }
        $loginUrl = null;
        try { if ($showLogin && !Me::check()) $loginUrl = '/Account/Login?returnUrl=' . rawurlencode($r->getRequestUri()); } catch (\Throwable) { $loginUrl = '/Account/Login'; }
        try { $siteName = Site::name(); } catch (\Throwable) { $siteName = 'DoctorEngine.az'; }
        return response()->view('error.status', compact('code', 'title', 'icon', 'message', 'canRetry', 'loginUrl', 'siteName', 'requestId'), $code)
            ->header('Cache-Control', 'no-store');
    }

    /** /Error/{code} (old links). */
    public function status(Request $r, int $code)
    {
        if ($code < 400 || $code > 599) $code = 404;
        return self::page($code, $r);
    }
}
