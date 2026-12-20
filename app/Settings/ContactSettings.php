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

    // Itens com network, url, label, icon e visible. Sem docblock @var: o
    // laravel-settings o usaria para converter tipos e não aceita shapes nem mixed.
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
        return collect($this->social_links)
            ->map(fn (mixed $item): ?SocialLink => is_array($item) ? SocialLink::fromArray($item) : null)
            ->filter(fn (?SocialLink $link): bool => $link !== null && $link->visible)
            ->values()
            ->all();
    }
}
