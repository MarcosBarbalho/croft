<?php

use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\User;
use App\Support\Forms\FormFields;
use Illuminate\Database\QueryException;
use Spatie\Activitylog\Models\Activity;

it('bumps the version only when the fields change', function (): void {
    $form = Form::factory()->create();

    $form->update(['name' => 'Orçamento']);
    expect($form->version)->toBe(1);

    $form->update(['groups' => [['title' => 'Você', 'fields' => [['label' => 'Nome', 'type' => 'text', 'required' => true]]]]]);
    expect($form->fresh()?->version)->toBe(2);
});

it('normalizes fields: stable unique keys and options only on choices', function (): void {
    $form = Form::factory()->create(['groups' => [
        ['title' => 'A', 'fields' => [
            ['label' => 'Cidade', 'type' => 'text', 'options' => ['x']],
            ['label' => 'Cidade', 'type' => 'choice', 'options' => [' Sim ', 'Sim', ''], 'request_type' => true],
            ['label' => 'Tipo', 'type' => 'select', 'options' => ['A']],
            ['label' => '', 'type' => 'text'],
            ['label' => 'Sem tipo', 'type' => 'radio'],
        ]],
    ]]);

    $fields = $form->fields();

    expect(array_column($fields, 'key'))->toBe(['cidade', 'cidade_2', 'tipo'])
        ->and($fields[0]['options'])->toBe([])
        ->and($fields[1]['options'])->toBe(['Sim'])
        ->and($fields[1])->not->toHaveKey('request_type');

    // Renomear a pergunta mantém a chave (as respostas antigas guardam o rótulo da época).
    $groups = $form->groups;
    $groups[0]['fields'][0]['label'] = 'Cidade do imóvel';
    $form->update(['groups' => $groups]);

    expect($form->fresh()->fields()[0]['key'])->toBe('cidade');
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

it('pairs consecutive half-width questions in one row', function (): void {
    $rows = FormFields::rows([
        ['key' => 'a', 'half' => true],
        ['key' => 'b', 'half' => true],
        ['key' => 'c', 'half' => true],
        ['key' => 'd', 'half' => false],
        ['key' => 'e', 'half' => true],
    ]);

    expect(array_map(fn (array $row): array => array_column($row, 'key'), $rows))
        ->toBe([['a', 'b'], ['c'], ['d'], ['e']]);
});
