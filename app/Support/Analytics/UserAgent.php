<?php

namespace App\Support\Analytics;

use App\Enums\DeviceType;

/**
 * Leitura simples do User-Agent: robô ou pessoa, tipo de aparelho, navegador e
 * sistema. Sem biblioteca: só os casos que importam para as estatísticas.
 */
final readonly class UserAgent
{
    private const string BOTS = '/bot|crawl|spider|slurp|facebookexternalhit|embedly|preview|monitor|lighthouse|headless|python|curl|wget|httpclient|okhttp|axios|go-http|java\//i';

    public function __construct(
        public bool $isBot,
        public DeviceType $device,
        public ?string $browser,
        public ?string $os,
    ) {}

    public static function parse(?string $userAgent): self
    {
        $userAgent = (string) $userAgent;

        return new self(
            isBot: $userAgent === '' || preg_match(self::BOTS, $userAgent) === 1,
            device: self::device($userAgent),
            browser: self::browser($userAgent),
            os: self::os($userAgent),
        );
    }

    private static function device(string $userAgent): DeviceType
    {
        return match (true) {
            preg_match('/ipad|tablet|kindle|silk|(android(?!.*mobile))/i', $userAgent) === 1 => DeviceType::Tablet,
            preg_match('/mobile|iphone|ipod|android|windows phone/i', $userAgent) === 1 => DeviceType::Mobile,
            default => DeviceType::Desktop,
        };
    }

    private static function browser(string $userAgent): ?string
    {
        // A ordem importa: Edge, Opera e Samsung também dizem "Chrome"; o Chrome diz "Safari".
        return match (true) {
            str_contains($userAgent, 'Instagram') => 'Instagram',
            str_contains($userAgent, 'FBAN') || str_contains($userAgent, 'FBAV') => 'Facebook',
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'OPR/') => 'Opera',
            str_contains($userAgent, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($userAgent, 'Firefox/') || str_contains($userAgent, 'FxiOS') => 'Firefox',
            str_contains($userAgent, 'Chrome/') || str_contains($userAgent, 'CriOS') => 'Chrome',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => null,
        };
    }

    private static function os(string $userAgent): ?string
    {
        return match (true) {
            preg_match('/iphone|ipad|ipod/i', $userAgent) === 1 => 'iOS',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Mac OS X') || str_contains($userAgent, 'Macintosh') => 'macOS',
            str_contains($userAgent, 'CrOS') => 'ChromeOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => null,
        };
    }
}
