<?php

namespace App\Support\Pages\Sections;

use App\Models\Post;
use App\Settings\LayoutSettings;
use Filament\Forms\Components\TextInput;

/**
 * Posts mais recentes do blog. Some quando o blog está desligado.
 */
class PostsSection extends SectionType
{
    public const int LIMIT = 3;

    public function view(): string
    {
        return 'sections.posts';
    }

    public function fields(): array
    {
        return [
            TextInput::make('eyebrow')->label(__('pages.fields.eyebrow'))->maxLength(40),
            TextInput::make('title')->label(__('pages.fields.title'))->required()->maxLength(120),
            TextInput::make('link_label')->label(__('pages.fields.link_label'))->required()->maxLength(40),
        ];
    }

    public function emptyContent(): array
    {
        return ['eyebrow' => null, 'title' => null, 'link_label' => null];
    }

    public function isAvailable(): bool
    {
        return app(LayoutSettings::class)->blog_enabled;
    }

    public function viewData(array $content): array
    {
        return [
            ...$content,
            'posts' => Post::published()->with(['tags', 'media'])->latest('published_at')->take(self::LIMIT)->get(),
        ];
    }
}
