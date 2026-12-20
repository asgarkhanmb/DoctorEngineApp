<?php
namespace App\Http\Controllers\Api;

use App\Services\WarrantyCards as WC;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WarrantyCardsController extends ApiBase
{
    private function site(): string { return rtrim(config('app.url') ?: 'https://doctorengine.az', '/'); }
    private function items(object $w): array { return DB::table('WarrantyItems')->where('WarrantyId', $w->Id)->get()->all(); }

    public function mine()
    {
        $me = $this->me();
        $list = DB::table('Warranties')->where('UserName', $me)->where('SoftDeleted', 0)->orderByDesc('Id')->get();
        return $this->json($list->map(function ($w) use ($me) { WC::ensureCode($w); return WC::toCard($w, $this->items($w), $me, $this->site()); })->values());
    }

    private function byCode(?string $code): ?object
    {
        $c = WC::normalize($code);
        return $c === null ? null : DB::table('Warranties')->where('Code', $c)->where('SoftDeleted', 0)->first();
    }

    public function get($code)
    {
        $w = $this->byCode($code);
        if (!$w) return $this->fail(404, $this->t('Zəmanət tapılmadı.'));
        return $this->json(WC::toCard($w, $this->items($w), $this->me(), $this->site()));
    }

    public function claim(Request $r)
    {
        $w = $this->byCode($r->input('code'));
        if (!$w) return $this->fail(404, $this->t('Zəmanət tapılmadı.'));
        $me = $this->me();
        if ($w->UserName !== null && strcasecmp($w->UserName, $me) !== 0) return $this->fail(409, $this->t('Bu zəmanət artıq başqa hesaba bağlıdır.'));
        DB::table('Warranties')->where('Id', $w->Id)->update(['UserName' => $me]);
        $w->UserName = $me;
        return $this->json(WC::toCard($w, $this->items($w), $me, $this->site()));
    }

    public function qr($code)
    {
        $c = WC::normalize($code);
        if ($c === null) abort(404);
        $svg = (new \chillerlan\QRCode\QRCode(new \chillerlan\QRCode\QROptions(['outputType' => 'svg', 'outputBase64' => false, 'eccLevel' => \chillerlan\QRCode\Common\EccLevel::M])))
            ->render(WC::qrText($this->site(), $c));
        return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'public, max-age=86400']);
    }

    /** Was a PDF (Rotativa): now the printable page (browser "Save as PDF"). */
    public function pdf($code)
    {
        $w = $this->byCode($code);
        if (!$w) return $this->fail(404, $this->t('Zəmanət tapılmadı.'));
        $w->Items = $this->items($w);
        return \App\Support\WarrantyPdf::response($w);
    }
}
