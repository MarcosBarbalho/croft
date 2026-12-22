<?php

namespace App\Support\Notifications;

use App\Enums\NoticeError;
use App\Exceptions\NoticeFailed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use SensitiveParameter;

/**
 * Envio de mensagens pela API de bots do Telegram.
 */
final class Telegram
{
    /**
     * Manda texto puro (sem parse_mode: o que o visitante escreveu não vira formatação).
     *
     * @throws NoticeFailed
     */
    public static function send(#[SensitiveParameter] string $token, string $chatId, string $text): void
    {
        try {
            $response = Http::asJson()->timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
                'link_preview_options' => ['is_disabled' => true],
            ]);
        } catch (ConnectionException) {
            throw new NoticeFailed(NoticeError::Unavailable);
        }

        if ($response->successful()) {
            return;
        }

        throw new NoticeFailed(match ($response->status()) {
            401, 404 => NoticeError::InvalidToken,
            400 => NoticeError::ChatNotFound,
            403 => NoticeError::BotBlocked,
            default => NoticeError::Unavailable,
        });
    }
}
