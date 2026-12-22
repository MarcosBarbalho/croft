<?php

namespace App\Http\Middleware;

use App\Enums\TrafficSource;
use App\Models\PageView;
use App\Support\Analytics\TrafficClassifier;
use App\Support\Analytics\UserAgent;
use App\Support\Analytics\Visitor;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Estatística própria de visitas, sem cookies: registra cada página do site público
 * aberta por uma pessoa. Ficam de fora robôs, pré-carregamentos, prévias, o painel e
 * quem está logado nele (o próprio escritório). País, região e cidade vêm dos cabeçalhos
 * da Cloudflare, quando presentes.
 */
class RecordPageView
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->shouldRecord($request, $response)) {
            // Estatística nunca derruba a página.
            rescue(fn () => $this->record($request), report: true);
        }

        return $response;
    }

    private function shouldRecord(Request $request, Response $response): bool
    {
        $route = $request->route()?->getName();

        return $request->isMethod('GET')
            && $response->getStatusCode() === Response::HTTP_OK
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && ! $request->hasHeader('X-Livewire')
            && ! in_array(strtolower((string) ($request->header('Sec-Purpose') ?? $request->header('Purpose'))), ['prefetch', 'prerender'], true)
            && ($route === null || ! Str::startsWith($route, ['filament.', 'livewire.', 'posts.preview']))
            // Prévias (links assinados do painel) não são visitas.
            && ! $request->has('preview')
            && ! $request->is('admin', 'admin/*')
            && $request->user() === null
            && ! UserAgent::parse($request->userAgent())->isBot;
    }

    private function record(Request $request): void
    {
        $agent = UserAgent::parse($request->userAgent());
        $referrer = $request->headers->get('referer');
        $referrerHost = $referrer === null ? null : TrafficClassifier::host(parse_url($referrer, PHP_URL_HOST) ?: null);
        $utm = fn (string $key): ?string => Str::limit(trim((string) $request->query("utm_{$key}")), 100, '') ?: null;
        $source = TrafficClassifier::classify($referrerHost, $request->getHost(), $utm('source'), $utm('medium'), $utm('campaign'));
        $country = strtoupper((string) $request->header('CF-IPCountry'));

        PageView::create([
            'visitor' => Visitor::hash($request),
            'path' => Str::limit('/'.ltrim($request->path(), '/'), 255, ''),
            'route' => $request->route()?->getName(),
            'source' => $source,
            // Navegação interna não guarda o próprio site como origem.
            'referrer_host' => $source === TrafficSource::Internal ? null : $referrerHost,
            'utm_source' => $utm('source'),
            'utm_medium' => $utm('medium'),
            'utm_campaign' => $utm('campaign'),
            'device' => $agent->device,
            'browser' => $agent->browser,
            'os' => $agent->os,
            'country' => preg_match('/^[A-Z]{2}$/', $country) === 1 && $country !== 'XX' ? $country : null,
            'region' => Str::limit((string) $request->header('CF-Region'), 100, '') ?: null,
            'city' => Str::limit((string) $request->header('CF-IPCity'), 100, '') ?: null,
            'created_at' => now(),
        ]);
    }
}
