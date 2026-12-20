<?php
namespace App\Http\Controllers;

use App\Services\ReservationService;
use App\Support\Ai;
use App\Support\L;
use App\Support\Me;
use App\Support\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/** Public pages: Home, About, Service, Contact, Reservation, Assistant, Chat, Call, My, Language. */
class SiteController extends Controller
{
    /** Categories with their sub services (oldest first), like the EF Include. */
    private function categories(): array
    {
        $cats = DB::table('ServiceCategories')->orderBy('Id')->get()->all();
        $subs = DB::table('SubServices')->orderBy('Id')->get()->groupBy('CategoryId');
        foreach ($cats as $c) $c->SubServices = ($subs[$c->Id] ?? collect())->values()->all();
        return $cats;
    }

    /** Category → booking service with the same name (ServiceGridVM.MapReservationIds). */
    private function reserveIds(array $categories, $services): array
    {
        $map = [];
        foreach ($categories as $c) {
            foreach ($services as $s) {
                if (mb_strtolower(trim((string)$s->Name)) === mb_strtolower(trim((string)$c->Name))) { $map[$c->Id] = $s->Id; break; }
            }
        }
        return $map;
    }

    private function informs() { return DB::table('Informs')->orderBy('Id')->get(); }

    public function home()
    {
        $categories = $this->categories();
        $services = DB::table('Services')->orderBy('Id')->get(['Id', 'Name']);
        return view('pages.home', [
            'informs' => $this->informs(),
            'about' => DB::table('Abouts')->orderByDesc('CreatedDate')->first(),
            'categories' => $categories,
            'services' => $services,
            'reserveIds' => $this->reserveIds($categories, $services),
            'technicians' => DB::table('Technicians')->where('IsDeleted', 0)->orderBy('Id')->get(),
        ]);
    }

    public function about()
    {
        return view('pages.about', [
            'about' => DB::table('Abouts')->orderByDesc('CreatedDate')->first(),
            'informs' => $this->informs(),
            'technicians' => DB::table('Technicians')->where('IsDeleted', 0)->orderByDesc('Id')->get(),
            'contact' => Site::contact(),
        ]);
    }

    public function service()
    {
        $categories = $this->categories();
        $services = DB::table('Services')->orderBy('Id')->get(['Id', 'Name']);
        return view('pages.service', ['categories' => $categories, 'reserveIds' => $this->reserveIds($categories, $services)]);
    }

    public function contact()
    {
        return view('pages.contact', ['contact' => Site::contact(), 'map' => DB::table('Maps')->orderBy('Id')->first()]);
    }

    public function sendMessage(Request $r)
    {
        $v = Validator::make($r->all(), [
            'Message_FullName' => 'required', 'Message_Email' => 'required|email', 'Message_Subject' => 'required', 'Message_Message' => 'required',
        ], [
            'Message_FullName.required' => L::t('Ad boş ola bilməz'),
            'Message_Email.required' => L::t('Email boş ola bilməz'),
            'Message_Email.email' => L::t('Email düzgün deyil'),
            'Message_Subject.required' => L::t('Mövzu boş ola bilməz'),
            'Message_Message.required' => L::t('Mesaj boş ola bilməz'),
        ]);
        if ($v->fails()) return $this->invalid($v->errors(), '/Contact#contact-form');
        DB::table('ContactMessages')->insert([
            'FullName' => trim($r->input('Message_FullName')), 'Email' => trim($r->input('Message_Email')),
            'Subject' => trim($r->input('Message_Subject')), 'Message' => trim($r->input('Message_Message')),
            'SoftDeleted' => 0, 'CreatedDate' => now_az(),
        ]);
        return redirect('/Contact#contact-form')->with('SuccessMessage', L::t('Mesajınız uğurla göndərildi. Tezliklə sizinlə əlaqə saxlanılacaq.'));
    }

    // ================= RESERVATION =================

    public function reservation(Request $r)
    {
        $services = DB::table('Services')->orderBy('Id')->get(['Id', 'Name']);
        $sid = (int)$r->query('serviceId');
        return view('pages.reservation', [
            'informs' => $this->informs(),
            'services' => $services,
            'serviceId' => $sid > 0 && $services->contains('Id', $sid) ? $sid : 0,
            'contactPhone' => DB::table('ContactPhones')->orderByDesc('Id')->first(),
        ]);
    }

