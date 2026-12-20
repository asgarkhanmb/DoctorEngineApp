<?php
$fmt = ['dd.MM.yyyy HH:mm' => 'd.m.Y H:i', 'dd.MM.yyyy' => 'd.m.Y', 'dd.MM HH:mm' => 'd.m H:i', 'HH:mm' => 'H:i'];
foreach (glob(__DIR__ . '/../resources/views/admin/*/*.blade.php') as $f) {
    $s = file_get_contents($f);
    $s = preg_replace('/string->IsNullOrWhiteSpace\(|string->IsNullOrEmpty\(/', 'blank(', $s);
    $s = preg_replace("/' \. (a|t)->Id/", "' . \$$1->Id", $s);
    // $'..{x.Y}..{x.Z:fmt}..'  →  "..." . ... 
    $s = preg_replace_callback("/\\$'((?:[^'\\\\]|\\\\.)*)'/u", function ($m) use ($fmt) {
        $body = str_replace("\\'", "'", $m[1]);
        $parts = preg_split('/(\{[^{}]+\})/', $body, -1, PREG_SPLIT_DELIM_CAPTURE);
        $out = [];
        foreach ($parts as $p) {
            if ($p === '') continue;
            if (preg_match('/^\{(\w+)((?:\.\w+)*)(?::([^}]+))?\}$/', $p, $mm)) {
                $e = '$' . $mm[1] . str_replace('.', '->', $mm[2]);
                $out[] = isset($mm[3]) ? "fmt($e, '" . ($fmt[$mm[3]] ?? $mm[3]) . "')" : $e;
            } else $out[] = "'" . str_replace("'", "\\'", $p) . "'";
        }
        return implode(' . ', $out ?: ["''"]);
    }, $s);
    file_put_contents($f, $s);
}
