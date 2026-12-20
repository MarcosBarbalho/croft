<?php

use App\Enums\EmbedProvider;
use App\Support\Embeds\EmbedUrl;

it('extracts provider and id from supported links', function (string $url, EmbedProvider $provider, string $id, bool $isVertical): void {
    $embed = EmbedUrl::parse($url);

    expect($embed)->not->toBeNull()
        ->and($embed->provider)->toBe($provider)
        ->and($embed->id)->toBe($id)
        ->and($embed->isVertical)->toBe($isVertical);
})->with([
    ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10s', EmbedProvider::YouTube, 'dQw4w9WgXcQ', false],
    ['https://youtu.be/dQw4w9WgXcQ', EmbedProvider::YouTube, 'dQw4w9WgXcQ', false],
    ['https://m.youtube.com/shorts/dQw4w9WgXcQ', EmbedProvider::YouTube, 'dQw4w9WgXcQ', true],
    ['https://vimeo.com/76979871', EmbedProvider::Vimeo, '76979871', false],
    ['https://player.vimeo.com/video/76979871', EmbedProvider::Vimeo, '76979871', false],
    ['https://www.instagram.com/p/C1a2B3c4D5e/', EmbedProvider::Instagram, 'p/C1a2B3c4D5e', true],
    ['https://www.instagram.com/escritorio/reel/C1a2B3c4D5e', EmbedProvider::Instagram, 'reel/C1a2B3c4D5e', true],
]);

it('rejects other links', function (?string $url): void {
    expect(EmbedUrl::parse($url))->toBeNull();
})->with([
    'other site' => 'https://example.com/watch?v=dQw4w9WgXcQ',
    'lookalike host' => 'https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ',
    'bad youtube id' => 'https://www.youtube.com/watch?v=abc"><script>',
    'instagram profile' => 'https://www.instagram.com/escritorio/',
    'javascript scheme' => 'javascript:alert(1)',
    'empty' => null,
]);