    /** POST /Reservation/CreateReservation and /Home/CreateReservation — JSON { success, message, trackingCode } */
    public function createReservation(Request $r)
    {
        // the form posts "Reservation.X" (PHP turns the dot into "_"); the old flat names are accepted too
        $in = fn ($k) => $r->input('Reservation_' . $k, $r->input($k));
        $m = ['FullName' => $in('FullName'), 'Phone' => $in('Phone'), 'WhatsApp' => $in('WhatsApp'), 'ServiceId' => $in('ServiceId'),
            'DateTime' => $in('DateTime'), 'Note' => $in('Note'), 'VehicleId' => $in('VehicleId')];
        $phoneRe = '/^\+?[0-9\s\-()]{7,20}$/';
        $err = null;
        if (trim((string)$m['FullName']) === '') $err = L::t('Ad Soyad tələb olunur');
        elseif (mb_strlen((string)$m['FullName']) > 100) $err = L::t('Məlumatları düzgün doldurun!');
        elseif (trim((string)$m['Phone']) === '') $err = L::t('Telefon tələb olunur');
        elseif (!preg_match($phoneRe, (string)$m['Phone'])) $err = L::t('Telefon nömrəsi düzgün deyil');
        elseif (trim((string)$m['WhatsApp']) === '') $err = L::t('WhatsApp nömrəsi tələb olunur');
        elseif (!preg_match($phoneRe, (string)$m['WhatsApp'])) $err = L::t('WhatsApp nömrəsi düzgün deyil');
        elseif ((int)$m['ServiceId'] < 1) $err = L::t('Xidmət seçin');
        elseif (mb_strlen((string)$m['Note']) > 1000) $err = L::t('Məlumatları düzgün doldurun!');
        elseif (trim((string)$m['DateTime']) === '' || strtotime((string)$m['DateTime']) === false) $err = L::t('Məlumatları düzgün doldurun!');
        if ($err) return $this->json(['success' => false, 'message' => $err]);
        try {
            return $this->json(ReservationService::tryCreate($m));
        } catch (\Throwable $e) {
            report($e);
            return $this->json(['success' => false, 'message' => L::t('Xəta baş verdi. Yenidən cəhd edin.')]);
        }
    }

    public function slots(Request $r)
    {
        $sid = (int)$r->query('serviceId');
        $date = (string)$r->query('date');
        if ($sid <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}/', $date)) return $this->json([]);
        return $this->json(ReservationService::slots($sid, $date));
    }

    public function lookup(Request $r)
    {
        $codes = $r->query('codes', []);
        return $this->json(ReservationService::lookup(is_array($codes) ? $codes : [$codes]));
    }

    public function status(?string $id = null)
    {
        $item = ReservationService::lookup([$id ?? ''])[0] ?? null;
        if (!$item) abort(404);
        return view('pages.reservation-status', ['item' => $item]);
    }

    // ================= OTHER PAGES =================

    public function assistant(Request $r)
    {
        return view('pages.assistant', ['configured' => Ai::configured(), 'quota' => Ai::quota($r)]);
    }

    public function chat() { return view('pages.chat'); }

    public function call(Request $r)
    {
        return response()->view('pages.call', ['ice' => self::iceServers()])->header('Cache-Control', 'no-store');
    }

