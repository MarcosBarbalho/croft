<?php

use App\Enums\BlockReason;
use App\Http\Controllers\ContactController;
use App\Models\BlockedSubmission;
use App\Models\ContactCategory;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Rules\Turnstile;
use App\Settings\ContactSettings;
use Illuminate\Support\Facades\Http;

/**
 * Respostas válidas para o formulário da factory (Nome, Email, Telefone, Etapa, Mensagem).
 *
 * @return array<string, mixed>
 */
function validAnswers(array $overrides = []): array
{
    return [
        'consent' => '1',
        'answers' => [
            'nome' => 'Ana Ribeiro',
            'email' => 'ana@example.com',
            'telefone' => '(11) 98888-7777',
            'etapa' => 'Reforma',
            'mensagem' => 'Quero reformar a cozinha.',
        ],
        ...$overrides,
    ];
}

beforeEach(function (): void {
    // Todas as categorias usam o formulário da factory, como padrão.
    $this->form = Form::factory()->create();
    app(ContactSettings::class)->fill(['form_id' => $this->form->id])->save();
    ContactCategory::query()->update(['form_id' => null]);
});

it('asks for a category first and links each one, plus "Outro" with the default form', function (): void {
    $this->get(route('contact'))
        ->assertOk()
        ->assertSee(__('pages.defaults.contact.intro.category_question'))
        ->assertSeeInOrder(['Residencial', 'Comercial', 'Reforma', 'Interiores', 'Outro'])
        ->assertSee(route('contact', ['tipo' => 'reforma']), false)
        // Os formulários já estão na página, escondidos até a escolha.
        ->assertSee('name="answers[nome]"', false)
        ->assertSee('data-form="'.$this->form->id.'" disabled hidden', false)
        // Aviso no lugar das perguntas até a escolha.
        ->assertSee(__('pages.defaults.contact.intro.category_hint'))
        ->assertSee('form-step is-pending', false);

    // Com a categoria escolhida pelo link, o aviso já vem escondido.
    $this->get(route('contact', ['tipo' => 'reforma']))
        ->assertSee('class="form-pending" role="status"  hidden', false)
        ->assertDontSee('form-step is-pending', false);
});

it('opens with the category from the link and shows its own form', function (): void {
    $own = Form::factory()->create(['groups' => [['title' => 'Obra', 'fields' => [['label' => 'Cômodo', 'type' => 'text', 'required' => true]]]]]);
    ContactCategory::where('slug', 'reforma')->update(['form_id' => $own->id]);

    $response = $this->get(route('contact', ['tipo' => 'reforma']))->assertOk();

    // Cada formulário aparece uma vez (Residencial e Outro compartilham o padrão).
    expect(substr_count($response->getContent(), 'data-form="'.$this->form->id.'"'))->toBe(1);
    $response->assertSee('data-form="'.$own->id.'"', false)
        ->assertDontSee('data-form="'.$own->id.'" disabled', false)
        ->assertSee('name="answers[comodo]"', false);
});

it('shows the default form directly when no category is visible', function (): void {
    ContactCategory::query()->update(['is_visible' => false]);

    $this->get(route('contact'))
        ->assertOk()
        ->assertDontSee(__('pages.defaults.contact.intro.category_question'))
        ->assertSee('name="answers[nome]"', false)
        ->assertDontSee('data-form="'.$this->form->id.'" disabled', false);
});

it('stores the answers with a copy of the questions, the category and the consent', function (): void {
    $this->post(route('contact.store'), validAnswers(['category' => 'reforma']))
        ->assertRedirect(route('contact'))
        ->assertSessionHas(ContactController::SUBMITTED_SESSION_KEY, 'Ana Ribeiro');

    $submission = FormSubmission::sole();

    expect($submission->form_id)->toBe($this->form->id)
        ->and($submission->category?->slug)->toBe('reforma')
        ->and($submission->category_name)->toBe('Reforma')
        ->and($submission->consented_at)->not->toBeNull()
        ->and($submission->data[0])->toBe(['key' => 'nome', 'label' => 'Nome', 'value' => 'Ana Ribeiro'])
        ->and(array_column($submission->data, 'key'))->toBe(['nome', 'email', 'telefone', 'etapa', 'mensagem']);
});

it('stores "Outro" answers without a category', function (): void {
    $this->post(route('contact.store'), validAnswers(['category' => ContactCategory::OTHER_SLUG]))->assertRedirect(route('contact'));

    expect(FormSubmission::sole())
        ->contact_category_id->toBeNull()
        ->category_name->toBe('Outro');
});

it('validates the answers against the chosen form', function (): void {
    $answers = validAnswers(['category' => 'residencial']);
    $answers['answers']['nome'] = '';
    $answers['answers']['etapa'] = 'Inventada';
    $answers['answers']['email'] = 'sem-arroba';
    unset($answers['consent']);

    $this->from(route('contact'))
        ->post(route('contact.store'), $answers)
        ->assertRedirect(route('contact'))
        ->assertSessionHasErrors(['answers.nome', 'answers.etapa', 'answers.email', 'consent'])
        ->assertSessionDoesntHaveErrors(['answers.telefone']);

    expect(FormSubmission::count())->toBe(0);
});

it('requires one of the visible categories', function (string $category): void {
    ContactCategory::factory()->hidden()->create(['slug' => 'oculta']);

    $this->post(route('contact.store'), validAnswers(['category' => $category]))
        ->assertSessionHasErrors('category');
})->with(['', 'oculta', 'inexistente']);

it('pretends success to bots that fill the honeypot', function (): void {
    $this->post(route('contact.store'), ['website' => 'https://spam.example'])
        ->assertRedirect(route('contact'))
        ->assertSessionHas(ContactController::SUBMITTED_SESSION_KEY, '');

    expect(FormSubmission::count())->toBe(0)
        ->and(BlockedSubmission::sole()->reason)->toBe(BlockReason::Honeypot);
});

it('limits submissions per hour from the same address', function (): void {
    foreach (range(1, 5) as $attempt) {
        $this->post(route('contact.store'), validAnswers(['category' => 'reforma']));
    }

    $this->from(route('contact'))
        ->post(route('contact.store'), validAnswers(['category' => 'reforma']))
        ->assertRedirect(route('contact'))
        ->assertSessionHasErrors('form');

    expect(FormSubmission::count())->toBe(5)
        ->and(BlockedSubmission::sole())->reason->toBe(BlockReason::RateLimit)->category->toBe('reforma');
});

it('checks the Turnstile token when the keys are configured', function (bool $success): void {
    config(['services.turnstile.site_key' => 'site', 'services.turnstile.secret_key' => 'secret']);
    Http::fake([Turnstile::VERIFY_URL => Http::response(['success' => $success])]);

    $this->get(route('contact'))->assertSee('data-sitekey="site"', false);

    $response = $this->post(route('contact.store'), validAnswers(['category' => 'reforma', 'cf-turnstile-response' => 'token']));

    $success ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('cf-turnstile-response');
    expect(FormSubmission::count())->toBe($success ? 1 : 0)
        ->and(BlockedSubmission::where('reason', BlockReason::Turnstile)->count())->toBe($success ? 0 : 1);
    Http::assertSent(fn ($request): bool => $request['secret'] === 'secret' && $request['response'] === 'token');
})->with([true, false]);
