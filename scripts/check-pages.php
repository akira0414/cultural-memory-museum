<?php

$root = dirname(__DIR__).'/pages'; $checked = 0;
foreach (glob($root.'/*.html') as $file) {
    $html = file_get_contents($file);
    if (preg_match('~name="(?:password|_token)"|http://(?:localhost|127\.0\.0\.1)|OWNER/~', $html)) throw new RuntimeException('Private/local content in '.basename($file));
    preg_match_all('/\b(?:href|src|action|poster|data-src|data-page-url)="([^"]+)"/', $html, $matches);
    foreach ($matches[1] as $value) {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5);
        if (preg_match('~^(?:[a-z]+:|//|#)~i', $value)) continue;
        if (str_starts_with($value, '/')) throw new RuntimeException('Root-relative URL in '.basename($file));
        $path = rawurldecode(parse_url($value, PHP_URL_PATH) ?? '');
        if ($path && !is_file($root.'/'.$path)) throw new RuntimeException('Missing static target: '.$path);
        $checked++;
    }
}
$records = json_decode(file_get_contents($root.'/demo-data.json'), true, flags: JSON_THROW_ON_ERROR);
if (count($records) !== 8 || array_column($records, 'id') !== range(1, 8)) throw new RuntimeException('Unexpected demo data.');
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
    if (preg_match('/\.(?:php|sqlite|log|env)(?:-|$)/i', $file->getFilename())) throw new RuntimeException('Server file in Pages artifact.');
}
echo 'Pages checks passed: '.count(glob($root.'/*.html')).' pages, '.$checked.' local links, 8 fictional records.'.PHP_EOL;
