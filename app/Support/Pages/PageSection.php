<?php

namespace App\Support\Pages;

/**
 * Seção visível pronta para a view: qual partial incluir e com quais dados.
 */
final readonly class PageSection
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $key,
        public string $view,
        public array $data,
    ) {}
}
