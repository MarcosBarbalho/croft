<?php

use App\Models\StoredImage;
use App\Support\Images\ContentImage;
use App\Support\Images\SectionImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('public');
});

it('reuses the files of an identical section image upload', function (): void {
    $upload = UploadedFile::fake()->image('sala.jpg', 1600, 1200);

    $first = app(SectionImage::class)->store($upload);
    $second = app(SectionImage::class)->store($upload);

    expect($second)->toBe($first)
        ->and(StoredImage::query()->count())->toBe(1)
        ->and(Storage::disk('public')->files(SectionImage::DIRECTORY))->toHaveCount(3);
});

it('stores different images separately', function (): void {
    $first = app(SectionImage::class)->store(UploadedFile::fake()->image('a.jpg', 800, 600));
    $second = app(SectionImage::class)->store(UploadedFile::fake()->image('b.jpg', 900, 600));

    expect($second)->not->toBe($first);
});

it('keeps section and content copies apart, since they are processed differently', function (): void {
    $upload = UploadedFile::fake()->image('foto.jpg', 1000, 800);

    $section = app(SectionImage::class)->store($upload);
    $content = app(ContentImage::class)->store($upload);

    expect($content)->not->toBe($section)
        ->and(app(ContentImage::class)->store($upload))->toBe($content);
});

it('processes the upload again when the stored file is gone', function (): void {
    $upload = UploadedFile::fake()->image('sala.jpg', 800, 600);
    $first = app(ContentImage::class)->store($upload);
    Storage::disk('public')->delete($first);

    $second = app(ContentImage::class)->store($upload);

    Storage::disk('public')->assertExists($second);
    expect($second)->not->toBe($first)
        ->and(StoredImage::query()->sole()->path)->toBe($second);
});
