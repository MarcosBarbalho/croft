<?php

use App\Enums\DeviceType;
use App\Enums\TrafficSource;
use App\Models\ContactCategory;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\PageView;
use App\Models\User;
use App\Settings\ContactSettings;

/**
 * Estatística própria de visitas: sem cookies e sem IP, só o site público.
 */
const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_4 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4 Mobile/15E148 Safari/604.1';

it('records a public page with its origin, device and location', function (): void {
    $this->withHeaders([
        'User-Agent' => IPHONE,
        'Referer' => 'https://www.google.com.br/',
        'CF-IPCountry' => 'BR',
        'CF-Region' => 'São Paulo',
        'CF-IPCity' => 'Campinas',
    ])->get('/sobre?utm_source=google')->assertOk();

    expect(PageView::sole())
        ->path->toBe('/sobre')
        ->route->toBe('about')
        ->source->toBe(TrafficSource::Search)
        ->referrer_host->toBe('google.com.br')
        ->utm_source->toBe('google')
        ->device->toBe(DeviceType::Mobile)
        ->browser->toBe('Safari')
        ->os->toBe('iOS')
        ->country->toBe('BR')
        ->city->toBe('Campinas')
        ->visitor->toHaveLength(64);
});

it('marks navigation inside the site as internal and keeps the same visitor', function (): void {
    $this->withHeaders(['User-Agent' => IPHONE])->get('/')->assertOk();
    $this->withHeaders(['User-Agent' => IPHONE, 'Referer' => 'http://localhost/'])->get('/sobre')->assertOk();

    [$first, $second] = PageView::oldest('id')->get();

    expect($first->source)->toBe(TrafficSource::Direct)
        ->and($second->source)->toBe(TrafficSource::Internal)
        ->and($second->referrer_host)->toBeNull()
        ->and($second->visitor)->toBe($first->visitor);
});

it('ignores bots, logged-in users, the panel, missing pages and form posts', function (): void {
    $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1)'])->get('/')->assertOk();
    $this->withHeaders(['User-Agent' => IPHONE, 'Sec-Purpose' => 'prefetch'])->get('/')->assertOk();
    $this->withHeaders(['User-Agent' => IPHONE])->get('/pagina-que-nao-existe')->assertNotFound();
    $this->actingAs(User::factory()->owner()->create())->get('/')->assertOk();

    expect(PageView::count())->toBe(0);
});

it('stores where the visitor came from on the submission', function (): void {
    $form = Form::factory()->create();
    app(ContactSettings::class)->fill(['form_id' => $form->id])->save();
    ContactCategory::query()->update(['form_id' => null]);
    $this->withHeaders(['User-Agent' => IPHONE]);

    $this->travelTo(now()->setTime(10, 0));
    $this->withHeader('Referer', 'https://l.instagram.com/')->get('/projetos')->assertOk();
    $this->travel(5)->minutes();
    $this->withHeader('Referer', 'http://localhost/projetos')->get('/contato')->assertOk();
    $this->travel(3)->minutes();

    $this->post(route('contact.store'), [
        'category' => 'reforma',
        'consent' => '1',
        'answers' => ['nome' => 'Ana', 'email' => 'ana@example.com', 'etapa' => 'Reforma', 'mensagem' => 'Oi'],
    ])->assertSessionHasNoErrors();

    expect(FormSubmission::sole())
        ->source->toBe(TrafficSource::Social)
        ->referrer_host->toBe('l.instagram.com')
        ->landing_path->toBe('/projetos')
        ->pages_viewed->toBe(2)
        ->minutes_to_submit->toBe(8)
        ->device->toBe(DeviceType::Mobile);
});
