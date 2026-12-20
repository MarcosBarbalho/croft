<?php

use App\Enums\SitePage;
use App\Models\Page;
use App\Support\Images\SectionImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('fills missing sections and fields with defaults and drops unknown ones', function (): void {
    $page = Page::create([
        'key' => SitePage::Home,
        'published' => [
            'architect' => ['quote' => 'Ana Croft', 'unknown' => 'x'],
            'removed_section' => ['visible' => true],
        ],
    ]);

    $content = $page->publishedContent();

    expect(array_keys($content))->toBe(array_keys(SitePage::Home->sections()))
        ->and($content['architect']['quote'])->toBe('Ana Croft')
        ->and($content['architect']['eyebrow'])->toBe(__('pages.defaults.home.architect.eyebrow'))
        ->and($content['architect'])->not->toHaveKey('unknown');
});

it('tracks unpublished changes until publishing or discarding', function (): void {
    $page = Page::for(SitePage::Home);
    $content = $page->draftContent();
    $content['blog']['title'] = 'Diário de obra';

    $page->saveDraft($content);
    expect($page->hasUnpublishedChanges())->toBeTrue();

    $page->discardDraft();
    expect($page->hasUnpublishedChanges())->toBeFalse()
        ->and($page->draftContent()['blog']['title'])->toBe(__('pages.defaults.home.blog.title'));
});

it('stores section photos as webp in several sizes', function (): void {
    Storage::fake(SectionImage::DISK);

    $path = app(SectionImage::class)->store(UploadedFile::fake()->image('sala.jpg', 3000, 2000));

    expect($path)->toMatch('#^pages/[0-9a-f-]{36}-2400\.webp$#');
    Storage::disk(SectionImage::DISK)->assertExists([$path, str_replace('-2400', '-640', $path), str_replace('-2400', '-1280', $path)]);

    $image = SectionImage::resolve(['path' => $path, 'alt' => 'Sala', 'focus' => 'top-left']);

    expect($image->srcset)->toContain('-640.webp 640w')->toContain('-2400.webp 2400w')
        ->and($image->position)->toBe('top left');
});

it('ignores tampered photo paths', function (mixed $path): void {
    expect(SectionImage::resolve(['path' => $path, 'alt' => 'x']))->toBeNull();
})->with(['../.env', 'pages/evil.php', 'content/1b4e28ba-2fa1-11d2-883f-0016d3cca427-640.webp', null]);
