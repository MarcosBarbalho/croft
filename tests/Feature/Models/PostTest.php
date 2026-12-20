<?php

use App\Enums\PublicationStatus;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;

it('only exposes published posts whose date has arrived', function (): void {
    $visible = Post::factory()->published()->create();
    Post::factory()->draft()->create();
    Post::factory()->scheduled()->create();

    expect(Post::published()->pluck('id')->all())->toBe([$visible->id]);
});

it('treats a published post with a future date as scheduled', function (): void {
    expect(Post::factory()->scheduled()->make()->isScheduled())->toBeTrue()
        ->and(Post::factory()->published()->make()->isScheduled())->toBeFalse()
        ->and(Post::factory()->draft()->make()->isScheduled())->toBeFalse();
});

it('casts the status to the enum', function (): void {
    expect(Post::factory()->create()->fresh()?->status)->toBe(PublicationStatus::Draft);
});

it('attaches tags and detaches them when the tag is deleted', function (): void {
    $post = Post::factory()->create();
    $tag = Tag::factory()->create();

    $post->tags()->attach($tag);
    expect($post->tags()->pluck('tags.id')->all())->toBe([$tag->id]);

    $tag->delete();
    expect($post->tags()->count())->toBe(0);
});

it('moves deleted posts to the trash', function (): void {
    $post = Post::factory()->create();

    $post->delete();

    expect(Post::count())->toBe(0)
        ->and(Post::withTrashed()->count())->toBe(1);
});

it('lets only support delete a post permanently', function (): void {
    $post = Post::factory()->create();

    expect(User::factory()->support()->make()->can('forceDelete', $post))->toBeTrue()
        ->and(User::factory()->owner()->make()->can('forceDelete', $post))->toBeFalse()
        ->and(User::factory()->owner()->make()->can('restore', $post))->toBeTrue();
});
