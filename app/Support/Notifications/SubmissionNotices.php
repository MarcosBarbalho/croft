<?php

namespace App\Support\Notifications;

use App\Enums\NoticeChannel;
use App\Enums\NoticeError;
use App\Enums\NoticeStatus;
use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Jobs\SendSubmissionNotice;
use App\Models\FormSubmission;
use App\Models\SubmissionNotice;
use App\Settings\NotificationSettings;
use App\Support\Value;
use Illuminate\Support\Str;
use Throwable;

/**
 * Avisos de um novo pedido: um registro e um job por destino, para um canal com
 * problema não atrasar os outros.
 */
final class SubmissionNotices
{
    /** Perguntas cuja resposta pode ir ao Telegram (chaves exatas). */
    private const array NAME_KEYS = ['nome', 'name', 'nome_completo', 'seu_nome'];

    private const array CITY_KEYS = ['cidade', 'city', 'cidade_do_imovel', 'cidade_da_obra', 'cidade_do_projeto'];

    public static function dispatch(FormSubmission $submission): void
    {
        $settings = app(NotificationSettings::class);

        foreach (array_unique($settings->emails) as $email) {
            self::enqueue($submission->notices()->create(['channel' => NoticeChannel::Email, 'recipient' => $email]));
        }

        if ($settings->usesTelegram()) {
            self::enqueue($submission->notices()->create(['channel' => NoticeChannel::Telegram]));
        }
    }

    /**
     * Põe de novo na fila os avisos que falharam.
     */
    public static function resendFailed(FormSubmission $submission): int
    {
        $notices = $submission->notices()->where('status', NoticeStatus::Failed)->get();

        foreach ($notices as $notice) {
            $notice->update(['status' => NoticeStatus::Pending, 'error' => null]);
            self::enqueue($notice);
        }

        return $notices->count();
    }

    public static function url(FormSubmission $submission): string
    {
        return FormSubmissionResource::getUrl('view', ['record' => $submission], panel: 'admin');
    }

    public static function type(FormSubmission $submission): string
    {
        return self::clean($submission->category_name) ?? Value::string(__('submissions.fields.other_category'));
    }

    /**
     * Texto do Telegram: só nome, tipo, cidade e link. Contatos e respostas do
     * visitante ficam no painel e no email (LGPD). Sem a pergunta "Cidade", vale a
     * cidade aproximada da visita.
     */
    public static function telegramText(FormSubmission $submission): string
    {
        $name = self::clean($submission->answerTo(self::NAME_KEYS));
        $city = self::clean($submission->answerTo(self::CITY_KEYS) ?? $submission->city);

        return implode("\n", array_filter([
            __('notices.message.title', ['type' => self::type($submission)]),
            $name === null ? null : __('notices.message.name', ['name' => $name]),
            $city === null ? null : __('notices.message.city', ['city' => $city]),
            self::url($submission),
        ]));
    }

    /**
     * Uma linha curta: o que o visitante digitou não quebra assunto nem mensagem.
     */
    public static function clean(?string $text): ?string
    {
        return Value::nullableString(Str::limit(Str::squish((string) $text), 100));
    }

    private static function enqueue(SubmissionNotice $notice): void
    {
        try {
            SendSubmissionNotice::dispatch($notice);
        } catch (Throwable $exception) {
            report($exception);
            $notice->markAsFailed(NoticeError::Unavailable);
        }
    }
}
