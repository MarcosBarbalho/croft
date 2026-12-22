<?php

use App\Enums\NoticeError;
use App\Exceptions\NoticeFailed;
use App\Support\Notifications\Telegram;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('sends plain text to the chat', function (): void {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

    Telegram::send('123:secret', '-10042', '<b>Ana</b> [x](http://y)');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.telegram.org/bot123:secret/sendMessage'
        && $request['chat_id'] === '-10042'
        && $request['text'] === '<b>Ana</b> [x](http://y)'
        && ! isset($request['parse_mode']));
});

it('explains why Telegram refused', function (int $status, NoticeError $error): void {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => false], $status)]);

    expect(fn () => Telegram::send('123:secret', '42', 'Oi'))
        ->toThrow(fn (NoticeFailed $exception) => expect($exception->error)->toBe($error));
})->with([
    [401, NoticeError::InvalidToken],
    [404, NoticeError::InvalidToken],
    [400, NoticeError::ChatNotFound],
    [403, NoticeError::BotBlocked],
    [500, NoticeError::Unavailable],
]);

it('never exposes the token when the connection fails', function (): void {
    Http::fake(['api.telegram.org/*' => Http::failedConnection('cURL error 28 for https://api.telegram.org/bot123:secret/sendMessage')]);

    expect(fn () => Telegram::send('123:secret', '42', 'Oi'))->toThrow(function (NoticeFailed $exception): void {
        expect($exception->error)->toBe(NoticeError::Unavailable)
            ->and((string) $exception)->not->toContain('secret')
            ->and($exception->getPrevious())->toBeNull();
    });
});
