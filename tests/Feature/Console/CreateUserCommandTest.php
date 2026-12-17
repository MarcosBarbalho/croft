<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('creates a user answering the prompts', function (): void {
    $this->artisan('app:create-user')
        ->expectsQuestion('Name', 'Ana Souza')
        ->expectsQuestion('Email', 'ana@example.com')
        ->expectsQuestion('Password', 'Secret123')
        ->expectsQuestion('Confirm password', 'Secret123')
        ->expectsQuestion('Role', Role::Support->value)
        ->assertSuccessful();

    $user = User::sole();

    expect($user->email)->toBe('ana@example.com')
        ->and($user->role)->toBe(Role::Support)
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Hash::check('Secret123', $user->password))->toBeTrue();
});

it('creates a user from options', function (): void {
    $this->artisan('app:create-user', ['--name' => 'Ana', '--email' => 'ana@example.com', '--role' => 'owner'])
        ->expectsQuestion('Password', 'Secret123')
        ->expectsQuestion('Confirm password', 'Secret123')
        ->assertSuccessful();

    expect(User::sole()->role)->toBe(Role::Owner);
});

it('rejects an email already taken', function (): void {
    User::factory()->create(['email' => 'ana@example.com']);

    $this->artisan('app:create-user', ['--email' => 'ana@example.com'])
        ->expectsOutputToContain('email has already been taken')
        ->assertFailed();

    expect(User::count())->toBe(1);
});

it('rejects a weak password', function (): void {
    $this->artisan('app:create-user', ['--name' => 'Ana', '--email' => 'ana@example.com', '--role' => 'owner'])
        ->expectsQuestion('Password', 'secret')
        ->assertFailed();

    expect(User::count())->toBe(0);
});
