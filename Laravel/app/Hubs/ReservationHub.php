<?php
namespace App\Hubs;

use App\Support\Hub;

/**
 * /reservationHub: everyone gets free/taken slots (SlotTaken / SlotFreed), the admin group new reservations and
 * status changes, a customer only the groups of their own tracking codes (StatusChanged, StageChanged).
 */
class ReservationHub extends BaseHub
{
    public const NAME = 'reservationHub';
    public const ADMINS = 'res-admins';

    public static function trackGroup(string $code): string { return 'res-' . strtolower($code); }

    public static function isValidCode(?string $code): bool { return is_string($code) && preg_match('/^[0-9a-fA-F]{32}$/', $code) === 1; }

    public function methods(): array { return ['track']; }

    public function connected(object $conn): void
    {
        if ($this->isAdmin($conn)) Hub::addToGroup($conn->Id, self::ADMINS);
    }

    public function track(object $conn, $codes = null)
    {
        if (!is_array($codes)) return null;
        foreach (array_slice($codes, 0, 10) as $code) {
            if (self::isValidCode($code)) Hub::addToGroup($conn->Id, self::trackGroup($code));
        }
        return null;
    }

    public static function send(string|array $targets, string $method, array $args): void
    {
        Hub::send(self::NAME, $targets, $method, $args);
    }
}
