<?php

use App\Enums\PostStatus;

it('translates post status labels to Portuguese', function (PostStatus $status, string $label): void {
    app()->setLocale('pt_BR');

    expect($status->getLabel())->toBe($label);
})->with([
    [PostStatus::Draft, 'Rascunho'],
    [PostStatus::Published, 'Publicado'],
]);
