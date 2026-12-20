<?php

namespace App\Http\Controllers;

use App\Enums\SitePage;
use App\Models\Page;
use Illuminate\Http\Response;

/**
 * Pré-visualização do rascunho de uma página via link assinado (gerado no painel).
 */
class PagePreviewController extends Controller
{
    public function __invoke(SitePage $page): Response
    {
        $content = Page::for($page);

        return response()
            ->view("pages.{$page->value}", [
                'sections' => $content->visibleSections($content->draftContent()),
                'isPreview' => true,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
