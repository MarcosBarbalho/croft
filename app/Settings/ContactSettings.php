<?php

namespace App\Settings;

use App\Support\SocialLink;
use Spatie\LaravelSettings\Settings;

/**
 * Contato público do site: só email e redes sociais (sem telefone ou endereço).
 */
class ContactSettings extends Settings
{
    public ?string $email;

    public ?string $client_area_url;

    /** Formulário de triagem mostrado na página Contato. */
    public ?int $form_id;

    /**
     * Só phpstan-var: o laravel-settings lê a tag var comum para converter tipos.
     *
     * @phpstan-var list<array<string, mixed>>
     */
    public array $social_links;

    public static function group(): string
    {
        return 'contact';
    }

    /**
     * Redes visíveis e válidas, na ordem definida no painel.
     *
     * @return list<SocialLink>
     */
    public function visibleSocialLinks(): array
    {
        $links = collect($this->social_links)
            ->map(fn (array $item): ?SocialLink => SocialLink::fromArray($item))
            ->filter(fn (?SocialLink $link): bool => $link !== null && $link->visible)
            ->all();

        return array_values($links);
    }
}
