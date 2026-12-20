<?php
// Localization/L.cs "Strings" dictionary (key → az/en/ru/tr) → resources/lang-json/strings.json
// Run: php tools/gen-strings.php path/to/L.cs
$src = file_get_contents($argv[1]);
$str = '"((?:[^"\\\\]|\\\\.)*)"';
preg_match_all('/\["([^"]+)"\]\s*=\s*new\[\]\s*\{\s*' . $str . '\s*,\s*' . $str . '\s*,\s*' . $str . '\s*,\s*' . $str . '\s*\}/s', $src, $m, PREG_SET_ORDER);
$out = [];
foreach ($m as $x) {
    $out[$x[1]] = array_map(fn ($s) => stripcslashes($s), array_slice($x, 2, 4));
}
file_put_contents(__DIR__ . '/../resources/lang-json/strings.json', json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo count($out) . " keys\n";
