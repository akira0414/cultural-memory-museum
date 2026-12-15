<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class ResetPassword extends \Illuminate\Auth\Notifications\ResetPassword
{
    protected function buildMailMessage($url)
    {
        return (new MailMessage)->subject(__('mail.reset_subject'))
            ->greeting(__('mail.greeting'))->line(__('mail.reset_intro'))
            ->action(__('mail.reset_action'), $url)->line(__('mail.reset_expiry'))
            ->line(__('mail.reset_ignore'))
            ->salutation(__('common.museum'));
    }
}
