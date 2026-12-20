<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * SignalR replacement for shared hosting (see public/js/signalr-poll.js).
 * Connections (HubConnections) have groups like SignalR; events (HubEvents) are addressed to
 *   "all" | "g:<group>" | "c:<connectionId>", optionally except one connection.
 * Clients poll for events newer than the last id they saw. A connection not seen for 30 s is gone
 * (the hub's disconnected() runs: chat presence, call leave).
 */
final class Hub
{
    public const TIMEOUT = 30;
    public const KEEP_EVENTS = 180;

    /** @var array<string,class-string> */
    public const HUBS = [
        'chatHub' => \App\Hubs\ChatHub::class,
        'reservationHub' => \App\Hubs\ReservationHub::class,
        'callHub' => \App\Hubs\CallHub::class,
    ];

    public static function handler(string $hub): ?object
    {
        $c = self::HUBS[$hub] ?? null;
        return $c ? new $c() : null;
    }

    // ---------- sending ----------

    /** @param string|string[] $targets "all", "g:name", "c:id" */
    public static function send(string $hub, string|array $targets, string $method, array $args = [], ?string $except = null): void
    {
        $now = time();
        $rows = [];
        foreach ((array)$targets as $t) {
            $rows[] = ['Hub' => $hub, 'Target' => $t, 'ExceptConn' => $except, 'Method' => $method,
                'Args' => json_encode($args, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'Created' => $now];
        }
        if (!$rows) return;
        try { DB::table('HubEvents')->insert($rows); } catch (\Throwable $e) { report($e); }
    }

    public static function toAll(string $hub, string $method, array $args = [], ?string $except = null): void { self::send($hub, 'all', $method, $args, $except); }
    public static function toGroup(string $hub, string $group, string $method, array $args = [], ?string $except = null): void { self::send($hub, 'g:' . $group, $method, $args, $except); }
    public static function toConn(string $hub, string $connId, string $method, array $args = []): void { self::send($hub, 'c:' . $connId, $method, $args); }

    // ---------- connections ----------

    public static function connect(string $hub, ?object $user, bool $isAdmin): array
    {
        $id = bin2hex(random_bytes(12));
        $last = (int)DB::table('HubEvents')->max('Id');
        DB::table('HubConnections')->insert([
            'Id' => $id, 'Hub' => $hub, 'UserName' => $user->UserName ?? null, 'UserId' => $user->Id ?? null,
            'IsAdmin' => $isAdmin ? 1 : 0, 'Groups' => '[]', 'Created' => time(), 'LastSeen' => time(),
        ]);
        return ['id' => $id, 'last' => $last];
    }

    public static function connection(string $hub, ?string $id): ?object
    {
        if (!$id || strlen($id) > 64) return null;
        return DB::table('HubConnections')->where('Id', $id)->where('Hub', $hub)->first();
    }

    public static function groups(object $conn): array { return json_decode($conn->Groups ?: '[]', true) ?: []; }

    public static function addToGroup(string $connId, string $group): void
    {
        $c = DB::table('HubConnections')->where('Id', $connId)->first();
        if (!$c) return;
        $g = self::groups($c);
        if (in_array($group, $g, true)) return;
        $g[] = $group;
        DB::table('HubConnections')->where('Id', $connId)->update(['Groups' => json_encode(array_values($g))]);
    }

    /** Events for a connection after an id (its groups, itself, everyone; not the ones it was excepted from). */
    public static function eventsFor(object $conn, int $after, int $limit = 200): array
    {
        $targets = ['all', 'c:' . $conn->Id];
        foreach (self::groups($conn) as $g) $targets[] = 'g:' . $g;
        $rows = DB::table('HubEvents')->where('Hub', $conn->Hub)->where('Id', '>', $after)->whereIn('Target', $targets)
            ->where(fn ($q) => $q->whereNull('ExceptConn')->orWhere('ExceptConn', '!=', $conn->Id))
            ->orderBy('Id')->limit($limit)->get();
        $seen = [];
        $out = [];
        foreach ($rows as $r) {
            // the same event sent to several of the connection's groups arrives once
            $key = $r->Method . '|' . $r->Args . '|' . $r->Created;
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $out[] = ['id' => (int)$r->Id, 'method' => $r->Method, 'args' => json_decode($r->Args, true) ?? []];
        }
        return $out;
    }

    public static function touch(string $connId): void
    {
        DB::table('HubConnections')->where('Id', $connId)->update(['LastSeen' => time()]);
    }

    /** Live connections of a user in a hub. */
    public static function userConnections(string $hub, string $userName): array
    {
        return DB::table('HubConnections')->where('Hub', $hub)->where('LastSeen', '>=', time() - self::TIMEOUT)
            ->whereRaw('lower("UserName") = ?', [mb_strtolower($userName)])->pluck('Id')->all();
    }

    public static function disconnect(object $conn): void
    {
        DB::table('HubConnections')->where('Id', $conn->Id)->delete();
        $h = self::handler($conn->Hub);
        if ($h && method_exists($h, 'disconnected')) {
            try { $h->disconnected($conn); } catch (\Throwable $e) { report($e); }
        }
    }

    /** Stale connections → disconnected; old events removed. */
    public static function cleanup(): void
    {
        $stale = DB::table('HubConnections')->where('LastSeen', '<', time() - self::TIMEOUT)->limit(200)->get();
        foreach ($stale as $c) self::disconnect($c);
        DB::table('HubEvents')->where('Created', '<', time() - self::KEEP_EVENTS)->delete();
    }
}
