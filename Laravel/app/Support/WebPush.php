<?php
namespace App\Support;

use App\Services\ChatService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Web Push (RFC 8291 aes128gcm + VAPID ES256) with openssl only — port of PushService (web part).
 * Keys: PUSH_PUBLIC_KEY / PUSH_PRIVATE_KEY (base64url, the same VAPID pair the ASP.NET site used), PUSH_SUBJECT.
 */
final class WebPush
{
    public const HOSTS = ['fcm.googleapis.com', 'push.services.mozilla.com', 'notify.windows.com', 'push.apple.com'];

    public static function configured(): bool
    {
        return (string)config('services.push.public_key') !== '' && (string)config('services.push.private_key') !== '';
    }

    public static function publicKey(): ?string { return self::configured() ? config('services.push.public_key') : null; }

    public static function allowedEndpoint(?string $endpoint): bool
    {
        if (!$endpoint || strlen($endpoint) > 800) return false;
        $p = parse_url($endpoint);
        if (($p['scheme'] ?? '') !== 'https' || empty($p['host'])) return false;
        $host = strtolower($p['host']);
        foreach (self::HOSTS as $h) if ($host === $h || str_ends_with($host, '.' . $h)) return true;
        return false;
    }

    public static function subscribe(string $user, string $endpoint, string $p256dh, string $auth): void
    {
        $row = ['UserName' => $user, 'P256dh' => $p256dh, 'Auth' => $auth, 'Lang' => L::lang()];
        if (DB::table('PushSubscriptions')->where('Endpoint', $endpoint)->exists())
            DB::table('PushSubscriptions')->where('Endpoint', $endpoint)->update($row);
        else
            DB::table('PushSubscriptions')->insert($row + ['Endpoint' => $endpoint, 'SoftDeleted' => 0, 'CreatedDate' => now_az()]);
    }

    public static function unsubscribe(string $user, string $endpoint): void
    {
        DB::table('PushSubscriptions')->where('Endpoint', $endpoint)->where('UserName', $user)->delete();
    }

