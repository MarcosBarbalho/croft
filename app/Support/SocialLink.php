<?php

namespace App\Support;

use App\Enums\SocialNetwork;
use Illuminate\Support\Facades\Storage;

/**
 * Uma rede social da lista do cliente, já validada para exibição.
 */
final readonly class SocialLink
{
    public const string ICON_DIRECTORY = 'social-icons';

    public function __construct(
        public SocialNetwork $network,
        public string $url,
        public string $label,
        public ?string $iconUrl,
        public bool $visible,
    ) {}

    /**
     * @param  array<array-key, mixed>  $item
     */
    public static function fromArray(array $item): ?self
    {
        $network = SocialNetwork::tryFrom(Value::string($item['network'] ?? null));
        $url = trim(Value::string($item['url'] ?? null));

        // Só links http(s): bloqueia "javascript:" e afins.
        if ($network === null || ! preg_match('#^https?://#i', $url)) {
            return null;
        }

        $label = trim(Value::string($item['label'] ?? null));

        return new self(
            network: $network,
            url: $url,
            label: $label !== '' ? $label : $network->getLabel(),
            iconUrl: $network === SocialNetwork::Other ? self::iconUrl($item['icon'] ?? null) : null,
            visible: (bool) ($item['visible'] ?? true),
        );
    }

    /**
     * URL do ícone enviado, só se o caminho for da pasta de ícones (evita HTML adulterado).
     */
    private static function iconUrl(mixed $path): ?string
    {
        if (! is_string($path) || ! preg_match('#^'.self::ICON_DIRECTORY.'/[\w.-]+\.svg$#', $path)) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }
}
