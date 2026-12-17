<?php

use App\Models\User;

it('redirects guests from the panel to the login page', function (): void {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('renders the panel login page', function (): void {
    $this->get('/admin/login')->assertOk();
});

it('renders the password reset request page', function (): void {
    $this->get('/admin/password-reset/request')->assertOk();
});

it('lets the owner open the panel without multi-factor authentication', function (): void {
    $this->actingAs(User::factory()->owner()->create())->get('/admin')->assertOk();
});

it('renders the profile page', function (): void {
    $this->actingAs(User::factory()->owner()->create())->get('/admin/profile')->assertOk();
});

it('forces support without multi-factor authentication to set it up', function (): void {
    $this->actingAs(User::factory()->support()->create())
        ->get('/admin')
        ->assertRedirect('/admin/multi-factor-authentication/set-up');
});

it('lets support with multi-factor authentication open the panel', function (): void {
    $this->actingAs(User::factory()->support()->withMultiFactorAuthentication()->create())
        ->get('/admin')
        ->assertOk();
});
