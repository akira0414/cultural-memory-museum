<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class ResetPassword extends \Illuminate\Auth\Notifications\ResetPassword
{
    protected function buildMailMessage($url)
    {
        return (new MailMessage)->subject(__('重設密碼｜線上文化博物館'))
            ->greeting(__('你好！'))->line(__('我們收到你的密碼重設申請。請使用以下連結設定新密碼。'))
            ->action(__('重設密碼'), $url)->line(__('此連結有效期限為 60 分鐘，成功使用後立即失效。'))
            ->line(__('若你沒有申請重設密碼，請忽略這封郵件，你的密碼不會因此變更。'))
            ->salutation(__('線上文化博物館'));
    }
}
