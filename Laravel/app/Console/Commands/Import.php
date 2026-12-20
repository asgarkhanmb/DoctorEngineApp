<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Data from the ASP.NET site's SQL Server: tools/export-mssql.ps1 writes one JSON file per table,
 * this command loads them into the (empty) SQLite database with the same ids.
 *   php artisan de:import storage/import [--fresh]
 */
class Import extends Command
{
    protected $signature = 'de:import {dir=storage/import} {--fresh : empty every table first}';
    protected $description = 'Import the SQL Server data (JSON per table) into the database';

    public function handle(): int
    {
        $dir = rtrim($this->argument('dir'), '/\\');
        if (!is_dir($dir)) $dir = base_path($dir);
        if (!is_dir($dir)) { $this->error("Folder not found: $dir"); return 1; }

        $tables = collect(DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' AND name NOT IN ('migrations')"))->pluck('name')->all();
        DB::statement('PRAGMA foreign_keys = OFF');
        DB::beginTransaction();
        try {
            foreach (glob("$dir/*.json") as $file) {
                $table = basename($file, '.json');
                if (!in_array($table, $tables, true)) { $this->warn("  skip $table (no such table)"); continue; }
                $rows = json_decode(file_get_contents($file), true);
                if (!is_array($rows)) { $this->warn("  skip $table (bad JSON)"); continue; }
                $cols = array_flip(array_column(DB::select("PRAGMA table_info(\"$table\")"), 'name'));
                if ($this->option('fresh')) DB::table($table)->delete();
                $n = 0;
                foreach (array_chunk($rows, 200) as $chunk) {
                    $chunk = array_map(fn ($r) => array_intersect_key($r, $cols), $chunk);
                    DB::table($table)->insertOrIgnore($chunk);
                    $n += count($chunk);
                }
                // AUTOINCREMENT continues after the highest id
                if (isset($cols['Id']) && $n > 0 && is_numeric($rows[0]['Id'] ?? null)) {
                    $max = (int)DB::table($table)->max('Id');
                    DB::statement('DELETE FROM sqlite_sequence WHERE name = ?', [$table]);
                    DB::statement('INSERT INTO sqlite_sequence (name, seq) VALUES (?, ?)', [$table, $max]);
                }
                $this->line(sprintf('  %-28s %d', $table, $n));
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            DB::statement('PRAGMA foreign_keys = ON');
            throw $e;
        }
        DB::statement('PRAGMA foreign_keys = ON');
        $bad = DB::select('PRAGMA foreign_key_check');
        if ($bad) $this->warn(count($bad) . ' rows point to missing rows (kept as they are).');
        \Illuminate\Support\Facades\Cache::flush();
        $this->info('Done.');
        return 0;
    }
}
