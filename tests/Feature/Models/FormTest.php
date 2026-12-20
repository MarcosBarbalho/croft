<?php

use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\User;
use Illuminate\Database\QueryException;
use Spatie\Activitylog\Models\Activity;

it('bumps the version only when the fields change', function (): void {
    $form = Form::factory()->create();

    $form->update(['name' => 'Orçamento']);
    expect($form->version)->toBe(1);

    $form->update(['fields' => [['key' => 'name', 'label' => 'Nome', 'type' => 'text', 'required' => true]]]);
    expect($form->fresh()?->version)->toBe(2);
});

it('keeps submissions readable when the form is trashed', function (): void {
    $submission = FormSubmission::factory()->create();

    $submission->form->delete();

    expect($submission->fresh()?->form)->not->toBeNull();
});

it('blocks permanent deletion of a form with submissions', function (): void {
    $support = User::factory()->support()->make();
    $form = Form::factory()->create();

    expect($support->can('forceDelete', $form))->toBeTrue();

    FormSubmission::factory()->for($form)->create();

    expect($support->can('forceDelete', $form))->toBeFalse()
        ->and(fn () => $form->forceDelete())->toThrow(QueryException::class);
});

it('does not let anyone create or edit submissions from the panel', function (): void {
    $submission = FormSubmission::factory()->create();
    $support = User::factory()->support()->make();

    expect($support->can('create', FormSubmission::class))->toBeFalse()
        ->and($support->can('update', $submission))->toBeFalse()
        ->and($support->can('delete', $submission))->toBeTrue();
});

it('audits only the deletion of submissions', function (): void {
    $submission = FormSubmission::factory()->create();

    expect(Activity::whereMorphedTo('subject', $submission)->count())->toBe(0);

    $submission->delete();

    expect(Activity::whereMorphedTo('subject', $submission)->sole()->event)->toBe('deleted');
});
