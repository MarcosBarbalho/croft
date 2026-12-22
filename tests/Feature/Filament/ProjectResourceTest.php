<?php

use App\Enums\ProjectSituation;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Models\Post;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::factory()->owner()->create());
});

it('lets the owner list projects', function (): void {
    Project::factory()->create(['title' => 'Casa Jardim']);

    $this->get('/admin/projects')->assertOk()->assertSee('Casa Jardim');
});

it('creates a project with facts and a video in the gallery', function (): void {
    Http::fake(['*' => Http::response('jpeg-bytes', 200, ['Content-Type' => 'image/jpeg'])]);

    Livewire::test(CreateProject::class)
        ->fillForm([
            'title' => 'Casa Pátio',
            'slug' => 'casa-patio',
            'status' => PublicationStatus::Draft->value,
            'situation' => ProjectSituation::UnderConstruction->value,
            'gallery' => [
                ['type' => 'video', 'data' => ['url' => 'https://youtu.be/dQw4w9WgXcQ', 'title' => 'Obra']],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $project = Project::where('slug', 'casa-patio')->sole();

    expect($project->situation)->toBe(ProjectSituation::UnderConstruction)
        ->and($project->gallery[0]['type'])->toBe('video');
    Http::assertSentCount(1);
});

it('rejects an unsupported video link', function (): void {
    $project = Project::factory()->create();

    Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
        ->fillForm(['gallery' => [['type' => 'video', 'data' => ['url' => 'https://example.com/video']]]])
        ->call('save')
        ->assertHasFormErrors();
});

it('keeps permanent deletion for support only', function (): void {
    $project = Project::factory()->create();
    $project->delete();

    Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
        ->assertActionHidden('forceDelete');
});

it('associates posts from the project form and lists them in both tables', function (): void {
    $project = Project::factory()->create(['title' => 'Casa Jardim']);
    $other = Project::factory()->create(['title' => 'Casa Outra']);
    $kept = Post::factory()->create(['title' => 'Post mantido', 'project_id' => $project->id]);
    $removed = Post::factory()->create(['title' => 'Post removido', 'project_id' => $project->id]);
    $moved = Post::factory()->create(['title' => 'Post movido', 'project_id' => $other->id]);

    Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
        ->assertFormSet(['related_posts' => [$kept->id, $removed->id]])
        ->fillForm(['related_posts' => [$kept->id, $moved->id]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($kept->fresh()->project_id)->toBe($project->id)
        ->and($moved->fresh()->project_id)->toBe($project->id)
        ->and($removed->fresh()->project_id)->toBeNull();

    $this->get('/admin/projects')->assertSee('Post movido');
    $this->get('/admin/posts')->assertSeeInOrder(['Post movido', 'Casa Jardim']);
});
