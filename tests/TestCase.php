<?php

namespace Tests;

abstract class TestCase extends \Illuminate\Foundation\Testing\TestCase
{
    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        // Switching test identities models a fresh login, including the session password fingerprint.
        $this->withSession(['password_hash_'.($guard ?? 'web') =>
            \Illuminate\Support\Facades\Auth::guard($guard)->hashPasswordForCookie($user->getAuthPassword())]);
        return parent::actingAs($user, $guard);
    }
}
