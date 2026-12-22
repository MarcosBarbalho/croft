<?php

use App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks\ImageBlock;
use App\Models\Project;
use App\Support\Embeds\EmbedThumbnails;
use App\Support\Embeds\EmbedUrl;
use App\Support\Images\ContentImage;
use App\Support\RichContent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * HTML de um bloco como o editor do Filament o salva.
 *
 * @param  array<string, mixed>  $config
 */
function customBlock(string $id, array $config): string
{
    return sprintf('<div data-type="customBlock" data-config="%s" data-id="%s"></div>', e(json_encode($config)), $id);
}

beforeEach(function (): void {
    Storage::fake('public');
});

it('renders an embed as a click-to-load facade', function (): void {
    $html = (string) RichContent::render(customBlock('embed', [
        'url' => 'https://youtu.be/dQw4w9WgXcQ',
        'caption' => 'Visita à obra',
    ]));

    expect($html)
        ->toContain('href="https://www.youtube.com/watch?v=dQw4w9WgXcQ"')
        ->toContain('<template x-if="playing">')
        ->toContain('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
        ->toContain('<figcaption>Visita à obra</figcaption>');
});

it('shows the zoom badge on the site but not in the editor preview', function (): void {
    $config = ['image' => 'content/0f8fad5b-d9cb-469f-a165-70867728950e.webp', 'alt' => 'Sala', 'caption' => ''];

    expect(ImageBlock::toHtml($config, []))->toContain('zoom-badge')->toContain('data-gallery-item')
        ->and(ImageBlock::toPreviewHtml($config))->not->toContain('zoom-badge')->not->toContain('<a ')->toContain('<img');
});

it('positions an image block, defaulting to wide', function (): void {
    $image = ['image' => 'content/0f8fad5b-d9cb-469f-a165-70867728950e.webp', 'alt' => 'Sala'];

    expect((string) RichContent::render(customBlock('image', [...$image, 'align' => 'left'])))->toContain('content-figure--left')
        ->and((string) RichContent::render(customBlock('image', [...$image, 'align' => 'invalid'])))->toContain('content-figure--wide')
        ->and((string) RichContent::render(customBlock('image', $image)))->toContain('content-figure--wide');
});

it('renders a pull quote with an optional author and keeps highlights', function (): void {
    $html = (string) RichContent::render(
        customBlock('quote', ['quote' => 'Menos é <b>mais</b>', 'author' => 'Rafael']).
        customBlock('quote', ['quote' => '', 'author' => 'Ninguém']).
        '<p>Texto com <mark>realce</mark>.</p>'
    );

    expect($html)
        ->toContain('class="pull-quote"')
        ->toContain('Menos é &lt;b&gt;mais&lt;/b&gt;')
        ->toContain('<figcaption>Rafael</figcaption>')
        ->not->toContain('Ninguém')
        ->toContain('<mark>realce</mark>');
});

it('renders gallery, before-and-after and project blocks', function (): void {
    $image = ['path' => 'pages/0f8fad5b-d9cb-469f-a165-70867728950e-1280.webp', 'alt' => 'Sala'];
    $published = Project::factory()->published()->create(['title' => 'Casa Pública']);
    $draft = Project::factory()->create(['title' => 'Casa Rascunho']);

    $html = (string) RichContent::render(
        customBlock('gallery', ['items' => [['type' => 'photo', 'data' => ['image' => $image, 'caption' => 'Estudo']]]]).
        customBlock('compare', ['before' => $image, 'after' => $image]).
        customBlock('project', ['project_id' => $published->id]).
        customBlock('project', ['project_id' => $draft->id])
    );

    expect($html)
        ->toContain('class="content-gallery"')
        ->toContain('gallery-row--full')
        ->toContain('Estudo')
        ->toContain('x-data="beforeAfter"')
        ->toContain('Casa Pública')
        ->not->toContain('Casa Rascunho');
});

it('renders nothing for an embed with an unsupported link', function (): void {
    $html = (string) RichContent::render(customBlock('embed', ['url' => 'https://example.com/video']));

    expect($html)->not->toContain('iframe')->not->toContain('example.com');
});

it('renders an image block and ignores tampered paths', function (): void {
    $valid = (string) RichContent::render(customBlock('image', [
        'image' => 'content/0f8fad5b-d9cb-469f-a165-70867728950e.webp',
        'alt' => 'Sala <b>integrada</b>',
        'caption' => 'Luz natural',
    ]));
    $tampered = (string) RichContent::render(customBlock('image', [
        'image' => '../../.env',
        'alt' => 'x',
    ]));

    expect($valid)
        ->toContain('/storage/content/0f8fad5b-d9cb-469f-a165-70867728950e.webp')
        ->toContain('alt="Sala &lt;b&gt;integrada&lt;/b&gt;"')
        ->toContain('<figcaption>Luz natural</figcaption>')
        ->and($tampered)->not->toContain('<img');
});

it('still strips unsafe HTML around the blocks', function (): void {
    $html = (string) RichContent::render('<p>Texto</p><script>alert(1)</script><iframe src="https://evil.test"></iframe>');

    expect($html)->toContain('<p>Texto</p>')->not->toContain('<script')->not->toContain('evil.test');
});

it('downloads the embed thumbnail once and serves it locally', function (): void {
    Http::fake(['i.ytimg.com/*' => Http::response('jpeg-bytes', 200, ['Content-Type' => 'image/jpeg'])]);
    $embed = EmbedUrl::parse('https://youtu.be/dQw4w9WgXcQ');
    $thumbnails = app(EmbedThumbnails::class);

    $thumbnails->fetch($embed);
    $thumbnails->fetch($embed);

    Http::assertSentCount(1);
    expect($thumbnails->url($embed))->toEndWith('/storage/embeds/youtube-dQw4w9WgXcQ.jpg');
});

it('keeps working without a thumbnail when the platform fails', function (): void {
    Http::fake(['*' => Http::response('', 404)]);
    $embed = EmbedUrl::parse('https://vimeo.com/76979871');

    app(EmbedThumbnails::class)->fetch($embed);

    expect(app(EmbedThumbnails::class)->url($embed))->toBeNull();
});

it('stores content images as resized WebP', function (): void {
    $path = app(ContentImage::class)->store(UploadedFile::fake()->image('foto.jpg', 3000, 2000));

    Storage::disk('public')->assertExists($path);
    expect($path)->toMatch('#^content/[a-f0-9-]+\.webp$#');

    [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($path));
    expect($width)->toBe(1600)->and($height)->toBeIn([1066, 1067]);
});
