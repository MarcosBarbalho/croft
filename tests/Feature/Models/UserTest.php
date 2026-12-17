<?php

use App\Enums\Role;
use App\Models\User;
use Carbon\CarbonInterface;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

it('hashes the password when it is set', function (): void {
    $user = User::factory()->create(['password' => 'plain-password']);

    expect($user->password)->not->toBe('plain-password')
        ->and(Hash::check('plain-password', $user->password))->toBeTrue();
});

it('casts email_verified_at to a date', function (): void {
    $user = User::factory()->create()->fresh();

    expect($user?->email_verified_at)->toBeInstanceOf(CarbonInterface::class);
});

it('hides sensitive attributes when serialized', function (): void {
    $user = User::factory()->create();

    expect($user->toArray())->not->toHaveKeys(['password', 'remember_token']);
});

it('defaults to the owner role', function (): void {
    $user = User::factory()->create();

    expect($user->role)->toBe(Role::Owner)
        ->and($user->isOwner())->toBeTrue()
        ->and($user->isSupport())->toBeFalse();
});

it('defaults to the owner role at the database level', function (): void {
    DB::table('users')->insert([
        'name' => 'Raw User',
        'email' => 'raw@example.com',
        'password' => 'hash',
    ]);

    expect(User::query()->where('email', 'raw@example.com')->sole()->role)->toBe(Role::Owner);
});

it('casts the support role', function (): void {
    $user = User::factory()->support()->create();

    expect($user->fresh()?->role)->toBe(Role::Support)
        ->and($user->isSupport())->toBeTrue()
        ->and($user->isOwner())->toBeFalse();
});

it('does not allow the role to be mass assigned', function (): void {
    $user = new User(['role' => Role::Support]);

    expect($user->getAttributes())->not->toHaveKey('role');
});

it('allows every role to access the admin panel', function (Role $role): void {
    $user = User::factory()->state(['role' => $role])->make();

    expect($user->canAccessPanel(Filament::getPanel('admin')))->toBeTrue();
})->with(Role::cases());

it('denies access to any other panel', function (): void {
    $user = User::factory()->support()->make();

    expect($user->canAccessPanel(Panel::make()->id('other')))->toBeFalse();
});
