<?php

use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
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

it('does not let anyone create submissions from the panel, only triage them', function (): void {
    $submission = FormSubmission::factory()->create();
    $support = User::factory()->support()->make();

    // "update" é a triagem (status e valor); as respostas em si não têm tela de edição.
    expect($support->can('create', FormSubmission::class))->toBeFalse()
        ->and($support->can('update', $submission))->toBeTrue()
        ->and($support->can('delete', $submission))->toBeTrue()
        ->and(array_keys(FormSubmissionResource::getPages()))->toBe(['index', 'view']);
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

it('keeps settings only on the types they apply to', function (): void {
    $form = Form::factory()->create(['groups' => [
        ['title' => 'A', 'fields' => [
            ['label' => 'Área', 'type' => 'number', 'min' => 300, 'max' => '50.5', 'unit' => ' m² ', 'range' => true, 'max_choices' => 2],
            ['label' => 'Quando', 'type' => 'date', 'date_mode' => 'month', 'date_range' => 'invalid', 'placeholder' => 'x'],
            ['label' => 'Ambientes', 'type' => 'multi_choice', 'options' => ['Sala', 'Cozinha', 'Quarto'], 'max_choices' => 3, 'half' => true],
        ]],
    ]]);

    [$number, $date, $multiple] = $form->fields();

    // Sem decimais, os limites são inteiros (e trocados se vierem invertidos).
    expect($number)->toMatchArray(['min' => 50, 'max' => 300, 'unit' => 'm²', 'range' => true, 'decimals' => false])
        ->not->toHaveKey('max_choices')
        ->and($date)->toMatchArray(['date_mode' => 'month', 'date_range' => 'any', 'placeholder' => null])
        // Limite igual ao número de opções não limita nada; escolha múltipla não fica em meia largura.
        ->and($multiple)->toMatchArray(['max_choices' => null, 'half' => false]);
});

it('keeps only conditions on earlier option questions, with values they have', function (): void {
    $form = Form::factory()->create(['groups' => [
        ['title' => 'A', 'fields' => [
            ['id' => 'terreno001', 'label' => 'Tem terreno?', 'type' => 'choice', 'options' => ['Sim', 'Não']],
            ['id' => 'aceite0001', 'label' => 'Aceita visita?', 'type' => 'checkbox'],
            ['id' => 'cidade0001', 'label' => 'Cidade', 'type' => 'text', 'conditions' => [
                ['field' => 'terreno001', 'values' => ['Sim', 'Talvez']],
                ['field' => 'aceite0001', 'values' => ['yes']],
                ['field' => 'depois0001', 'values' => ['Sim']],
            ], 'match' => 'any'],
            ['id' => 'depois0001', 'label' => 'Depois', 'type' => 'choice', 'options' => ['Sim'], 'conditions' => [['field' => 'cidade0001', 'values' => ['x']]]],
        ]],
        ['title' => 'B', 'conditions' => [['field' => 'terreno001', 'values' => ['Não']]], 'fields' => [
            ['label' => 'Área', 'type' => 'number'],
        ]],
    ]]);

    $fields = $form->fields();

    // Pergunta posterior e pergunta de texto não servem de condição; valor inexistente sai.
    expect($fields[2]['conditions'])->toBe([
        ['field' => 'terreno001', 'values' => ['Sim']],
        ['field' => 'aceite0001', 'values' => ['yes']],
    ])
        ->and($fields[2]['match'])->toBe('any')
        ->and($fields[3]['conditions'])->toBe([])
        ->and($form->groups[1]['conditions'])->toBe([['field' => 'terreno001', 'values' => ['Não']]])
        ->and(array_column($fields, 'id'))->toContain('terreno001', 'cidade0001');
});
