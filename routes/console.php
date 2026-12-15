<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('auth:clear-resets')->daily();
Schedule::command('sanctum:prune-expired --hours=24')->daily();

Artisan::command('museum:admin {email : 已註冊會員的電子郵件}', function (): int {
    $user = User::where('email', mb_strtolower($this->argument('email')))->first();
    if (!$user) { $this->error('找不到此會員，請先透過網站註冊。'); return 1; }
    $user->forceFill(['is_admin' => true])->save();
    $this->info('已將 '.$user->email.' 設為審核管理員。');
    return 0;
})->purpose('由站務人員在伺服器上指定審核管理員；不提供公開初始化端點');
