<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Live updates over polling (App\Support\Hub) — replaces SignalR. */
return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS "HubConnections" (
    "Id" TEXT PRIMARY KEY,
    "Hub" TEXT NOT NULL,
    "UserName" TEXT,
    "UserId" TEXT,
    "IsAdmin" INTEGER NOT NULL DEFAULT 0,
    "Groups" TEXT NOT NULL DEFAULT '[]',
    "CallId" TEXT,
    "Created" INTEGER NOT NULL,
    "LastSeen" INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS "IX_HubConnections_Hub_User" ON "HubConnections" ("Hub", "UserName");
CREATE INDEX IF NOT EXISTS "IX_HubConnections_LastSeen" ON "HubConnections" ("LastSeen");
CREATE TABLE IF NOT EXISTS "HubEvents" (
    "Id" INTEGER PRIMARY KEY AUTOINCREMENT,
    "Hub" TEXT NOT NULL,
    "Target" TEXT NOT NULL,
    "ExceptConn" TEXT,
    "Method" TEXT NOT NULL,
    "Args" TEXT NOT NULL,
    "Created" INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS "IX_HubEvents_Hub_Id" ON "HubEvents" ("Hub", "Id");
CREATE INDEX IF NOT EXISTS "IX_HubEvents_Created" ON "HubEvents" ("Created");
CREATE TABLE IF NOT EXISTS "HubCalls" (
    "Id" TEXT PRIMARY KEY,
    "Json" TEXT NOT NULL,
    "Updated" INTEGER NOT NULL
);
SQL);
    }

    public function down(): void {}
};
