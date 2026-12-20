<?php
namespace App\Http\Controllers;

use App\Support\Ai;
use App\Support\AiError;
use App\Support\L;
use Illuminate\Http\Request;

/** POST /api/ai/chat — { messages: [{role, content}] } → text/plain answer (X-AI-Remaining / X-AI-Limit headers). */
class AiController extends Controller
{
    public function chat(Request $r)
    {
        if (!Ai::configured())
            return $this->json(['error' => L::t('AI köməkçi hələ ayarlanmayıb. Zəhmət olmasa ustalarımızla əlaqə saxlayın.')], 503);
        if (strlen($r->getContent()) > 64 * 1024) return $this->json(['error' => L::t('Sorğu çox böyükdür.')], 413);
        [$history, $err] = Ai::sanitize($r->input('messages', $r->input('Messages')));
        if (!$history) return $this->json(['error' => $err], 400);

        $limit = Ai::tryConsume($r);
        $q = Ai::quota($r);
        $h = ['X-AI-Remaining' => (string)$q['remaining'], 'X-AI-Limit' => (string)$q['limit']];
        if ($limit === 'daily') return $this->json(['error' => L::t('Bugünkü {0} sual limitiniz doldu. Sabah yenidən yazın və ya ustalarımızla əlaqə saxlayın.', $q['limit']), 'remaining' => 0], 429, $h);
        if ($limit === 'fast') return $this->json(['error' => L::t('Çox tez-tez yazırsınız. Bir dəqiqə gözləyib yenidən cəhd edin.'), 'remaining' => $q['remaining']], 429, $h);
        if ($limit === 'site') return $this->json(['error' => L::t('AI köməkçinin bugünkü ümumi limiti doldu. Sabah yenidən cəhd edin və ya ustalarımızla əlaqə saxlayın.'), 'remaining' => 0], 429, $h);

        try {
            $body = Ai::openStream($history);
        } catch (AiError $e) {
            Ai::refund($r);
            $h['X-AI-Remaining'] = (string)Ai::quota($r)['remaining'];
            return $this->json(['error' => $e->getMessage()], $e->status, $h);
        }
        $empty = L::t('Bağışlayın, cavab hazırlaya bilmədim. Sualı bir az fərqli yazmağa cəhd edin.');
        $cut = L::t("\n\n_(Cavab yarımçıq qaldı. Yenidən cəhd edin.)_");
        // the answer goes to the browser word by word (assistant.js reads the body as it arrives)
        return response()->stream(function () use ($body, $empty, $cut) {
            while (ob_get_level() > 0) ob_end_flush();
            $any = false;
            try {
                foreach (Ai::pieces($body) as $t) { echo $t; $any = true; flush(); }
            } catch (\Throwable $e) {
                logger()->warning('AI stream broke: ' . $e->getMessage());
                if ($any) echo $cut;
            }
            if (!$any) echo $empty;
            flush();
        }, 200, $h + ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'no-cache, no-store', 'X-Accel-Buffering' => 'no']);
    }
}
