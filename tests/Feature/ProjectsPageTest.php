<?php

use App\Enums\ProjectCategory;
use App\Enums\ProjectSituation;
use App\Http\Controllers\ProjectController;
use App\Models\Post;
use App\Models\Project;
use App\Support\Images\SectionImage;
use App\Support\Projects\GalleryRow;
use App\Support\Projects\ProjectGallery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('lists published projects with category filters and counts', function (): void {
    Project::factory()->published()->count(2)->create(['category' => ProjectCategory::Residential, 'year' => 2020]);
    Project::factory()->published()->create(['category' => ProjectCategory::Commercial, 'year' => 2025, 'title' => 'Loja Centro']);
    Project::factory()->create(['title' => 'Rascunho secreto']);

    $this->get(route('projects.index'))
        ->assertOk()
        ->assertSee(trans_choice('pages.projects.count', 3).' · 2020–2025')
        ->assertSee('categoria=residential', false)
        ->assertDontSee('categoria=interiors', false)
        ->assertDontSee('Rascunho secreto');

    $this->get(route('projects.index', ['categoria' => 'commercial']))
        ->assertSee('Loja Centro')
        ->assertSeeInOrder(['aria-current="page"', ProjectCategory::Commercial->getLabel()], false);
});

it('paginates the mosaic', function (): void {
    Project::factory()->published()->count(ProjectController::PER_PAGE + 1)->create();

    $this->get(route('projects.index'))->assertSee('rel="next"', false);
    $this->get(route('projects.index', ['page' => 2]))->assertOk()->assertSee('rel="prev"', false);
});

it('shows a project with its facts and the neighbours', function (): void {
    $older = Project::factory()->published()->create(['published_at' => now()->subDays(3), 'title' => 'Casa Antiga']);
    $project = Project::factory()->published()->create(['published_at' => now()->subDays(2), 'location' => 'Curitiba', 'area' => 280]);
    $newer = Project::factory()->published()->create(['published_at' => now()->subDay(), 'title' => 'Casa Nova']);

    $this->get(route('projects.show', $project->slug))
        ->assertOk()
        ->assertSee('Curitiba')
        ->assertSee('280 m²')
        ->assertSee(route('projects.show', $newer->slug))
        ->assertSeeInOrder([__('pages.projects.next'), 'Casa Antiga']);
});

it('wraps around to the newest project after the oldest', function (): void {
    $oldest = Project::factory()->published()->create(['published_at' => now()->subDays(2)]);
    Project::factory()->published()->create(['published_at' => now()->subDay(), 'title' => 'Mais Nova']);

    $this->get(route('projects.show', $oldest->slug))
        ->assertSeeInOrder([__('pages.projects.next'), 'Mais Nova']);
});

it('has no previous link on the newest project', function (): void {
    Project::factory()->published()->create(['published_at' => now()->subDay()]);
    $newest = Project::factory()->published()->create(['published_at' => now()->subMinute()]);

    $this->get(route('projects.show', $newest->slug))->assertDontSee(__('pages.projects.previous'));
});

it('shows the cover, the situation and the gallery rows', function (): void {
    Storage::fake(SectionImage::DISK);
    $photo = fn (string $alt): array => ['type' => 'photo', 'data' => ['image' => ['path' => app(SectionImage::class)->store(UploadedFile::fake()->image("{$alt}.jpg", 1600, 1000)), 'alt' => $alt, 'focus' => 'center'], 'caption' => "Legenda {$alt}"]];

    $project = Project::factory()->published()->create([
        'situation' => ProjectSituation::Completed,
        'cover' => ['path' => app(SectionImage::class)->store(UploadedFile::fake()->image('capa.jpg', 1600, 1000)), 'alt' => 'Fachada', 'focus' => 'center'],
        'gallery' => [
            $photo('Sala'),
            ['type' => 'video', 'data' => ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'title' => 'O processo', 'text' => '', 'caption' => '']],
            $photo('Escada'),
            $photo('Cozinha'),
            ['type' => 'video', 'data' => ['url' => 'https://example.com/nao-suportado']],
        ],
    ]);

    $this->get(route('projects.show', $project->slug))
        ->assertOk()
        ->assertSee('alt="Fachada"', false)
        ->assertSee(ProjectSituation::Completed->getLabel())
        ->assertSeeInOrder(['gallery-row--full', 'Legenda Sala', 'gallery-row--video', 'O processo', 'gallery-row--pair', 'Legenda Escada', 'Legenda Cozinha'], false)
        ->assertDontSee('example.com/nao-suportado');
});

it('groups gallery photos into the layout cycle', function (): void {
    Storage::fake(SectionImage::DISK);
    $path = app(SectionImage::class)->store(UploadedFile::fake()->image('foto.jpg', 800, 600));
    $photos = array_fill(0, 5, ['type' => 'photo', 'data' => ['image' => ['path' => $path, 'alt' => 'Foto']]]);
    $photos[] = ['type' => 'photo', 'data' => ['image' => ['path' => '../.env', 'alt' => 'Inválida']]];

    $layouts = array_map(fn (GalleryRow $row): string => $row->layout.':'.count($row->photos), ProjectGallery::rows($photos));

    // Ciclo larga → par → deslocada; a foto com caminho inválido é ignorada.
    expect($layouts)->toBe(['full:1', 'pair:2', 'offset:1', 'full:1']);
});

it('puts a before-and-after in its own row without advancing the cycle', function (): void {
    $image = ['path' => 'pages/0f8fad5b-d9cb-469f-a165-70867728950e-1280.webp', 'alt' => 'Foto'];
    $photo = ['type' => 'photo', 'data' => ['image' => $image]];

    $rows = ProjectGallery::rows([
        $photo,
        ['type' => 'compare', 'data' => ['before' => $image, 'after' => $image, 'before_label' => 'Obra']],
        ['type' => 'compare', 'data' => ['before' => $image]],
        $photo,
        $photo,
    ]);

    // O antes e depois sem a segunda foto é ignorado; o rótulo vazio usa o padrão.
    expect(array_map(fn (GalleryRow $row): string => $row->layout, $rows))->toBe(['full', 'compare', 'pair'])
        ->and($rows[1]->compare?->beforeLabel)->toBe('Obra')
        ->and($rows[1]->compare?->afterLabel)->toBe(__('projects.gallery.after_default'));
});

it('lists the published posts about the project', function (): void {
    $project = Project::factory()->published()->create();
    Post::factory()->published()->create(['title' => 'Como desenhamos a casa', 'project_id' => $project->id]);
    Post::factory()->create(['title' => 'Rascunho da casa', 'project_id' => $project->id]);

    $this->get(route('projects.show', $project->slug))
        ->assertOk()
        ->assertSee(__('pages.projects.posts_title'))
        ->assertSee('Como desenhamos a casa')
        ->assertDontSee('Rascunho da casa');
});

it('shows the suggested projects and posts in the chosen order', function (): void {
    $first = Project::factory()->published()->create(['title' => 'Primeiro afim']);
    $second = Project::factory()->published()->create(['title' => 'Segundo afim']);
    $post = Post::factory()->published()->create(['title' => 'Leitura afim']);
    $project = Project::factory()->published()->create([
        'suggested_project_ids' => [$second->id, $first->id],
        'suggested_post_ids' => [$post->id],
    ]);

    $this->get(route('projects.show', $project->slug))
        ->assertOk()
        ->assertSeeInOrder([__('pages.projects.suggested_projects'), 'Segundo afim', 'Primeiro afim', __('pages.projects.suggested_posts'), 'Leitura afim']);
});
