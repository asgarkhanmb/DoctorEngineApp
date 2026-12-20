<?php
namespace App\Http\Controllers;

use App\Support\Hub;
use App\Support\HubException;
use App\Support\Me;
use Illuminate\Http\Request;

/** /hub/{hub}/connect | poll | invoke | disconnect — see App\Support\Hub and public/js/signalr-poll.js */
class HubController extends Controller
{
    public function connect(Request $r, string $hub)
    {
        $h = Hub::handler($hub) ?? abort(404);
        if ($h->requiresLogin() && !Me::check()) return $this->error(\App\Support\L::t('Daxil olmaq lazımdır'), 401);
        $c = Hub::connect($hub, Me::user(), Me::isAdmin());
        $conn = Hub::connection($hub, $c['id']);
        $h->connected($conn);
        if (random_int(1, 10) === 1) Hub::cleanup();
        // events the hub sent while connecting (e.g. ✓✓ receipts) are not needed by this connection itself
        return $this->json(['connectionId' => $c['id'], 'last' => $c['last']]);
    }

    public function poll(Request $r, string $hub)
    {
        $conn = Hub::connection($hub, $r->query('id'));
        if (!$conn || $conn->LastSeen < time() - Hub::TIMEOUT) return $this->json(['error' => 'gone'], 410);
        // the user logged out / changed in another tab
        if ($conn->UserName !== null && Me::name() !== $conn->UserName) { Hub::disconnect($conn); return $this->json(['error' => 'gone'], 410); }
        Hub::touch($conn->Id);
        $events = Hub::eventsFor($conn, max(0, (int)$r->query('after')));
        if (random_int(1, 40) === 1) Hub::cleanup();
        return $this->json(['events' => $events, 'last' => $events ? end($events)['id'] : (int)$r->query('after')])
            ->header('Cache-Control', 'no-store');
    }

    public function invoke(Request $r, string $hub)
    {
        $conn = Hub::connection($hub, $r->input('id'));
        if (!$conn) return $this->json(['error' => 'gone'], 410);
        if ($conn->UserName !== null && Me::name() !== $conn->UserName) return $this->json(['error' => 'gone'], 410);
        Hub::touch($conn->Id);
        $method = (string)$r->input('method');
        $args = $r->input('args', []);
        if (!is_array($args)) $args = [];
        $h = Hub::handler($hub);
        $fn = lcfirst($method);
        if (!$h || !preg_match('/^[A-Za-z]+$/', $method) || !in_array($fn, $h->methods(), true)) {
            return $this->json(['error' => "Method $method does not exist."], 400);
        }
        try {
            $result = $h->$fn($conn, ...array_values($args));
            return $this->json(['result' => $result]);
        } catch (HubException $e) {
            return $this->json(['error' => $e->getMessage()]);
        } catch (\ArgumentCountError | \TypeError $e) {
            return $this->json(['error' => 'Invalid arguments.'], 400);
        }
    }

    public function disconnect(Request $r, string $hub)
    {
        $conn = Hub::connection($hub, $r->input('id'));
        if ($conn && ($conn->UserName === null || Me::name() === $conn->UserName)) Hub::disconnect($conn);
        return response('', 204);
    }
}
