<?php
// Zips the app for the server: code + vendor, without data (storage/, .env) or dev tools.
// Run: php tools/package.php <out.zip> [--with-data]   (--with-data: also storage/app DB + uploads, first deploy only)
$root = dirname(__DIR__);
$out = $argv[1] ?? $root . '/doctorengine.zip';
$withData = in_array('--with-data', $argv, true);
@unlink($out);
$z = new ZipArchive();
if ($z->open($out, ZipArchive::CREATE) !== true) { fwrite(STDERR, "cannot create $out\n"); exit(1); }
$n = 0;
$add = function (string $rel) use ($z, $root, &$n, &$add) {
    $p = "$root/$rel";
    if (is_dir($p)) {
        foreach (scandir($p) as $f) if ($f !== '.' && $f !== '..') $add("$rel/$f");
    } elseif (is_file($p)) { $z->addFile($p, $rel); $n++; }
};
foreach (['app', 'config', 'database', 'public', 'resources', 'routes', 'vendor', 'artisan', 'composer.json', 'composer.lock', 'bootstrap/app.php', 'bootstrap/providers.php'] as $x) $add($x);
foreach (['bootstrap/cache', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'storage/app/uploads'] as $d) $z->addEmptyDir($d);
if ($withData) {
    // consistent DB copy (works while the dev server has it open)
    $tmp = sys_get_temp_dir() . '/de-' . bin2hex(random_bytes(4)) . '.sqlite';
    (new PDO('sqlite:' . $root . '/storage/app/doctorengine.sqlite'))->exec("VACUUM INTO '" . str_replace("'", "''", $tmp) . "'");
    $z->addFile($tmp, 'storage/app/doctorengine.sqlite'); $n++;
    $add('storage/app/uploads');
}
$z->close();
if (isset($tmp)) @unlink($tmp);
printf("%s: %d files, %.1f MB\n", basename($out), $n, filesize($out) / 1048576);
