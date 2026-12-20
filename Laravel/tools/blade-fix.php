<?php
// Second pass over converted admin views: page head / delete button / partial includes.
$ctrlOf = fn ($path) => ['about'=>'About','category'=>'Category','contact'=>'Contact','contact-message'=>'ContactMessage','contact-phone'=>'ContactPhone','dashboard'=>'Dashboard','inform'=>'Inform','map'=>'Map','reservation'=>'Reservation','service'=>'Service','site-setting'=>'SiteSetting','slider'=>'Slider','sub-service'=>'SubService','technician'=>'Technician','user'=>'User','warranty'=>'Warranty','whats-app'=>'WhatsApp'][basename(dirname($path))];
function splitArgs(string $s): array {
    $out = []; $d = 0; $q = null; $cur = '';
    for ($i = 0; $i < strlen($s); $i++) {
        $c = $s[$i];
        if ($q) { $cur .= $c; if ($c === '\\') { $cur .= $s[++$i]; continue; } if ($c === $q) $q = null; continue; }
        if ($c === "'" || $c === '"') { $q = $c; $cur .= $c; continue; }
        if ($c === '(' || $c === '[') $d++;
        if ($c === ')' || $c === ']') $d--;
        if ($c === ',' && $d === 0) { $out[] = trim($cur); $cur = ''; continue; }
        $cur .= $c;
    }
    if (trim($cur) !== '') $out[] = trim($cur);
    return $out;
}
foreach (glob(__DIR__ . '/../resources/views/admin/*/*.blade.php') as $f) {
    $s = file_get_contents($f); $C = $ctrlOf($f);
    $s = preg_replace_callback("/@include\('admin\.partials\._PageHead', \['m' => new AdminPageHead\((.*)\)\]\) \{\{-- TODO --\}\}/", function ($m) use ($C) {
        $names = ['Title', 'Subtitle', 'PrimaryText', 'PrimaryAction', 'PrimaryIcon', 'BackAction', 'BackText', 'PrimaryRoute'];
        $v = []; $pos = 0;
        foreach (splitArgs($m[1]) as $a) {
            if (preg_match('/^(\w+):\s*(.*)$/s', $a, $mm) && in_array($mm[1], $names)) $v[$mm[1]] = $mm[2]; else $v[$names[$pos]] = $a;
            $pos++;
        }
        $h = ["'title' => " . $v['Title']];
        if (isset($v['Subtitle']) && $v['Subtitle'] !== 'null') $h[] = "'sub' => " . $v['Subtitle'];
        if (isset($v['PrimaryAction'])) { $h[] = "'primaryText' => " . $v['PrimaryText']; $h[] = "'primaryUrl' => '/Admin/$C/" . trim($v['PrimaryAction'], "'") . "'" . (isset($v['PrimaryRoute']) ? " /* TODO route " . $v['PrimaryRoute'] . " */" : ''); }
        if (isset($v['PrimaryIcon'])) $h[] = "'primaryIcon' => " . $v['PrimaryIcon'];
        if (isset($v['BackAction'])) { $ba = trim($v['BackAction'], "'"); $h[] = "'backUrl' => '/Admin/$C" . ($ba === 'Index' ? '' : '/' . $ba) . "'"; }
        if (isset($v['BackText'])) $h[] = "'backText' => " . $v['BackText'];
        return "@include('admin.partials._page-head', ['h' => [" . implode(', ', $h) . "]])";
    }, $s);
    $s = preg_replace_callback("/@include\('admin\.partials\._DeleteButton', \['m' => new AdminDeleteButton\((.*)\)\]\) \{\{-- TODO --\}\}/", function ($m) use ($C) {
        $a = splitArgs($m[1]);
        return "@include('admin.partials._delete-button', ['action' => '/Admin/$C/" . trim($a[0], "'") . "/' . " . $a[1] . ", 'confirm' => " . $a[2] . (isset($a[3]) ? ", 'text' => " . $a[3] : '') . "])";
    }, $s);
    $s = preg_replace("/@include\('admin\.partials\._ReservationStatus', \['m' => (.*?)\]\) \{\{-- TODO --\}\}/", "@include('admin.partials._reservation-status', ['status' => $1])", $s);
    $s = preg_replace_callback("/@include\('admin\.partials\._(\w+)', \['m' => (.*?)\]\) \{\{-- TODO --\}\}/", function ($m) use ($f) {
        $k = '_' . strtolower(preg_replace('/([a-z])([A-Z])/', '$1-$2', $m[1]));
        return "@include('admin." . basename(dirname($f)) . ".$k', ['Model' => " . $m[2] . "])";
    }, $s);
    $s = preg_replace('/@for \(int \$/', '@for ($', $s);
    if (str_starts_with(basename($f), '_')) {
        $s = preg_replace("/^@extends\([^\n]*\n\n@section\('content'\)\n/", '', $s);
        $s = preg_replace("/\n@endsection\n$/", "\n", $s);
    }
    file_put_contents($f, $s);
}