    /** New chat message → the other side of the conversation (runs after the response). */
    public static function notifyNewMessage(array $msg): void
    {
        if (!self::configured()) return;
        $conv = $msg['conversation'];
        if (($gid = ChatService::groupIdOf($conv)) !== null) {
            $g = DB::table('ChatGroups')->where('Id', $gid)->first();
            if (!$g) return;
            $recipients = $g->AllUsers ? DB::table('AspNetUsers')->pluck('UserName')->all()
                : DB::table('ChatGroupMembers')->where('GroupId', $gid)->where('IsExplicit', 1)->pluck('UserName')->all();
        } elseif ($msg['isAdmin']) {
            $recipients = [$conv];
        } else {
            $recipients = array_keys(ChatService::adminNames());
        }
        $recipients = array_values(array_filter($recipients, fn ($r) => strcasecmp($r, $msg['userName']) !== 0));
        if (!$recipients) return;
        $subs = DB::table('PushSubscriptions')->where('UserName', '!=', $msg['userName'])
            ->where(function ($q) use ($recipients) { foreach (array_chunk($recipients, 500) as $c) $q->orWhereIn(DB::raw('lower("UserName")'), array_map('mb_strtolower', $c)); })
            ->get();
        if ($subs->isEmpty()) return;

        $payloads = [];
        $prevLang = L::lang();
        $expired = [];
        foreach ($subs as $s) {
            $lang = L::isSupported($s->Lang) ? $s->Lang : L::DEFAULT;
            if (!isset($payloads[$lang])) {
                L::set($lang);
                $body = $msg['message'];
                if ($body === null || trim($body) === '') {
                    $body = match ($msg['attachmentType']) {
                        'audio' => '🎤 ' . L::t('Səs mesajı'), 'video' => '🎬 ' . L::t('Video'), 'image' => '📷 ' . L::t('Şəkil'), default => L::t('Yeni mesaj'),
                    };
                } elseif (mb_strlen($body) > 140) $body = mb_substr($body, 0, 140) . '…';
                $payloads[$lang] = json_encode([
                    'title' => $msg['isAdmin'] ? $msg['userName'] . ' · ' . L::t('Usta') : $msg['userName'],
                    'conversation' => $conv, 'body' => $body, 'tag' => 'dc-chat',
                    'url' => $msg['isAdmin'] && !ChatService::isGroupKey($conv) ? '/?openChat=1' : '/Chat?c=' . rawurlencode($conv),
                    'id' => $msg['id'],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            try {
                $status = self::send($s->Endpoint, $s->P256dh, $s->Auth, $payloads[$lang]);
                if ($status === 404 || $status === 410) $expired[] = $s->Id;
            } catch (\Throwable $e) {
                logger()->warning('Push failed (' . $s->UserName . '): ' . $e->getMessage());
            }
        }
        L::set($prevLang);
        if ($expired) DB::table('PushSubscriptions')->whereIn('Id', $expired)->delete();
    }

    // ---------------- protocol ----------------

    private static function b64u(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
    private static function unb64u(string $s): string { return base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4)); }

    private static function pubPem(string $point): string
    {
        $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $point;
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    private static function privPem(string $d, string $point): string
    {
        $der = hex2bin('30770201010420') . $d . hex2bin('a00a06082a8648ce3d030107a144034200') . $point;
        return "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
    }

    private static function hkdf(string $salt, string $ikm, string $info, int $len): string
    {
        return substr(hash_hmac('sha256', $info . "\x01", hash_hmac('sha256', $ikm, $salt, true), true), 0, $len);
    }

    /** DER ECDSA signature → raw r||s (64 bytes). */
    private static function derToRaw(string $der): string
    {
        $off = 3;
        $rl = ord($der[$off]);
        $r = substr($der, $off + 1, $rl);
        $off += 1 + $rl + 1;
        $sl = ord($der[$off]);
        $s = substr($der, $off + 1, $sl);
        $fix = fn ($x) => str_pad(ltrim($x, "\x00"), 32, "\x00", STR_PAD_LEFT);
        return $fix($r) . $fix($s);
    }

    private static function vapidJwt(string $audience): string
    {
        $subject = (string)config('services.push.subject') ?: ('mailto:' . (config('mail.from.address') ?: 'admin@localhost'));
        $h = self::b64u(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $p = self::b64u(json_encode(['aud' => $audience, 'exp' => time() + 12 * 3600, 'sub' => $subject], JSON_UNESCAPED_SLASHES));
        $key = openssl_pkey_get_private(self::privPem(self::unb64u(config('services.push.private_key')), self::unb64u(config('services.push.public_key'))));
        openssl_sign("$h.$p", $sig, $key, OPENSSL_ALGO_SHA256);
        return "$h.$p." . self::b64u(self::derToRaw($sig));
    }

    /** Encrypts and posts one notification; returns the HTTP status. */
    public static function send(string $endpoint, string $p256dh, string $auth, string $payload): int
    {
        $uaPub = self::unb64u($p256dh);
        $authSecret = self::unb64u($auth);
        // ephemeral key pair
        $eph = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $det = openssl_pkey_get_details($eph)['ec'];
        $asPub = "\x04" . str_pad($det['x'], 32, "\x00", STR_PAD_LEFT) . str_pad($det['y'], 32, "\x00", STR_PAD_LEFT);
        $shared = openssl_pkey_derive(openssl_pkey_get_public(self::pubPem($uaPub)), $eph, 32);

        $ikm = self::hkdf($authSecret, $shared, "WebPush: info\x00" . $uaPub . $asPub, 32);
        $salt = random_bytes(16);
        $cek = self::hkdf($salt, $ikm, "Content-Encoding: aes128gcm\x00", 16);
        $nonce = self::hkdf($salt, $ikm, "Content-Encoding: nonce\x00", 12);
        $cipher = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);
        $body = $salt . pack('N', 4096) . chr(strlen($asPub)) . $asPub . $cipher . $tag;

        $u = parse_url($endpoint);
        $aud = $u['scheme'] . '://' . $u['host'] . (isset($u['port']) ? ':' . $u['port'] : '');
        $res = Http::timeout(10)->withHeaders([
            'TTL' => '86400', 'Content-Encoding' => 'aes128gcm', 'Content-Type' => 'application/octet-stream', 'Urgency' => 'high',
            'Authorization' => 'vapid t=' . self::vapidJwt($aud) . ', k=' . config('services.push.public_key'),
        ])->withBody($body, 'application/octet-stream')->post($endpoint);
        return $res->status();
    }
}
