<?php
namespace App\Hubs;

abstract class BaseHub
{
    /** Methods clients may invoke (lowerCamel of the SignalR names). */
    abstract public function methods(): array;

    public function requiresLogin(): bool { return false; }

    public function connected(object $conn): void {}

    public function disconnected(object $conn): void {}

    protected function isAdmin(object $conn): bool { return (bool)$conn->IsAdmin; }
}
