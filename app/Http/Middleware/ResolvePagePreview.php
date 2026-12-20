<?php

namespace App\Http\Middleware;

use App\Support\Pages\PagePreview;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Links "?preview=1" assinados no painel mostram o rascunho das páginas na URL
 * real, mesmo com a página desligada. Sem assinatura válida, o parâmetro é ignorado.
 */
class ResolvePagePreview
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $preview = $request->boolean('preview') && $request->hasValidSignature();
        app(PagePreview::class)->active = $preview;

        $response = $next($request);

        if ($preview) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
