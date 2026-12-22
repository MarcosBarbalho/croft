<?php

use App\Filament\Pages\ManageContact;
use App\Filament\Resources\Forms\Pages\CreateForm;
use App\Filament\Resources\Forms\Pages\EditForm;
use App\Models\ContactCategory;
use App\Models\Form;
use App\Models\User;
use App\Settings\ContactSettings;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->owner = User::factory()->owner()->create();
    $this->actingAs($this->owner);
});

it('ships project types, each with its form, and a short default form', function (): void {
    $form = Form::findOrFail(app(ContactSettings::class)->form_id);
    $formByCategory = ContactCategory::query()->visible()->with('form')->get()
        ->mapWithKeys(fn (ContactCategory $category): array => [$category->name => $category->form?->name])
        ->all();

    expect($form->name)->toBe('Contato geral')
        ->and($form->groups)->toHaveCount(2)
        ->and($formByCategory)->toBe([
            'Residencial' => 'Projeto novo',
            'Comercial' => 'Projeto novo',
            'Reforma' => 'Reforma',
            'Interiores' => 'Interiores',
        ]);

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
                    ['label' => 'Serviço', 'type' => 'choice', 'options' => ['Projeto', 'Obra'], 'required' => true],
                ]],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $form = Form::where('name', 'Orçamento')->sole();

    expect(array_column($form->fields(), 'key'))->toBe(['nome', 'servico'])
        ->and($form->fields()[1]['options'])->toBe(['Projeto', 'Obra']);
});

it('creates a question that shows only for some answers', function (): void {
    Repeater::fake();

    Livewire::test(CreateForm::class)
        ->fillForm([
            'name' => 'Com condição',
            'groups' => [
                ['title' => 'Terreno', 'fields' => [
                    ['id' => 'terreno001', 'label' => 'Tem terreno?', 'type' => 'choice', 'options' => ['Sim', 'Não'], 'required' => true],
                    ['id' => 'area000001', 'label' => 'Área', 'type' => 'number', 'unit' => 'm²', 'required' => false, 'conditions' => [
                        ['field' => 'terreno001', 'values' => ['Sim']],
                    ]],
                ]],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Form::where('name', 'Com condição')->sole()->fields()[1])
        ->toMatchArray(['unit' => 'm²', 'conditions' => [['field' => 'terreno001', 'values' => ['Sim']]], 'match' => 'all']);
});

it('opens the installed forms, with their conditions, for editing', function (): void {
    foreach (Form::all() as $form) {
        Livewire::test(EditForm::class, ['record' => $form->getRouteKey()])
            ->assertOk()
            ->assertFormSet(['name' => $form->name]);
    }

    $conditional = array_filter(Form::where('name', 'Reforma')->sole()->fields(), fn (array $field): bool => $field['conditions'] !== []);

    expect($conditional)->toHaveCount(2);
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

it('shows where each form is used and keeps forms in use out of the trash', function (): void {
    $default = Form::findOrFail(app(ContactSettings::class)->form_id);
    $own = Form::factory()->create(['name' => 'Reformas']);
    $unused = Form::factory()->create(['name' => 'Rascunho']);
    ContactCategory::factory()->create(['name' => 'Reforma de apartamento', 'form_id' => $own->id]);

    $this->get('/admin/forms')->assertSeeInOrder(['Reformas', 'Reforma de apartamento']);

    expect($this->owner->can('delete', $default))->toBeFalse()
        ->and($this->owner->can('delete', $own))->toBeFalse()
        ->and($this->owner->can('delete', $unused))->toBeTrue();
});
