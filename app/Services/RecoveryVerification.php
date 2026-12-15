<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RecoveryVerification
{
    public function issue(Request $request): array
    {
        $mode = config('security.recovery_verification');
        abort_if($mode !== 'turnstile' && !app()->environment(['local', 'testing']), 503, __('auth.setup_required'));
        abort_if(!in_array($mode, ['local', 'turnstile'], true), 503);
        abort_if($mode === 'turnstile' && (!config('security.turnstile.site_key') || !config('security.turnstile.secret_key')), 503, __('auth.verification_unconfigured'));
        $left = random_int(2, 9); $right = random_int(2, 9); $nonce = Str::random(40);
        $request->session()->put('recovery_challenge', ['nonce' => $nonce, 'answer' => hash('sha256', (string) ($left + $right)), 'issued' => now()->timestamp]);
        return ['mode' => $mode, 'question' => $left.' + '.$right, 'nonce' => $nonce, 'site_key' => config('security.turnstile.site_key')];
    }

    public function validate(Request $request): void
    {
        $challenge = $request->session()->pull('recovery_challenge');
        $nonce = $request->input('challenge_nonce');
        if (!is_array($challenge) || !is_string($nonce) || !hash_equals($challenge['nonce'], $nonce) ||
            now()->timestamp - $challenge['issued'] < 2 || now()->timestamp - $challenge['issued'] > 300 ||
            $request->filled('website') || !Cache::add('recovery-used:'.hash('sha256', $nonce), true, 600)) {
            $this->fail();
        }
        $mode = config('security.recovery_verification');
        if ($mode === 'local' && app()->environment(['local', 'testing'])) {
            $answer = $request->input('security_answer');
            if (!is_string($answer) || !ctype_digit($answer) || !hash_equals($challenge['answer'], hash('sha256', $answer))) $this->fail();
            return;
        }
        if ($mode !== 'turnstile' || !config('security.turnstile.secret_key')) $this->fail();
        $token = $request->input('cf-turnstile-response');
        if (!is_string($token) || $token === '' || strlen($token) > 2048) $this->fail();
        if (!Cache::add('recovery-turnstile:'.hash('sha256', $token), true, 300)) $this->fail();
        try {
            $result = Http::asForm()->timeout(10)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => config('security.turnstile.secret_key'), 'response' => $token, 'remoteip' => $request->ip(),
            ]);
            if (!$result->successful() || $result->json('success') !== true || $result->json('action') !== 'password_reset' ||
                $result->json('hostname') !== parse_url(config('app.url'), PHP_URL_HOST)) $this->fail();
        } catch (\Illuminate\Http\Client\ConnectionException $exception) { $this->fail(); }
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['security_answer' => __('auth.challenge_failed')]);
    }
}
