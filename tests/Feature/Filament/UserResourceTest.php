<?php

use App\Enums\Role;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->support = User::factory()->support()->withMultiFactorAuthentication()->create();
});

it('lets support list users', function (): void {
    $this->actingAs($this->support)->get('/admin/users')->assertOk();
});

it('forbids the owner from managing users', function (): void {
    $this->actingAs(User::factory()->owner()->create())->get('/admin/users')->assertForbidden();
});

it('lets support create a user', function (): void {
    $this->actingAs($this->support);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'role' => Role::Owner->value,
            'password' => 'Secret123',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $user = User::where('email', 'ana@example.com')->sole();

    expect($user->role)->toBe(Role::Owner)
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Hash::check('Secret123', $user->password))->toBeTrue();
});

it('lets support change the role of a user', function (): void {
    $this->actingAs($this->support);
    $owner = User::factory()->owner()->create();

    Livewire::test(EditUser::class, ['record' => $owner->getRouteKey()])
        ->fillForm(['role' => Role::Support->value])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($owner->fresh()->role)->toBe(Role::Support);
});

it('does not let support delete their own account', function (): void {
    $this->actingAs($this->support);

    Livewire::test(EditUser::class, ['record' => $this->support->getRouteKey()])
        ->assertActionHidden(DeleteAction::class);
});
