<?php

namespace App\Jobs;

use App\Enums\NoticeChannel;
use App\Enums\NoticeError;
use App\Enums\NoticeStatus;
use App\Exceptions\NoticeFailed;
use App\Models\FormSubmission;
use App\Models\SubmissionNotice;
use App\Notifications\NewSubmission;
use App\Settings\NotificationSettings;
use App\Support\Notifications\SubmissionNotices;
use App\Support\Notifications\Telegram;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Entrega um aviso. Falhas passageiras são tentadas de novo por cerca de uma hora;
 * as de configuração (token, chat) param na hora e aparecem no painel.
 */
class SendSubmissionNotice implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [60, 300, 900, 2400];

    public int $timeout = 30;

    /** O pedido pode ser excluído antes do envio. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public SubmissionNotice $notice) {}

    public function handle(NotificationSettings $settings): void
    {
        $submission = $this->notice->submission;

        if ($this->notice->status === NoticeStatus::Sent || $submission === null) {
            return;
        }

        try {
            match ($this->notice->channel) {
                NoticeChannel::Email => $this->sendEmail($settings, $submission),
                NoticeChannel::Telegram => $this->sendTelegram($settings, $submission),
            };
        } catch (NoticeFailed $exception) {
            if (! $exception->error->isPermanent()) {
                throw $exception;
            }

            $this->fail($exception);

            return;
        }

        $this->notice->markAsSent();
    }

    public function failed(?Throwable $exception): void
    {
        $this->notice->markAsFailed($exception instanceof NoticeFailed ? $exception->error : NoticeError::Unavailable);
    }

    private function sendEmail(NotificationSettings $settings, FormSubmission $submission): void
    {
        // Quem saiu da lista depois do pedido não recebe mais os dados do visitante.
        if (! in_array($this->notice->recipient, $settings->emails, true)) {
            throw new NoticeFailed(NoticeError::NotConfigured);
        }

        try {
            Notification::route('mail', $this->notice->recipient)->notifyNow(new NewSubmission($submission));
        } catch (Throwable $exception) {
            report($exception);

            throw new NoticeFailed(NoticeError::Unavailable);
        }
    }

    private function sendTelegram(NotificationSettings $settings, FormSubmission $submission): void
    {
        if (! $settings->usesTelegram()) {
            throw new NoticeFailed(NoticeError::NotConfigured);
        }

        Telegram::send((string) $settings->telegram_token, (string) $settings->telegram_chat_id, SubmissionNotices::telegramText($submission));
    }
}
