<?php

// Always render a fresh, isolated demo database. Never export live users or uploaded files.
foreach (['APP_ENV' => 'testing', 'APP_URL' => 'http://localhost', 'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:', 'SESSION_DRIVER' => 'array', 'CACHE_STORE' => 'array', 'MAIL_MAILER' => 'array'] as $key => $value) {
    putenv($key.'='.$value); $_ENV[$key] = $_SERVER[$key] = $value;
}
$root = dirname(__DIR__);
$repository = $argv[1] ?? 'akira0414/cultural-memory-museum';
if (!preg_match('~^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$~', $repository)) throw new RuntimeException('Expected owner/repository.');
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('database.connections.sqlite.database') !== ':memory:') throw new RuntimeException('Only an in-memory database may be exported.');
Illuminate\Support\Facades\Artisan::call('migrate:fresh', ['--force' => true]);
Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
$out = $root.'/pages';
if (!is_dir($out)) mkdir($out, 0755, true);
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

function pageUrl(string $url): string {
    if (str_starts_with($url, '/') && !str_starts_with($url, '//')) $url = 'http://localhost'.$url;
    if (str_starts_with($url, '#') || !str_starts_with($url, 'http://localhost')) return $url;
    $path = parse_url($url, PHP_URL_PATH) ?: '/'; parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $q);
    $fragment = parse_url($url, PHP_URL_FRAGMENT);
    if ($path === '/') $file = 'index.html';
    elseif ($path === '/collections') $file = 'collections.html';
    elseif (preg_match('~^/collections/(\d+)$~', $path, $m)) {
        $file = 'collection-'.$m[1].(!empty($q['page']) && $q['page'] > 1 ? '-page-'.$q['page'] : '').'.html';
        unset($q['page'], $q['return']);
    } elseif ($path === '/about') $file = 'about.html';
    elseif (preg_match('~^/(login|register|upload|member|admin|forgot-password)(/|$)|^/email/~', $path)) $file = 'participate.html';
    else { $file = ltrim($path, '/'); $q = []; }
    return $file.($q ? '?'.http_build_query($q) : '').($fragment ? '#'.$fragment : '');
}

function exportPage(string $url, string $filename): void {
    global $kernel, $out, $repository, $locale;
    $prefix = $locale === 'zh_TW' ? '' : $locale.'-';
    $request = Illuminate\Http\Request::create('http://localhost'.$url);
    $request->query->set('lang', $locale);
    $response = $kernel->handle($request);
    if ($response->getStatusCode() !== 200) throw new RuntimeException('Cannot export '.$url);
    $html = $response->getContent();
    $html = preg_replace_callback('/\b(href|src|action|poster|data-src|data-page-url)="([^"]*)"/',
        fn ($m) => $m[1].'="'.htmlspecialchars(pageUrl(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5)), ENT_QUOTES).'"', $html);
    $banner = '<aside class="pages-banner" aria-label="'.__('展示版說明').'">'.__('GitHub Pages 靜態展示 · 僅使用虛構館藏 ·').' <a href="participate.html">'.__('會員與投稿功能說明').'</a></aside>';
    $html = str_replace('<main id="main"', $banner.'<main id="main"', $html);
    $html = str_replace('</head>', '<link rel="stylesheet" href="pages.css"></head>', $html);
    $html = str_replace('</body>', '<script src="pages.js" defer></script></body>', $html);
    $html = str_replace('Laravel · 會員投稿與數位典藏資料庫', 'GitHub Pages · Laravel 介面靜態展示', $html);
    if ($filename === 'participate.html') {
        $html = preg_replace('~<main id="main".*?</main>~s', '<main id="main" tabindex="-1"><section class="container section"><div class="eyebrow">LARAVEL APPLICATION</div><h1>'.__('一起保存文化記憶').'</h1><div class="login-panel"><h2>'.__('會員與投稿功能').'</h2><p>'.__('目前瀏覽的是 GitHub Pages 靜態展示，可搜尋示範館藏、放大圖片、播放示範影音及閱讀文檔。').'</p><p>'.__('真正的註冊、電子郵件驗證、登入、密碼重設、上傳及管理員審核，已在 Laravel 程式中實作，需於 PHP 伺服器執行。').'</p><p class="notice">'.__('此展示頁不收集帳號、密碼或投稿檔案。').'</p><a class="button teal full" href="https://github.com/OWNER/cultural-memory-museum#快速開始">'.__('查看原始碼與啟動方式').'</a><p><a href="collections.html">'.__('繼續探索示範館藏').' →</a></p></div></section></main>', $html);
        $html = str_replace(__('會員登入').'｜', __('參與方式').'｜', $html);
        $html = str_replace('OWNER/cultural-memory-museum', $repository, $html);
    }
    $html = str_replace('<body ', '<body data-static ', $html);
    $html = preg_replace('~\b(href|action|data-page-url)="(?=[a-z0-9-]+\.html)~', '$1="'.$prefix, $html);
    // Tokens and non-public server state must never appear in the artifact.
    if (str_contains($html, 'name="_token"') || str_contains($html, 'name="password"')) throw new RuntimeException('Interactive credential form in static export.');
    file_put_contents($out.'/'.$prefix.$filename, rtrim($html)."\n");
    $kernel->terminate($request, $response);
}

$items = json_decode(file_get_contents($root.'/resources/data/collections.json'), true, flags: JSON_THROW_ON_ERROR);
foreach (array_keys(App\Http\Middleware\SetLocale::LANGUAGES) as $locale) {
    exportPage('/', 'index.html');
    exportPage('/collections', 'collections.html');
    exportPage('/about', 'about.html');
    exportPage('/login', 'participate.html');
    foreach ($items as $item) {
        exportPage('/collections/'.$item['id'], 'collection-'.$item['id'].'.html');
        if ($item['type'] === '文檔') foreach ([2, 3] as $page) exportPage('/collections/'.$item['id'].'?page='.$page, 'collection-'.$item['id'].'-page-'.$page.'.html');
    }
}
file_put_contents($out.'/demo-data.json', json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
foreach (['style.css', 'reference-ui.css', 'ui-polish.css', 'member.css', 'archival.css', 'paper.css', 'app.js'] as $file) copy($root.'/public/'.$file, $out.'/'.$file);
foreach (['images', 'assets'] as $dir) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/public/'.$dir, FilesystemIterator::SKIP_DOTS)) as $file) {
        if (!$file->isFile()) continue;
        $target = $out.'/'.$dir.'/'.substr($file->getPathname(), strlen($root.'/public/'.$dir) + 1);
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0755, true);
        copy($file->getPathname(), $target);
    }
}
file_put_contents($out.'/.nojekyll', '');
echo "Exported 8 fictional demo records; no live database, users or private media were read.\n";


