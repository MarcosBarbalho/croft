<?php

namespace App\Http\Middleware;

use App\Settings\LayoutSettings;
use App\Support\Pages\PagePreview;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Páginas desligadas no painel (Projetos, Blog, Sobre) respondem 404, exceto na
 * pré-visualização assinada do rascunho.
 */
class EnsurePageIsEnabled
{
    public function __construct(private LayoutSettings $layout) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $page): Response
    {
        abort_unless($this->layout->isEnabled($page) || app(PagePreview::class)->active, 404);

        return $next($request);
    }
}
