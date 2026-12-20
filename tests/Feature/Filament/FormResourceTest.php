<?php

use App\Filament\Pages\ManageContact;
use App\Filament\Resources\Forms\Pages\CreateForm;
use App\Filament\Resources\Forms\Pages\EditForm;
use App\Models\Form;
use App\Models\User;
use App\Settings\ContactSettings;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::factory()->owner()->create());
});

it('ships the default triage form chosen on the contact page', function (): void {
    $form = Form::findOrFail(app(ContactSettings::class)->form_id);

    expect($form->groups)->toHaveCount(4)
        ->and($form->requestTypeField()['label'])->toBe('Tipo de projeto');

    $this->get('/admin/forms')->assertOk()->assertSee($form->name);
});

it('creates a form with grouped questions', function (): void {
    Repeater::fake();

    Livewire::test(CreateForm::class)
        ->fillForm([
            'name' => 'Orçamento',
            'groups' => [
                ['title' => 'Você', 'fields' => [
                    ['label' => 'Nome', 'type' => 'text', 'required' => true],
                    ['label' => 'Serviço', 'type' => 'choice', 'options' => ['Projeto', 'Obra'], 'request_type' => true, 'required' => true],
                ]],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $form = Form::where('name', 'Orçamento')->sole();

    expect(array_column($form->fields(), 'key'))->toBe(['nome', 'servico'])
        ->and($form->requestTypeField()['options'])->toBe(['Projeto', 'Obra']);
});

it('requires options on choice questions', function (): void {
    Repeater::fake();

    Livewire::test(CreateForm::class)
        ->fillForm([
            'name' => 'Sem opções',
            'groups' => [['title' => null, 'fields' => [['label' => 'Tipo', 'type' => 'select', 'options' => [], 'required' => true]]]],
        ])
        ->call('create')
        ->assertHasFormErrors();
});

it('bumps the version when questions change', function (): void {
    Repeater::fake();
    $form = Form::factory()->create();
    $groups = $form->groups;
    $groups[0]['fields'][0]['label'] = 'Nome completo';

    Livewire::test(EditForm::class, ['record' => $form->getRouteKey()])
        ->fillForm(['groups' => $groups])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($form->fresh()->version)->toBe(2)
        ->and($form->fresh()->fields()[0]['key'])->toBe('nome');
});

it('chooses the form shown on the contact page', function (): void {
    $form = Form::factory()->create(['name' => 'Outro']);

    Livewire::test(ManageContact::class)
        ->fillForm(['form_id' => $form->id])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(ContactSettings::class)->refresh()->form_id)->toBe($form->id);
});
