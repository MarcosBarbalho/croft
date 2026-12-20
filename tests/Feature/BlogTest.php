<?php

use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('lists only published posts, newest first', function (): void {
    $older = Post::factory()->published()->create(['published_at' => now()->subMonth()]);
    $newer = Post::factory()->published()->create(['published_at' => now()->subDay()]);
    $draft = Post::factory()->draft()->create();
    $scheduled = Post::factory()->scheduled()->create();

    $this->get(route('posts.index'))
        ->assertOk()
        ->assertSeeInOrder([$newer->title, $older->title])
        ->assertDontSee($draft->title)
        ->assertDontSee($scheduled->title);
});

it('paginates the listing with nine posts per page', function (): void {
    Post::factory(10)->published()->create();

    $this->get(route('posts.index'))->assertViewHas('posts', fn ($posts): bool => $posts->count() === 9);
    $this->get(route('posts.index', ['page' => 2]))->assertViewHas('posts', fn ($posts): bool => $posts->count() === 1);
});

it('lists the posts of a tag', function (): void {
    $tag = Tag::factory()->create();
    $tagged = Post::factory()->published()->hasAttached($tag)->create();
    $other = Post::factory()->published()->create();

    $this->get(route('posts.tag', $tag->slug))
        ->assertOk()
        ->assertSee($tagged->title)
        ->assertDontSee($other->title);

    $this->get(route('posts.tag', 'nao-existe'))->assertNotFound();
});

it('strips unsafe HTML from the post content', function (): void {
    $post = Post::factory()->published()->create([
        'content' => '<p>Seguro</p><script>alert(1)</script><iframe src="https://example.com"></iframe>',
    ]);

    $this->get(route('posts.show', $post->slug))
        ->assertOk()
        ->assertSee('Seguro')
        // O layout tem um <script> próprio (classe "js"): confere o script do conteúdo.
        ->assertDontSee('alert(1)', false)
        ->assertDontSee('<iframe', false);
});

it('previews a draft through a signed link only', function (): void {
    $draft = Post::factory()->draft()->create();

    $this->get(PostResource::previewUrl($draft))
        ->assertOk()
        ->assertSee($draft->title)
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    $this->get(route('posts.preview', $draft))->assertForbidden();
});

it('shows the cover in the listing and on the post page', function (): void {
    Storage::fake('public');
    $post = Post::factory()->published()->create();
    $post->addMedia(UploadedFile::fake()->image('capa.jpg', 1920, 1200))->toMediaCollection(Post::COVER);

    $this->get(route('posts.index'))->assertSee($post->coverUrl('card'));
    $this->get(route('posts.show', $post->slug))->assertSee($post->coverUrl('large'));
});
