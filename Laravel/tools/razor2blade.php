<?php
// Rough Razor (.cshtml) → Blade converter for the admin views; output is reviewed by hand afterwards.
$src = $argv[1]; $dst = $argv[2]; $ctrl = $argv[3];
$s = file_get_contents($src);
$s = preg_replace('/^\xEF\xBB\xBF/', '', $s);
$s = preg_replace('/^@(model|using|inject|addTagHelper)[^\n]*\n/m', '', $s);
$title = null;
if (preg_match('/ViewData\["Title"\]\s*=\s*"([^"]*)"/', $s, $m)) $title = $m[1];

// C# expression → PHP (best effort)
function expr(string $e): string {
    $e = trim($e);
    $lits = [];
    $e = preg_replace_callback('/"((?:[^"\\\\]|\\\\.)*)"/u', function($m) use (&$lits) { $lits[] = "'" . str_replace("'", "\\'", $m[1]) . "'"; return "\x02" . (count($lits)-1) . "\x03"; }, $e);
    $fmtmap = ["dd.MM.yyyy HH:mm"=>"d.m.Y H:i","dd.MM.yyyy"=>"d.m.Y","dd.MM HH:mm"=>"d.m H:i","HH:mm"=>"H:i","yyyy-MM-dd"=>"Y-m-d","dd MMM yyyy"=>"d M Y"];
    $e = preg_replace_callback('/\.ToString\(\x02(\d+)\x03\)/', function($m) use (&$lits, $fmtmap) { $f = trim($lits[$m[1]], "'"); $lits[] = "'" . ($fmtmap[$f] ?? $f) . "'"; return "|FMT\x02" . (count($lits)-1) . "\x03"; }, $e);
    // identifiers: Model / loop vars → $var, member access → ->
    $e = preg_replace('/(?<![\w$\'.>])(Model|item|x|r|m|c|u|w|s|p|v|i|cat|sub|role|it|phone|vid|v2|preset|ic|icon|e|warranty|tech|msg)\b(?!\s*\()/', '\$$1', $e);
    $e = preg_replace('/(?<=[\w)\]])\.(?=[A-Z]\w*)/', '->', $e);
    $e = preg_replace('/->Any\(\)/', '|ANY', $e);
    $e = preg_replace('/->Count\b(\(\))?/', '|COUNT', $e);
    // apply markers
    for ($k = 0; $k < 5; $k++) {
        $e = preg_replace('/!(\$[\w>\-\[\]$]+)\|ANY/', 'empty($1)', $e);
        $e = preg_replace('/(\$[\w>\-\[\]$]+)\|ANY/', '!empty($1)', $e);
        $e = preg_replace('/(\$[\w>\-\[\]$]+)\|COUNT/', 'count($1)', $e);
        $e = preg_replace('/(\$[\w>\-\[\]$]+)\|FMT(\x02\d+\x03)/', 'fmt($1, $2)', $e);
    }
    $e = str_replace(['string.IsNullOrEmpty(', 'string.IsNullOrWhiteSpace('], ['blank(', 'blank('], $e);
    $e = preg_replace('/\s\?\?\s/', ' ?? ', $e);
    $e = preg_replace_callback('/\x02(\d+)\x03/', fn($m) => $lits[$m[1]], $e);
    return $e;
}

