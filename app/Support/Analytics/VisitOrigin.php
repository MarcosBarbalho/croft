<?php

namespace App\Support\Analytics;

use App\Enums\TrafficSource;
use App\Models\PageView;

/**
 * Origem de um envio a partir das visitas do mesmo dia do visitante: de onde veio
 * (primeira página com origem externa, ou a primeira de todas), por onde entrou,
 * quantas páginas viu e quantos minutos levou até enviar.
 */
final class VisitOrigin
{
    /**
     * @return array<string, mixed> colunas de form_submissions (vazio sem visitas registradas)
     */
    public static function for(string $visitor): array
    {
        $views = PageView::query()
            ->where('visitor', $visitor)
            ->where('created_at', '>=', now()->startOfDay())
            ->oldest('created_at')
            ->oldest('id')
            ->get();

        $first = $views->first();

        if ($first === null) {
            return [];
        }

        $origin = $views->first(fn (PageView $view): bool => $view->source !== TrafficSource::Internal) ?? $first;

        return [
            'source' => $origin->source === TrafficSource::Internal ? TrafficSource::Direct : $origin->source,
            'referrer_host' => $origin->referrer_host,
            'utm_source' => $origin->utm_source,
            'utm_medium' => $origin->utm_medium,
            'utm_campaign' => $origin->utm_campaign,
            'landing_path' => $first->path,
            'pages_viewed' => $views->count(),
            'minutes_to_submit' => (int) $first->created_at->diffInMinutes(now(), true),
            'device' => $first->device,
            'country' => $first->country,
            'city' => $first->city,
        ];
    }
}
