<?php

use App\Enums\PublicationStatus;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Models\Post;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->actingAs(User::factory()->owner()->create());
});

it('lets the owner list posts', function (): void {
    $this->get('/admin/posts')->assertOk();
});

it('creates a post with tags and logs the tags', function (): void {
    $tag = Tag::factory()->create(['name' => 'Interiores']);

    Livewire::test(CreatePost::class)
        ->fillForm([
            'title' => 'Casa no campo',
            'slug' => 'casa-no-campo',
            'content' => '<p>Texto</p>',
            'status' => PublicationStatus::Draft->value,
            'tags' => [$tag->id],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $post = Post::where('slug', 'casa-no-campo')->sole();

    expect($post->tags->pluck('id')->all())->toBe([$tag->id])
        ->and(Activity::where('event', 'tags_updated')->whereMorphedTo('subject', $post)->sole()->properties['attributes'])
        ->toBe(['tags' => 'Interiores']);
});

it('suggests the slug from the title on creation', function (): void {
    Livewire::test(CreatePost::class)
        ->fillForm(['title' => 'Reforma do Apartamento'])
        ->assertSchemaStateSet(['slug' => 'reforma-do-apartamento']);
});

it('rejects a duplicated or malformed slug', function (): void {
    Post::factory()->create(['slug' => 'existente']);

    Livewire::test(CreatePost::class)
        ->fillForm(['title' => 'Outro', 'slug' => 'existente', 'status' => PublicationStatus::Draft->value])
        ->call('create')
        ->assertHasFormErrors(['slug' => 'unique']);

    Livewire::test(CreatePost::class)
        ->fillForm(['title' => 'Outro', 'slug' => 'Com Espaço', 'status' => PublicationStatus::Draft->value])
        ->call('create')
        ->assertHasFormErrors(['slug' => 'regex']);
});

it('requires a publication date to publish', function (): void {
    $post = Post::factory()->draft()->create();

    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
        ->fillForm(['status' => PublicationStatus::Published->value, 'published_at' => null])
        ->call('save')
        ->assertHasFormErrors(['published_at' => 'required']);
});

it('fills the publication date when publishing without one', function (): void {
    $post = Post::factory()->draft()->create();

    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
        ->fillForm(['status' => PublicationStatus::Published->value])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($post->fresh()?->published_at)->not->toBeNull();
});

it('uploads a cover and generates the WebP versions', function (): void {
    Storage::fake('public');

    Livewire::test(CreatePost::class)
        ->fillForm([
            'title' => 'Casa com capa',
            'slug' => 'casa-com-capa',
            'status' => PublicationStatus::Draft->value,
            'cover' => UploadedFile::fake()->image('capa.jpg', 2400, 1500),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $cover = Post::sole()->getFirstMedia(Post::COVER);

    expect($cover)->not->toBeNull()
        ->and($cover->hasGeneratedConversion('card'))->toBeTrue()
        ->and(Post::sole()->coverUrl('card'))->toEndWith('.webp');
});

it('saves suggested posts and projects, without suggesting the post itself', function (): void {
    $post = Post::factory()->create();
    $other = Post::factory()->create();
    $project = Project::factory()->create();

    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
        ->assertFormFieldExists('suggested_post_ids', fn ($field): bool => ! array_key_exists($post->id, $field->getOptions()))
        ->fillForm(['suggested_post_ids' => [$other->id], 'suggested_project_ids' => [$project->id]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($post->fresh()->suggested_post_ids)->toBe([$other->id])
        ->and($post->fresh()->suggested_project_ids)->toBe([$project->id]);
});
