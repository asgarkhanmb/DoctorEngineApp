<?php
// usage: php rep.php file  (reads pairs from STDIN: blocks separated by lines "=====" ; each block "from\n-----\nto")
$f = $argv[1]; $s = file_get_contents($f);
$blocks = explode("\n=====\n", rtrim(stream_get_contents(STDIN), "\n"));
foreach ($blocks as $b) {
    [$from, $to] = explode("\n-----\n", $b, 2) + [1 => ''];
    if ($from === '') continue;
    if (str_starts_with($from, 're:')) { $n = 0; $s = preg_replace(substr($from, 3), $to, $s, -1, $n); if (!$n) fwrite(STDERR, "NO MATCH re in $f: " . substr($from, 0, 60) . "\n"); continue; }
    if (!str_contains($s, $from)) { fwrite(STDERR, "NO MATCH in $f: " . substr($from, 0, 80) . "\n"); continue; }
    $s = str_replace($from, $to, $s);
}
file_put_contents($f, $s);
