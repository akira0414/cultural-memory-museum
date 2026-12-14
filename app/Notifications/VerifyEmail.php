<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmail extends \Illuminate\Auth\Notifications\VerifyEmail
{
    protected function buildMailMessage($url)
    {
        return (new MailMessage)->subject('驗證電子郵件｜線上文化博物館')
            ->greeting('歡迎加入線上文化博物館！')
            ->line('請驗證電子郵件，完成後即可上傳資料與參與投稿。')
            ->action('驗證電子郵件', $url)
            ->line('此連結有效期限為 60 分鐘。請先登入註冊時使用的會員帳號，再開啟連結。')
            ->line('若你沒有建立此帳號，請忽略這封郵件。')->salutation('線上文化博物館');
    }
}
