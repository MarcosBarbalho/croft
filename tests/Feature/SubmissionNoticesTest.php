<?php

use App\Enums\NoticeChannel;
use App\Enums\NoticeError;
use App\Enums\NoticeStatus;
use App\Exceptions\NoticeFailed;
use App\Http\Controllers\ContactController;
use App\Jobs\SendSubmissionNotice;
use App\Models\ContactCategory;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\SubmissionNotice;
use App\Notifications\NewSubmission;
use App\Settings\ContactSettings;
use App\Settings\NotificationSettings;
use App\Support\Notifications\SubmissionNotices;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

function notifyVia(array $emails = [], bool $telegram = false): void
{
    app(NotificationSettings::class)->fill([
        'emails' => $emails,
        'telegram_enabled' => $telegram,
        'telegram_token' => '123:secret',
        'telegram_chat_id' => '42',
    ])->save();
}

function requestWith(array $answers, array $attributes = []): FormSubmission
{
    $data = [];

    foreach ($answers as $key => $value) {
        $data[] = ['key' => $key, 'label' => ucfirst($key), 'value' => $value];
    }

    return FormSubmission::factory()->create(['data' => $data, 'category_name' => 'Reforma', ...$attributes]);
}

function sendContactForm(): TestResponse
{
    app(ContactSettings::class)->fill(['form_id' => Form::factory()->create()->id])->save();
    ContactCategory::query()->update(['form_id' => null]);

    return test()->post(route('contact.store'), ['category' => 'reforma', 'consent' => '1', 'answers' => [
        'nome' => 'Ana Ribeiro', 'email' => 'ana@example.com', 'etapa' => 'Reforma', 'mensagem' => 'Quero reformar.',
    ]]);
}

it('creates one notice per destination when a request arrives', function (): void {
    Queue::fake();
    notifyVia(['a@croft.test', 'b@croft.test'], telegram: true);

    sendContactForm()->assertSessionHas(ContactController::SUBMITTED_SESSION_KEY, 'Ana Ribeiro');

    expect(FormSubmission::sole()->notices->map(fn (SubmissionNotice $notice): array => [$notice->channel, $notice->recipient, $notice->status])->all())->toBe([
        [NoticeChannel::Email, 'a@croft.test', NoticeStatus::Pending],
        [NoticeChannel::Email, 'b@croft.test', NoticeStatus::Pending],
        [NoticeChannel::Telegram, null, NoticeStatus::Pending],
    ]);
    Queue::assertPushed(SendSubmissionNotice::class, 3);
});

it('warns nobody when nothing is configured', function (): void {
    sendContactForm();

    expect(FormSubmission::count())->toBe(1)->and(SubmissionNotice::count())->toBe(0);
});

it('keeps the request when the notices cannot be queued', function (): void {
    notifyVia(['a@croft.test']);
    config(['queue.default' => 'broken']);

    sendContactForm()->assertSessionHas(ContactController::SUBMITTED_SESSION_KEY, 'Ana Ribeiro');

    expect(FormSubmission::sole()->notices->sole()->status)->toBe(NoticeStatus::Failed);
});

it('emails the answers and replies to the visitor', function (): void {
    $submission = requestWith(['nome' => "Ana\nRibeiro", 'email' => 'ana@example.com', 'mensagem' => '<b>x</b> [clique](http://y)']);
    $mail = (new NewSubmission($submission))->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe('Novo pedido: Reforma — Ana Ribeiro')
        ->and($mail->replyTo)->toBe([['ana@example.com', 'Ana Ribeiro']])
        ->and((string) $mail->render())
        ->toContain('&lt;b&gt;x&lt;/b&gt; [clique](http://y)')
        ->toContain("/admin/submissions/{$submission->id}");

    $anonymous = (new NewSubmission(requestWith(['mensagem' => 'Oi'])))->toMail(new AnonymousNotifiable);

    expect($anonymous->subject)->toBe('Novo pedido: Reforma')->and($anonymous->replyTo)->toBe([]);
});

it('sends only name, type, city and link to Telegram', function (): void {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
    notifyVia(telegram: true);
    $submission = requestWith(['nome' => 'Ana Ribeiro', 'email' => 'ana@example.com', 'telefone' => '(11) 98888-7777', 'cidade' => 'Campinas', 'mensagem' => 'Segredo'], ['city' => 'São Paulo']);

    SubmissionNotices::dispatch($submission);

    $url = SubmissionNotices::url($submission);
    Http::assertSent(fn (Request $request): bool => $request['text'] === "Novo pedido: Reforma\nNome: Ana Ribeiro\nCidade: Campinas\n{$url}");
    expect($submission->notices->sole())->status->toBe(NoticeStatus::Sent)->sent_at->not->toBeNull()
        ->and(SubmissionNotices::telegramText(requestWith(['mensagem' => 'Oi'])))->not->toContain('Cidade')->not->toContain('Nome');
});

it('stops at once on a permanent error and retries the others', function (): void {
    notifyVia(telegram: true);
    Http::fake(['api.telegram.org/*' => Http::sequence()->push(status: 401)->push(status: 500)]);

    $refused = requestWith(['nome' => 'Ana']);
    SubmissionNotices::dispatch($refused);
    expect($refused->notices->sole())->status->toBe(NoticeStatus::Failed)->error->toBe(NoticeError::InvalidToken);

    $notice = requestWith(['nome' => 'Bia'])->notices()->create(['channel' => NoticeChannel::Telegram]);
    $job = new SendSubmissionNotice($notice);

    expect(fn () => $job->handle(app(NotificationSettings::class)))->toThrow(NoticeFailed::class)
        ->and($notice->refresh()->status)->toBe(NoticeStatus::Pending);

    $job->failed(new NoticeFailed(NoticeError::Unavailable));
    expect($notice->refresh())->status->toBe(NoticeStatus::Failed)->error->toBe(NoticeError::Unavailable);
});

it('ignores a notice whose request was deleted', function (): void {
    config(['queue.default' => 'database']);
    Http::fake();
    notifyVia(telegram: true);

    $submission = requestWith(['nome' => 'Ana']);
    SubmissionNotices::dispatch($submission);
    expect(DB::table('jobs')->count())->toBe(1);

    $submission->delete();
    $this->artisan('queue:work', ['--once' => true, '--sleep' => 0])->assertSuccessful();

    Http::assertNothingSent();
    expect(DB::table('jobs')->count())->toBe(0)->and(DB::table('failed_jobs')->count())->toBe(0);
});

it('processes the queue every minute', function (): void {
    $event = collect(app(Schedule::class)->events())->sole(fn (Event $event): bool => str_contains((string) $event->command, 'queue:work'));

    expect($event->expression)->toBe('* * * * *')->and($event->command)->toContain('--stop-when-empty');
});
