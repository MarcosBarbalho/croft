<?php

namespace App\Notifications;

use App\Settings\AppearanceSettings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email do botão "Enviar teste" da tela Contato.
 */
class TestNotice extends Notification
{
    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('notices.test.subject'))
            ->view('mail.test-notice', ['siteName' => app(AppearanceSettings::class)->site_name]);
    }
}
