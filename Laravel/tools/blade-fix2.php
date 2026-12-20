<?php
foreach (glob(__DIR__ . '/../resources/views/admin/*/*.blade.php') as $f) {
    $s = file_get_contents($f);
    // @section Scripts/Styles { ... }  → @section('scripts') ... (closing brace dropped)
    $s = preg_replace_callback("/@section\('(\w+)'\)\n\{\{-- SECTION --\}\}(.*?)\}\s*\n@endsection/s", function ($m) {
        $body = preg_replace("/\s*@include\('admin\.[\w-]+\._validation-scripts-partial', \['Model' => null\]\)\s*/", "\n", $m[2]);
        if (trim($body) === '') return '@endsection';
        return "@section('" . strtolower($m[1]) . "')" . rtrim($body) . "\n@endsection";
    }, $s);
    $s = preg_replace("/@endsection\s*\n\s*@endsection\s*$/", "@endsection\n", $s);
    // video frames
    $s = preg_replace_callback("/@include\('admin\.[\w-]+\._video-frame', \['Model' => new VideoFrame\(Url->Content\((.*?)\)(?:, '(\w+)')?\)\]\)/", function ($m) {
        $src = $m[1];
        if (preg_match("/^\\\$'~\/uploads\/(\w+)\/\{(\w+)\.(\w+)\}'$/", $src, $mm)) $src = "'/uploads/{$mm[1]}/' . \${$mm[2]}->{$mm[3]}";
        elseif (preg_match('/^(\w+)->(\w+)$/', $src, $mm)) $src = '$' . $mm[1] . '->' . $mm[2];
        return "@include('partials.video-frame', ['src' => $src" . (isset($m[2]) && $m[2] !== '' ? ", 'variant' => '{$m[2]}'" : '') . "])";
    }, $s);
    $s = str_replace('$Model->Model->', '$Model->', $s);
    file_put_contents($f, $s);
}
