<?php

use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use App\Models\Project;
use App\Models\Tag;
use App\Settings\ArchitectSettings;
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

    // O mais recente vira o destaque, com a capa grande.
    $this->get(route('posts.index'))->assertSee($post->coverUrl('large'));
    $this->get(route('posts.show', $post->slug))->assertSee($post->coverUrl('large'));
});

it('lays out the first page as feature, two cards and rows', function (): void {
    $posts = Post::factory()->published()->count(4)->sequence(fn ($sequence) => ['published_at' => now()->subDays($sequence->index + 1)])->create();

    $this->get(route('posts.index'))
        ->assertOk()
        ->assertSee('class="post-feature"', false)
        ->assertSee('class="post-card"', false)
        ->assertSeeInOrder([$posts[0]->title, $posts[1]->title, $posts[2]->title, __('pages.blog.more'), $posts[3]->title]);
});

it('filters by tag with a menu showing the active tag and post counts', function (): void {
    $tag = Tag::factory()->create(['name' => 'Materiais']);
    $tagged = Post::factory()->published()->create(['title' => 'Sobre pedra']);
    $tagged->tags()->attach($tag);
    Post::factory()->published()->create(['title' => 'Outro assunto']);

    $this->get(route('posts.tag', $tag->slug))
        ->assertOk()
        ->assertSee('Sobre pedra')
        ->assertDontSee('Outro assunto')
        ->assertSeeInOrder(['tag-filter__value', 'Materiais', 'aria-current="page"', 'Materiais', 'tag-filter__count">1<'], false)
        ->assertSee(__('pages.blog.clear_filter'));

    $this->get(route('posts.index'))
        ->assertSeeInOrder(['tag-filter__value', __('pages.blog.all'), 'aria-current="page"', 'tag-filter__count">2<'], false)
        ->assertDontSee(__('pages.blog.clear_filter'));
});

it('shows the reading time, the author box and related posts on a post', function (): void {
    app(ArchitectSettings::class)->fill(['name' => 'Ana Croft'])->save();
    $post = Post::factory()->published()->create(['content' => '<p>'.str_repeat('palavra ', 450).'</p>']);
    Post::factory()->published()->create(['title' => 'Leia também']);

    $this->get(route('posts.show', $post->slug))
        ->assertSee(trans_choice('pages.blog.reading_time', 3))
        ->assertSee('Ana Croft')
        ->assertSeeInOrder([__('pages.blog.related'), 'Leia também']);
});

it('shows the related project only while it is published', function (): void {
    $project = Project::factory()->published()->create(['title' => 'Casa do Lago']);
    $draft = Project::factory()->create(['title' => 'Casa Secreta']);
    $post = Post::factory()->published()->create(['project_id' => $project->id]);
    $other = Post::factory()->published()->create(['project_id' => $draft->id]);

    $this->get(route('posts.show', $post->slug))
        ->assertOk()
        ->assertSee(__('pages.blog.related_project'))
        ->assertSee(route('projects.show', $project->slug), false);

    $this->get(route('posts.show', $other->slug))
        ->assertOk()
        ->assertDontSee('Casa Secreta');
});

it('uses the suggested posts in "Continue reading" and shows the suggested projects', function (): void {
    $suggestedPost = Post::factory()->published()->create(['title' => 'Post afim']);
    Post::factory()->published()->create(['title' => 'Post mais recente', 'published_at' => now()]);
    $draftProject = Project::factory()->create(['title' => 'Projeto rascunho']);
    $suggestedProject = Project::factory()->published()->create(['title' => 'Projeto afim']);
    $post = Post::factory()->published()->create([
        'suggested_post_ids' => [$suggestedPost->id],
        'suggested_project_ids' => [$draftProject->id, $suggestedProject->id],
    ]);

    $this->get(route('posts.show', $post->slug))
        ->assertOk()
        ->assertSee('Post afim')
        ->assertDontSee('Post mais recente')
        ->assertSee(__('pages.blog.suggested_projects'))
        ->assertSee('Projeto afim')
        ->assertDontSee('Projeto rascunho');
});
