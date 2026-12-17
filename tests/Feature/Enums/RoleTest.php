<?php

use App\Enums\Role;

it('translates role labels to Portuguese', function (Role $role, string $label): void {
    app()->setLocale('pt_BR');

    expect($role->getLabel())->toBe($label);
})->with([
    [Role::Owner, 'Dono'],
    [Role::Support, 'Suporte'],
]);

it('translates role labels to English', function (Role $role, string $label): void {
    app()->setLocale('en');

    expect($role->getLabel())->toBe($label);
})->with([
    [Role::Owner, 'Owner'],
    [Role::Support, 'Support'],
]);