$out = ''; $i = 0; $n = strlen($s); $stack = [];
$readParen = function (int $j) use ($s, $n): array { // $s[$j] == '('
    $d = 0; $start = $j;
    for (; $j < $n; $j++) {
        if ($s[$j] === '(') $d++;
        elseif ($s[$j] === ')') { $d--; if ($d === 0) return [substr($s, $start + 1, $j - $start - 1), $j + 1]; }
        elseif ($s[$j] === '"') { $j++; while ($j < $n && $s[$j] !== '"') { if ($s[$j] === '\\') $j++; $j++; } }
    }
    return [substr($s, $start + 1), $n];
};
$skipWsBrace = function (int $j) use ($s, $n): int { while ($j < $n && ctype_space($s[$j])) $j++; if ($j < $n && $s[$j] === '{') return $j + 1; return -1; };
while ($i < $n) {
    $ch = $s[$i];
    if ($ch === '@' && $i + 1 < $n) {
        $rest = substr($s, $i + 1, 12);
        if (preg_match('/^(if|foreach|for|switch|while)\s*\(/', $rest, $m)) {
            [$cond, $j] = $readParen(strpos($s, '(', $i));
            $k = $skipWsBrace($j);
            $kw = $m[1];
            if ($kw === 'foreach' && preg_match('/^\s*var\s+(\w+)\s+in\s+(.+)$/s', $cond, $mm)) $out .= '@foreach (' . expr($mm[2]) . ' as $' . $mm[1] . ')';
            elseif ($kw === 'switch') $out .= '@switch(' . expr($cond) . ')';
            else $out .= '@' . $kw . ' (' . expr($cond) . ')';
            if ($k > 0) { $stack[] = $kw; $i = $k; } else { $i = $j; }
            continue;
        }
        if ($s[$i + 1] === '{') { // code block
            $d = 0; $j = $i + 1;
            for (; $j < $n; $j++) { if ($s[$j] === '{') $d++; elseif ($s[$j] === '}') { $d--; if ($d === 0) break; } }
            $code = substr($s, $i + 2, $j - $i - 2);
            if (!preg_match('/^\s*ViewData\["Title"\][^;]*;\s*$/', $code) && !preg_match('/^\s*Layout\s*=/', $code)) $out .= "@php /*TODO*/\n" . $code . "\n@endphp";
            $i = $j + 1; continue;
        }
        if ($s[$i + 1] === '(') { [$e, $j] = $readParen($i + 1); $out .= '{{ ' . expr($e) . ' }}'; $i = $j; continue; }
        if ($s[$i + 1] === '@') { $out .= '@'; $i += 2; continue; }
        if ($s[$i + 1] === '*') { $j = strpos($s, '*@', $i); $out .= '{{-- ' . substr($s, $i + 2, $j - $i - 2) . ' --}}'; $i = $j + 2; continue; }
        if (preg_match('/^@(Html\.Raw)\(/', substr($s, $i, 12))) { [$e, $j] = $readParen($i + 9); $out .= '{!! ' . expr($e) . ' !!}'; $i = $j; continue; }
        if (preg_match('/^@([A-Za-z_][\w]*(?:(?:\.[A-Za-z_]\w*)|(?:\[[^\]]+\]))*(?:\((?:[^()]|\([^()]*\))*\))?(?:\.[A-Za-z_]\w*(?:\((?:[^()]|\([^()]*\))*\))?)*)/', substr($s, $i, 300), $m)) {
            $e = rtrim($m[1], '.');
            if (in_array($e, ['media', 'keyframes', 'import', 'font-face', 'supports'])) { $out .= '@'; $i++; continue; }
            if ($e === 'Html.AntiForgeryToken()') { $out .= '{{ af() }}'; $i += 1 + strlen($e); continue; }
            if (str_starts_with($e, 'section')) { $out .= '@'; $i++; continue; }
            $out .= '{{ ' . expr($e) . ' }}'; $i += 1 + strlen($e); continue;
        }
    }
    if (!empty($stack)) {
        if ($ch === '{') { $stack[] = '{'; $out .= $ch; $i++; continue; }
        if ($ch === '}') {
            $kw = array_pop($stack);
            if ($kw === '{') { $out .= '}'; $i++; continue; }
            $j = $i + 1; while ($j < $n && ctype_space($s[$j])) $j++;
            if ($kw === 'if' && substr($s, $j, 4) === 'else') {
                $j += 4; while ($j < $n && ctype_space($s[$j])) $j++;
                if (substr($s, $j, 2) === 'if') { [$cond, $j2] = $readParen(strpos($s, '(', $j)); $k = $skipWsBrace($j2); $out .= '@elseif (' . expr($cond) . ')'; $stack[] = 'if'; $i = $k; continue; }
                if ($s[$j] === '{') { $out .= '@else'; $stack[] = 'if'; $i = $j + 1; continue; }
            }
            $out .= ['if' => '@endif', 'foreach' => '@endforeach', 'for' => '@endfor', 'switch' => '@endswitch', 'while' => '@endwhile'][$kw] ?? '}';
            $i++; continue;
        }
        if (preg_match('/^case\s+("[^"]*"|\w+)\s*:/', substr($s, $i, 60), $m) && end($stack) === 'switch') { $out .= '@case(' . expr($m[1]) . ')'; $i += strlen($m[0]); continue; }
        if (preg_match('/^default\s*:/', substr($s, $i, 12)) && end($stack) === 'switch') { $out .= '@default'; $i += strlen(rtrim(substr($s, $i, 12))) - strlen(ltrim(substr(substr($s, $i, 12), 0), 'default: ')) ; $i = $i; $out .= ''; $i += 0; $i = $i + strlen('default') ; while ($s[$i] !== ':') $i++; $i++; continue; }
        if (preg_match('/^break;/', substr($s, $i, 6)) && in_array('switch', $stack)) { $out .= '@break'; $i += 6; continue; }
        if (preg_match('/^var\s+(\w+)\s*=\s*([^;]+);/', substr($s, $i, 200), $m)) { $out .= '@php $' . $m[1] . ' = ' . expr($m[2]) . '; @endphp'; $i += strlen($m[0]); continue; }
    }
    $out .= $ch; $i++;
}
// tag helpers
$out = preg_replace_callback('/<(a|form)\b((?:[^>]|(?<=-)>)*?)\basp-(?:[^>]|(?<=-)>)*>/s', function ($m) use ($ctrl) {
    $tag = $m[0];
    preg_match_all('/\basp-([\w-]+)="([^"]*)"/', $tag, $aa, PREG_SET_ORDER);
    $a = []; foreach ($aa as $x) $a[$x[1]] = $x[2];
    if (!isset($a['action']) && !isset($a['controller'])) return $tag;
    $area = $a['area'] ?? 'Admin'; $c = $a['controller'] ?? $ctrl; $act = $a['action'] ?? 'Index';
    if ($area === '' && $c === 'Home' && $act === 'Index') $url = '/';
    else $url = ($area === 'Admin' ? '/Admin' : '') . '/' . $c . ($act === 'Index' && empty($a['route-id']) ? '' : '/' . $act);
    if (isset($a['route-id'])) $url .= '/' . (str_starts_with($a['route-id'], '{{') ? $a['route-id'] : $a['route-id']);
    $q = [];
    foreach ($a as $k => $v) if (str_starts_with($k, 'route-') && $k !== 'route-id') $q[] = substr($k, 6) . '=' . $v;
    if ($q) $url .= '?' . implode('&', $q);
    $tag = preg_replace('/\s*\basp-[\w-]+="[^"]*"/', '', $tag);
    $attr = $m[1] === 'a' ? 'href' : 'action';
    $tag = preg_replace('/^<' . $m[1] . '\b/', '<' . $m[1] . ' ' . $attr . '="' . $url . '"', $tag);
    if ($m[1] === 'form') $tag .= "\n{{ af() }}";
    return $tag;
}, $out);
$out = preg_replace_callback('/<form\b(?![^>]*asp-)[^>]*method="post"[^>]*>(?!\s*\{\{ af)/i', fn($m) => $m[0] . "\n{{ af() }}", $out);
$out = preg_replace_callback('/<(input|textarea|select)\b((?:[^>]|(?<=-)>)*?)\basp-for="([^"]+)"((?:[^>]|(?<=-)>)*)>/s', function ($m) {
    $name = $m[3]; $id = str_replace(['.', '[', ']'], '_', $name);
    $rest = $m[2] . $m[4];
    $isFile = preg_match('/type="file"/', $rest); $isHidden = preg_match('/type="hidden"/', $rest);
    $isCheck = preg_match('/type="checkbox"/', $rest);
    $attrs = ' id="' . $id . '" name="' . $name . '"';
    $old = "old('" . $id . "', \$Model->" . str_replace('.', '->', $name) . " ?? '')";
    if ($m[1] === 'input' && !$isFile && !$isCheck && !preg_match('/\bvalue=/', $rest)) $attrs .= ' value="{{ ' . $old . ' }}"';
    if ($isCheck) $attrs .= ' value="true" {{ ' . $old . ' ? "checked" : "" }}';
    $tail = $m[1] === 'textarea' ? '' : '';
    return '<' . $m[1] . $attrs . $rest . '>' . ($m[1] === 'textarea' ? '{{ ' . $old . ' }}' : '');
}, $out);
$out = preg_replace('#(\{\{ old\([^}]+\) \}\})([^<]*)</textarea>#', '$1</textarea>', $out);
$out = preg_replace_callback('/<label\b([^>]*?)\basp-for="([^"]+)"([^>]*)>/', fn($m) => '<label' . $m[1] . 'for="' . str_replace('.', '_', $m[2]) . '"' . $m[3] . '>', $out);
$out = preg_replace_callback('/<span\b([^>]*?)\basp-validation-for="([^"]+)"([^>]*)>\s*<\/span>/', fn($m) => "{{ ve('" . str_replace('.', '_', $m[2]) . "') }}", $out);
$out = preg_replace('/<div\s+asp-validation-summary="[^"]*"[^>]*>\s*<\/div>/', '{{ vsum() }}', $out);
$out = preg_replace('/\s*asp-append-version="true"/', '', $out);
$out = preg_replace('#(src|href)="~/#', '$1="/', $out);
// partials
$out = preg_replace_callback("/<partial name=\"(_\w+)\" model='([^']*)'\s*\/>|<partial name=\"(_\w+)\" model=\"([^\"]*)\"\s*\/>|<partial name=\"(_\w+)\"\s*\/>/", function ($m) {
    $name = $m[1] ?: ($m[3] ?: $m[5]); $model = $m[2] ?: ($m[4] ?? '');
    return "@include('admin.partials." . $name . "', ['m' => " . expr($model ?: 'null') . "]) {{-- TODO --}}";
}, $out);
$head = "@extends('admin.layout', ['title' => '" . str_replace("'", "\\'", (string)$title) . "'])\n\n@section('content')\n";
$out = preg_replace('/@section\s+(\w+)\s*\{/', "@endsection\n\n@section('" . '$1' . "')\n{{-- SECTION --}}", $out);
@mkdir(dirname($dst), 0777, true);
file_put_contents($dst, $head . trim($out) . "\n@endsection\n");
