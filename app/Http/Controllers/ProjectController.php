<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(): View
    {
        return view('pages.projects.index');
    }

    /**
     * Só projetos publicados (e com data alcançada) são acessíveis; o resto é 404.
     */
    public function show(string $slug): View
    {
        $project = Project::published()->where('slug', $slug)->firstOrFail();

        return view('pages.projects.show', ['project' => $project]);
    }
}
