<?php

use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

it('logs user changes without sensitive attributes', function (): void {
    $support = User::factory()->support()->withMultiFactorAuthentication()->create();
    $owner = User::factory()->owner()->create(['name' => 'Ana']);

    $this->actingAs($support);

    Livewire::test(EditUser::class, ['record' => $owner->getRouteKey()])
        ->fillForm(['name' => 'Ana Souza', 'password' => 'NewSecret123'])
        ->call('save')
        ->assertHasNoFormErrors();

    $activity = Activity::where('event', 'updated')->whereMorphedTo('subject', $owner)->sole();

    expect($activity->causer->is($support))->toBeTrue()
        ->and($activity->properties['old'])->toBe(['name' => 'Ana'])
        ->and($activity->properties['attributes'])->toBe(['name' => 'Ana Souza']);
});

it('logs login, logout and failed login attempts', function (): void {
    $user = User::factory()->create();

    Auth::attempt(['email' => $user->email, 'password' => 'wrong-password']);
    Auth::login($user);
    Auth::logout();

    $activities = Activity::inLog('auth')->oldest('id')->get();

    expect($activities->pluck('event')->all())->toBe(['login_failed', 'login', 'logout'])
        ->and($activities[0]->properties['email'])->toBe($user->email)
        ->and($activities[0]->subject->is($user))->toBeTrue()
        ->and($activities[0]->causer)->toBeNull()
        ->and($activities[1]->causer->is($user))->toBeTrue()
        ->and($activities[2]->properties['ip'])->toBe('127.0.0.1');
});

it('shows the audit log to support only', function (): void {
    $this->actingAs(User::factory()->support()->withMultiFactorAuthentication()->create())
        ->get('/admin/activities')
        ->assertOk();

    $this->actingAs(User::factory()->owner()->create())
        ->get('/admin/activities')
        ->assertForbidden();
});
