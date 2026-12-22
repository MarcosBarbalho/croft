<?php

use App\Enums\NoticeChannel;
use App\Enums\NoticeError;
use App\Enums\NoticeStatus;
use App\Enums\SubmissionStatus;
use App\Filament\Resources\FormSubmissions\Pages\ListFormSubmissions;
use App\Filament\Resources\FormSubmissions\Pages\ViewFormSubmission;
use App\Filament\Resources\FormSubmissions\RelationManagers\NotesRelationManager;
use App\Jobs\SendSubmissionNotice;
use App\Models\FormSubmission;
use App\Models\SubmissionNote;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->owner = User::factory()->owner()->create();
    $this->actingAs($this->owner);
});

function submissionFrom(string $name, array $attributes = []): FormSubmission
{
    return FormSubmission::factory()->create([
        'data' => [
            ['key' => 'nome', 'label' => 'Nome', 'value' => $name],
            ['key' => 'email', 'label' => 'Email', 'value' => str($name)->slug().'@exemplo.com'],
            ['key' => 'ambientes', 'label' => 'Ambientes', 'value' => ['Sala', 'Cozinha']],
        ],
        ...$attributes,
    ]);
}

it('lists submissions in tabs and finds them by an accented name', function (): void {
    $new = submissionFrom('Moisés Valente');
    $closed = submissionFrom('Ana Ribeiro', ['status' => SubmissionStatus::Closed]);

    Livewire::test(ListFormSubmissions::class)
        ->assertCanSeeTableRecords([$new, $closed])
        ->set('activeTab', 'new')
        ->assertCanSeeTableRecords([$new])
        ->assertCanNotSeeTableRecords([$closed])
        ->set('activeTab', 'all')
        ->searchTable('Moisés')
        ->assertCanSeeTableRecords([$new])
        ->assertCanNotSeeTableRecords([$closed]);
});

it('shows the answers and how the visitor arrived', function (): void {
    $submission = submissionFrom('Ana Ribeiro', ['landing_path' => '/blog/como-funciona', 'city' => 'Campinas', 'country' => 'BR']);

    Livewire::test(ViewFormSubmission::class, ['record' => $submission->id])
        ->assertSee('Ana Ribeiro')
        ->assertSee('Sala, Cozinha')
        ->assertSee('/blog/como-funciona')
        ->assertSee('Campinas, BR');
});

it('marks the first response once and asks the project value when closing', function (): void {
    $submission = submissionFrom('Ana Ribeiro');

    $this->travelTo(now()->setTime(10, 0));
    Livewire::test(ViewFormSubmission::class, ['record' => $submission->id])
        ->callAction('changeStatus', ['status' => SubmissionStatus::Contacted->value])
        ->assertHasNoActionErrors();

    $firstResponse = $submission->refresh()->contacted_at;
    expect($firstResponse)->not->toBeNull();

    $this->travel(2)->days();
    Livewire::test(ViewFormSubmission::class, ['record' => $submission->id])
        ->callAction('changeStatus', ['status' => SubmissionStatus::Closed->value, 'project_value' => '1250000.50'])
        ->assertHasNoActionErrors();

    $submission->refresh();
    expect($submission->status)->toBe(SubmissionStatus::Closed)
        ->and($submission->project_value)->toBe(125_000_050)
        ->and($submission->contacted_at->equalTo($firstResponse))->toBeTrue()
        ->and($submission->activities()->where('event', 'updated')->count())->toBe(2);

    Livewire::test(ViewFormSubmission::class, ['record' => $submission->id])
        ->assertSee('R$ 1.250.000,50')
        ->assertSee('Status: Em contato → Fechado');
});

it('changes the status of several submissions at once', function (): void {
    $submissions = collect([submissionFrom('Ana'), submissionFrom('Bruno')]);

    Livewire::test(ListFormSubmissions::class)
        ->selectTableRecords($submissions->pluck('id')->all())
        ->callAction(TestAction::make('changeStatus')->table()->bulk(), ['status' => SubmissionStatus::Discarded->value])
        ->assertHasNoActionErrors();

    expect(FormSubmission::query()->where('status', SubmissionStatus::Discarded)->count())->toBe(2);
});

it('lets anyone add notes but only the author or Support change them', function (): void {
    $submission = submissionFrom('Ana Ribeiro');
    $theirs = SubmissionNote::query()->create(['form_submission_id' => $submission->id, 'user_id' => User::factory()->owner()->create()->id, 'body' => 'De outra pessoa']);

    Livewire::test(NotesRelationManager::class, ['ownerRecord' => $submission, 'pageClass' => ViewFormSubmission::class])
        ->callAction(TestAction::make('create')->table(), ['body' => 'Ligar na sexta'])
        ->assertHasNoActionErrors()
        ->assertActionHidden(TestAction::make('edit')->table($theirs));

    expect($submission->notes()->where('user_id', $this->owner->id)->value('body'))->toBe('Ligar na sexta');

    $this->actingAs(User::factory()->support()->create());
    Livewire::test(NotesRelationManager::class, ['ownerRecord' => $submission, 'pageClass' => ViewFormSubmission::class])
        ->assertActionVisible(TestAction::make('edit')->table($theirs));
});

it('shows the notices and resends the failed ones', function (): void {
    Queue::fake();
    $submission = submissionFrom('Ana Ribeiro');
    $sent = $submission->notices()->create(['channel' => NoticeChannel::Email, 'recipient' => 'a@croft.test', 'status' => NoticeStatus::Sent, 'sent_at' => now()]);
    $failed = $submission->notices()->create(['channel' => NoticeChannel::Telegram, 'status' => NoticeStatus::Failed, 'error' => NoticeError::InvalidToken]);

    Livewire::test(ViewFormSubmission::class, ['record' => $submission->id])
        ->assertSee('a@croft.test')
        ->assertSee(NoticeError::InvalidToken->getLabel())
        ->callAction('resendNotices')
        ->assertNotified(__('notices.history.resent'))
        ->assertDontSee(NoticeError::InvalidToken->getLabel())
        ->assertActionHidden('resendNotices');

    expect($failed->refresh())->status->toBe(NoticeStatus::Pending)->error->toBeNull()
        ->and($sent->refresh()->status)->toBe(NoticeStatus::Sent);
    Queue::assertPushed(SendSubmissionNotice::class, 1);
});

it('filters the stalled submissions', function (): void {
    $stalled = FormSubmission::factory()->create(['status' => SubmissionStatus::Contacted, 'status_changed_at' => now()->subDays(31)]);
    $recent = FormSubmission::factory()->create(['status' => SubmissionStatus::Contacted, 'status_changed_at' => now()->subDays(29)]);

    Livewire::test(ListFormSubmissions::class)
        ->filterTable('stalled')
        ->assertCanSeeTableRecords([$stalled])
        ->assertCanNotSeeTableRecords([$recent]);
});
