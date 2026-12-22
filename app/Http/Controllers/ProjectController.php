<?php

namespace App\Http\Controllers;

use App\Enums\ProjectCategory;
use App\Enums\SitePage;
use App\Models\Page;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    /** Três linhas do mosaico (destaque, trio, destaque espelhado) por página. */
    public const int PER_PAGE = 9;

    public function index(Request $request): View
    {
        $category = ProjectCategory::tryFrom((string) $request->query('categoria'));
        $published = Project::published();

        $projects = Project::published()
            ->when($category, fn ($query) => $query->where('category', $category))
            ->latest('published_at')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('pages.projects.index', [
            'sections' => Page::sectionsFor(SitePage::Projects),
            'projects' => $projects,
            'category' => $category,
            'counts' => (clone $published)->toBase()->selectRaw('category, count(*) as total')->groupBy('category')->pluck('total', 'category')->map(fn (mixed $total): int => is_numeric($total) ? (int) $total : 0),
            'years' => (clone $published)->toBase()->selectRaw('min(year) as first, max(year) as last')->first(),
        ]);
    }

    /**
     * Só projetos publicados (e com data alcançada) são acessíveis; o resto é 404.
     */
    public function show(string $slug): View
    {
        $project = Project::published()->where('slug', $slug)->firstOrFail();

        // Ordem da listagem (mais recente primeiro): "anterior" é o mais novo, "próximo" o mais antigo.
        $newer = Project::published()->where('published_at', '>', $project->published_at)->oldest('published_at')->first();
        $older = Project::published()->where('published_at', '<', $project->published_at)->latest('published_at')->first();

        return view('pages.projects.show', [
            'project' => $project,
            'previous' => $newer,
            'next' => $older ?? Project::published()->whereKeyNot($project->getKey())->latest('published_at')->first(),
            'sections' => Page::sectionsFor(SitePage::Projects),
            // Posts que contam o processo deste projeto.
            'posts' => $project->posts()->published()->with(['tags', 'media'])->latest('published_at')->get(),
            // Afins (sem relação direta), escolhidos no painel.
            'suggestedPosts' => $project->suggestedPosts(),
            'suggestedProjects' => $project->suggestedProjects(),
        ]);
    }
}
