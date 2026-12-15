<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmail extends \Illuminate\Auth\Notifications\VerifyEmail
{
    protected function buildMailMessage($url)
    {
        return (new MailMessage)->subject(__('mail.verify_subject'))
            ->greeting(__('mail.welcome'))
            ->line(__('mail.verify_intro'))
            ->action(__('auth.verify_email'), $url)
            ->line(__('mail.verify_expiry'))
            ->line(__('mail.verify_ignore'))->salutation(__('common.museum'));
    }
}
