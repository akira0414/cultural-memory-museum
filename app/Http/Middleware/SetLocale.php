<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const LANGUAGES = ['zh_TW' => '繁體中文', 'en' => 'English', 'ja' => '日本語'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->query('lang');
        if (is_string($locale) && isset(self::LANGUAGES[$locale])) {
            $request->session()->put('locale', $locale);
        }

        app()->setLocale($request->session()->get('locale', 'zh_TW'));

        return $next($request);
    }
}