    /**
     * WebRTC ICE servers. STUN alone only works when at least one side has a direct path (often not on
     * mobile data / CGNAT) — then a TURN relay is needed. Sources, first match wins:
     *   CALL_ICE_SERVERS   JSON array (full control)
     *   CF_TURN_KEY_ID + CF_TURN_API_TOKEN   Cloudflare Realtime TURN (short-lived credentials, cached 12 h)
     *   TURN_URLS (comma separated) + TURN_USERNAME + TURN_CREDENTIAL   any static TURN server
     */
    public static function iceServers(): array
    {
        $stun = ['urls' => ['stun:stun.l.google.com:19302', 'stun:stun1.l.google.com:19302']];
        $ice = json_decode((string)config('services.call.ice_servers'), true);
        if (is_array($ice) && $ice) return $ice;

        $keyId = (string)config('services.call.cf_turn_key_id');
        $apiToken = (string)config('services.call.cf_turn_api_token');
        if ($keyId !== '' && $apiToken !== '') {
            $cf = \Illuminate\Support\Facades\Cache::get('cf-turn-ice');
            if (!$cf) {
                try {
                    $res = \Illuminate\Support\Facades\Http::timeout(6)->withToken($apiToken)
                        ->post("https://rtc.live.cloudflare.com/v1/turn/keys/{$keyId}/credentials/generate-ice-servers", ['ttl' => 86400]);
                    $list = $res->successful() ? $res->json('iceServers') : null;
                    if (is_array($list) && $list) {
                        // a single object or a list, depending on the API version
                        $cf = isset($list['urls']) ? [$list] : $list;
                        \Illuminate\Support\Facades\Cache::put('cf-turn-ice', $cf, 43200);
                    } else report(new \RuntimeException('Cloudflare TURN: HTTP ' . $res->status() . ' ' . mb_substr($res->body(), 0, 300)));
                } catch (\Throwable $e) { report($e); }
            }
            if ($cf) return array_merge([$stun], $cf);
        }

        $urls = array_values(array_filter(array_map('trim', explode(',', (string)config('services.call.turn_urls')))));
        if ($urls) return [$stun, ['urls' => $urls, 'username' => (string)config('services.call.turn_username'), 'credential' => (string)config('services.call.turn_credential')]];

        return [$stun];
    }

    public function my()
    {
        $map = DB::table('Maps')->orderBy('Id')->first();
        $c = Site::contact();
        $w = Site::whatsapp();
        $home = [
            'map' => $map ? ['address' => $map->Address, 'mapUrl' => $map->MapUrl] : null,
            'contact' => $c ? ['address' => $c->Address, 'phone' => $c->Phone, 'whatsApp' => $c->WhatsApp] : null,
            'whatsApp' => $w ? ['phoneNumber' => $w->PhoneNumber] : null,
        ];
        $u = Me::user();
        $me = $u ? ['userName' => $u->UserName, 'fullName' => $u->FullName, 'isAdmin' => Me::isAdmin()] : null;
        return view('pages.my', ['home' => $home, 'me' => $me]);
    }

    public function track(Request $r) { return redirect('/My#track/' . rawurlencode((string)$r->query('c', ''))); }
    public function warranty(Request $r) { return redirect('/My#warranty/' . rawurlencode((string)$r->query('c', ''))); }
    public function reel(Request $r)
    {
        $id = (int)$r->query('id');
        return redirect($id > 0 ? '/My#reel/' . $id : '/My#reels');
    }

    // ================= LANGUAGE =================

    public function setLanguage(Request $r)
    {
        $lang = (string)$r->query('lang');
        $resp = $this->localRedirect($r->query('returnUrl'));
        if (L::isSupported($lang)) {
            // not HttpOnly: offline.html reads it
            $resp->withCookie(cookie(L::COOKIE, $lang, 525600, '/', null, $r->isSecure(), false, false, 'lax'));
        }
        return $resp;
    }

    /** Only the site's own pages (open redirect protection). */
    public static function isLocalUrl(?string $u): bool
    {
        return is_string($u) && $u !== '' && $u[0] === '/' && !str_starts_with($u, '//') && !str_starts_with($u, '/\\');
    }

    private function localRedirect(?string $u)
    {
        return redirect(self::isLocalUrl($u) ? $u : '/');
    }

    /** window.DE_I18N + deT("azərbaycanca mətn", arg0, ...) — cached a year (the URL has a version). */
    public function languageJs(Request $r)
    {
        $lang = (string)$r->query('lang');
        if (!L::isSupported($lang)) $lang = L::DEFAULT;
        $json = json_encode((object)L::jsStrings($lang), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
        $js = "window.DE_LANG=\"$lang\";window.DE_I18N=$json;" .
            'window.deT=function(s){var a=arguments,t=(window.DE_I18N&&window.DE_I18N[s])||s;' .
            'return t.replace(/\{(\d+)\}/g,function(m,i){var v=a[+i+1];return v===undefined?m:v;});};';
        return response($js, 200, ['Content-Type' => 'text/javascript; charset=utf-8', 'Cache-Control' => 'public, max-age=31536000']);
    }
}
