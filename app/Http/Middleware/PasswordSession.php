<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Session\Middleware\AuthenticateSession;

class PasswordSession extends AuthenticateSession
{
    public function handle($request, Closure $next)
    {
        // Sessions created before password-fingerprint checking must sign in once again.
        // Otherwise an untouched legacy session could survive a password reset.
        if ($request->hasSession() && $request->user() &&
            !$request->session()->has('password_hash_'.$this->auth->getDefaultDriver())) {
            $this->logout($request);
        }
        return parent::handle($request, $next);
    }
}
