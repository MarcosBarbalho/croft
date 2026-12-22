<?php

use App\Models\ContactCategory;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Settings\ContactSettings;
use Illuminate\Support\Carbon;

/**
 * Formulário com os tipos de resposta mais elaborados e lógica condicional.
 */
beforeEach(function (): void {
    Carbon::setTestNow('2027-03-10 12:00:00');

    $this->form = Form::factory()->create(['groups' => [
        ['title' => 'Você', 'fields' => [
            ['label' => 'Nome', 'type' => 'text', 'required' => true],
            ['id' => 'terreno001', 'label' => 'Tem terreno?', 'type' => 'choice', 'required' => true, 'options' => ['Sim', 'Não']],
            ['id' => 'reforma001', 'label' => 'Inclui reforma?', 'type' => 'checkbox'],
            ['label' => 'Ambientes', 'type' => 'multi_choice', 'required' => true, 'options' => ['Sala', 'Cozinha', 'Quarto'], 'max_choices' => 2],
            ['label' => 'Prazo', 'type' => 'date', 'required' => true, 'date_range' => 'future', 'match' => 'any', 'conditions' => [
                ['field' => 'terreno001', 'values' => ['Sim']],
                ['field' => 'reforma001', 'values' => ['yes']],
            ]],
        ]],
        ['title' => 'Terreno', 'conditions' => [['field' => 'terreno001', 'values' => ['Sim']]], 'fields' => [
            ['label' => 'Área', 'type' => 'number', 'required' => true, 'unit' => 'm²', 'min' => 50, 'decimals' => true],
            ['label' => 'Construída', 'type' => 'number', 'required' => false, 'range' => true, 'unit' => 'm²'],
            ['label' => 'Compra', 'type' => 'date', 'required' => false, 'date_mode' => 'month', 'date_range' => 'past'],
        ]],
    ]]);

    app(ContactSettings::class)->fill(['form_id' => $this->form->id])->save();
    ContactCategory::query()->update(['form_id' => null]);
});

/**
 * @param  array<string, mixed>  $answers
 */
function conditionalPost(array $answers): array
{
    return ['category' => 'residencial', 'consent' => '1', 'answers' => ['nome' => 'Ana', ...$answers]];
}

it('ignores questions hidden by the conditions', function (): void {
    $this->post(route('contact.store'), conditionalPost([
        'tem_terreno' => 'Não',
        'ambientes' => ['Sala'],
        // Escondidas: não são validadas nem guardadas.
        'prazo' => 'inválido',
        'area' => '10',
    ]))->assertSessionHasNoErrors();

    expect(array_column(FormSubmission::sole()->data, 'key'))->toBe(['nome', 'tem_terreno', 'inclui_reforma', 'ambientes']);
});

it('validates and stores the questions the answers reveal', function (): void {
    $this->post(route('contact.store'), conditionalPost([
        'tem_terreno' => 'Sim',
        'ambientes' => ['Quarto', 'Sala'],
        'prazo' => '20/05/2027',
        'area' => '92.50',
        'construida' => ['from' => '180', 'to' => '240'],
        'compra' => ['month' => '1', 'year' => '2026'],
    ]))->assertSessionHasNoErrors();

    $values = array_column(FormSubmission::sole()->data, 'value', 'key');

    // Escolhas na ordem das opções; datas e números legíveis, com a unidade.
    expect($values)->toMatchArray([
        'ambientes' => ['Sala', 'Quarto'],
        'prazo' => '20/05/2027',
        'area' => '92,5 m²',
        'construida' => '180 – 240 m²',
        'compra' => '01/2026',
    ]);
});

it('reveals a question when any of its conditions matches', function (): void {
    $this->post(route('contact.store'), conditionalPost([
        'tem_terreno' => 'Não',
        'inclui_reforma' => '1',
        'ambientes' => ['Sala'],
    ]))->assertSessionHasErrors(['answers.prazo']);
});

it('checks limits, periods and ranges', function (): void {
    $this->from(route('contact'))->post(route('contact.store'), conditionalPost([
        'tem_terreno' => 'Sim',
        'ambientes' => ['Sala', 'Cozinha', 'Quarto'],
        'prazo' => '01/01/2027',
        'area' => '20',
        'construida' => ['from' => '300', 'to' => '200'],
        'compra' => ['month' => '6', 'year' => '2027'],
    ]))->assertSessionHasErrors([
        'answers.ambientes' => 'Escolha no máximo 2 opções.',
        'answers.prazo' => 'Escolha uma data a partir de hoje.',
        'answers.area' => 'O valor mínimo é 50.',
        'answers.construida' => 'O valor final precisa ser maior que o inicial.',
        'answers.compra' => 'Escolha uma data até hoje.',
    ]);

    expect(FormSubmission::count())->toBe(0);
});

it('renders conditional parts hidden and disabled until the answers reveal them', function (): void {
    $this->get(route('contact', ['tipo' => 'residencial']))
        ->assertOk()
        ->assertSee('data-conditions', false)
        ->assertSee('name="answers[ambientes][]"', false)
        ->assertSee('data-max-choices="2"', false)
        ->assertSee('name="answers[construida][from]"', false)
        ->assertSee('name="answers[compra][month]"', false)
        ->assertSee('<span class="field-number__unit" aria-hidden="true">m²</span>', false)
        ->assertSee('hidden disabled', false);
});

it('only accepts real dates in the Brazilian format', function (string $date): void {
    $this->post(route('contact.store'), conditionalPost([
        'tem_terreno' => 'Não',
        'inclui_reforma' => '1',
        'ambientes' => ['Sala'],
        'prazo' => $date,
    ]))->assertSessionHasErrors(['answers.prazo' => 'Informe uma data válida.']);
})->with(['2027-05-20', '05/20/2027', '31/04/2027']);
