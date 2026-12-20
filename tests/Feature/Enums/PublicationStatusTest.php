<?php

use App\Enums\PublicationStatus;

it('translates publication status labels to Portuguese', function (PublicationStatus $status, string $label): void {
    app()->setLocale('pt_BR');

    expect($status->getLabel())->toBe($label);
})->with([
    [PublicationStatus::Draft, 'Rascunho'],
    [PublicationStatus::Published, 'Publicado'],
]);
