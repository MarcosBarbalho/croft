<?php

use App\Http\Controllers\ContactController;
use App\Settings\ContactSettings;

it('shows the contact intro and an email invitation while there is no form', function (): void {
    app(ContactSettings::class)->fill(['email' => 'oi@example.com'])->save();

    $this->get(route('contact'))
        ->assertOk()
        ->assertSee(__('pages.defaults.contact.intro.title'))
        ->assertSee(__('pages.defaults.contact.intro.response_time'))
        ->assertSee('mailto:oi@example.com', false)
        ->assertDontSee(__('pages.defaults.contact.success.steps_title'));
});

it('shows the success screen with the sender first name after sending', function (): void {
    $this->withSession([ContactController::SUBMITTED_SESSION_KEY => 'Ana Ribeiro'])
        ->get(route('contact'))
        ->assertOk()
        ->assertSee('Recebemos seu contato, Ana!')
        ->assertSee(__('pages.defaults.contact.success.steps.0.title'));
});

it('drops the name placeholder when the sender name is unknown', function (): void {
    $this->withSession([ContactController::SUBMITTED_SESSION_KEY => ''])
        ->get(route('contact'))
        ->assertSee('Recebemos seu contato!')
        ->assertDontSee('{nome}');
});
