<?php

use App\Enums\Role;
use App\Models\User;

it('redirects guests from the panel to the login page', function (): void {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('renders the panel login page', function (): void {
    $this->get('/admin/login')->assertOk();
});

it('lets every role open the panel dashboard', function (Role $role): void {
    $user = User::factory()->state(['role' => $role])->create();

    $this->actingAs($user)->get('/admin')->assertOk();
})->with(Role::cases());
