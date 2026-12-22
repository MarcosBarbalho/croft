<?php

namespace App\Notifications;

use App\Models\FormSubmission;
use App\Settings\AppearanceSettings;
use App\Support\Notifications\SubmissionNotices;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email com um novo pedido. "Responder" vai para o visitante. Usa uma view própria
 * porque as linhas do MailMessage interpretam Markdown, e as respostas vêm de fora.
 */
class NewSubmission extends Notification
{
    public function __construct(public FormSubmission $submission) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = SubmissionNotices::clean($this->submission->contactName());
        $email = $this->submission->contactEmail();
        $title = __('notices.message.title', ['type' => SubmissionNotices::type($this->submission)]);

        $message = (new MailMessage)
            ->subject($name === null ? $title : "{$title} — {$name}")
            ->view('mail.new-submission', [
                'title' => $title,
                'submission' => $this->submission,
                'siteName' => app(AppearanceSettings::class)->site_name,
                'url' => SubmissionNotices::url($this->submission),
            ]);

        return $email === null ? $message : $message->replyTo($email, $name);
    }
}
