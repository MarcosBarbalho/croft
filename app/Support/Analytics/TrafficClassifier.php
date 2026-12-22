<?php

namespace App\Support\Analytics;

use App\Enums\TrafficSource;

/**
 * Classifica a origem da visita pelos parâmetros UTM e pelo site de onde veio.
 */
final class TrafficClassifier
{
    /** @var list<string> */
    private const array SEARCH = ['google.', 'bing.com', 'duckduckgo.com', 'search.yahoo.', 'yahoo.com', 'ecosia.org', 'yandex.', 'search.brave.com'];

    /** @var list<string> */
    private const array SOCIAL = ['instagram.com', 'facebook.com', 'fb.com', 'fb.me', 'linkedin.com', 'lnkd.in', 'pinterest.', 'pin.it', 't.co', 'twitter.com', 'x.com', 'youtube.com', 'youtu.be', 'tiktok.com', 'whatsapp.com', 'wa.me', 'threads.net'];

    /** @var list<string> */
    private const array EMAIL = ['mail.google.com', 'outlook.live.com', 'outlook.office.com', 'mail.yahoo.', 'webmail.'];

    /** @var list<string> */
    private const array EMAIL_MEDIUMS = ['email', 'e-mail', 'newsletter'];

    /** @var list<string> */
    private const array SOCIAL_MEDIUMS = ['social', 'social-media', 'bio', 'stories'];

    public static function classify(?string $referrerHost, ?string $siteHost, ?string $utmSource = null, ?string $utmMedium = null, ?string $utmCampaign = null): TrafficSource
    {
        $medium = strtolower((string) $utmMedium);

        if (in_array($medium, self::EMAIL_MEDIUMS, true)) {
            return TrafficSource::Email;
        }

        if (in_array($medium, self::SOCIAL_MEDIUMS, true)) {
            return TrafficSource::Social;
        }

        if (filled($utmCampaign) || in_array($medium, ['cpc', 'ppc', 'paid', 'ads'], true)) {
            return TrafficSource::Campaign;
        }

        $host = self::host($referrerHost);

        return match (true) {
            $host === null => filled($utmSource) ? self::fromName((string) $utmSource) : TrafficSource::Direct,
            $siteHost !== null && $host === self::host($siteHost) => TrafficSource::Internal,
            self::matches($host, self::EMAIL) => TrafficSource::Email,
            self::matches($host, self::SEARCH) => TrafficSource::Search,
            self::matches($host, self::SOCIAL) => TrafficSource::Social,
            default => TrafficSource::Referral,
        };
    }

    /**
     * Host sem "www." e sem porta, em minúsculas.
     */
    public static function host(?string $host): ?string
    {
        $host = strtolower(trim((string) $host));
        $host = preg_replace('/^www\./', '', (string) preg_replace('/:\d+$/', '', $host));

        return $host === '' || $host === null ? null : $host;
    }

    /**
     * Só o utm_source, sem site de origem (ex.: link no aplicativo do Instagram).
     */
    private static function fromName(string $source): TrafficSource
    {
        $source = strtolower($source);

        return match (true) {
            str_contains($source, 'instagram'), str_contains($source, 'facebook'), str_contains($source, 'linkedin'),
            str_contains($source, 'pinterest'), str_contains($source, 'whatsapp'), str_contains($source, 'youtube') => TrafficSource::Social,
            str_contains($source, 'google'), str_contains($source, 'bing') => TrafficSource::Search,
            str_contains($source, 'mail'), str_contains($source, 'newsletter') => TrafficSource::Email,
            default => TrafficSource::Referral,
        };
    }

    /**
     * O host é o domínio listado ou um subdomínio dele. "google." vale para qualquer
     * terminação (google.com, google.com.br…).
     *
     * @param  list<string>  $domains
     */
    private static function matches(string $host, array $domains): bool
    {
        foreach ($domains as $domain) {
            $matches = str_ends_with($domain, '.')
                ? str_starts_with($host, $domain) || str_contains($host, '.'.$domain)
                : $host === $domain || str_ends_with($host, '.'.$domain);

            if ($matches) {
                return true;
            }
        }

        return false;
    }
}
