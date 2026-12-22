<?php

namespace App\Filament\Forms\Components;

use App\Support\Embeds\EmbedUrl;
use App\Support\Pages\ImageField;
use App\Support\Projects\ProjectGallery;
use Closure;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;

/**
 * Galeria em ordem livre (fotos, vídeos e antes e depois), usada nos projetos e no
 * bloco de galeria dos posts. O layout orgânico é definido pelo site.
 */
final class GalleryBuilder
{
    public static function make(string $name, int $maxItems = ProjectGallery::MAX_ITEMS): Builder
    {
        return Builder::make($name)
            ->hiddenLabel()
            ->addActionLabel(__('projects.gallery.add'))
            ->maxItems($maxItems)
            ->reorderableWithButtons()
            ->collapsible()
            ->blockNumbers(false)
            ->blocks([
                Block::make(ProjectGallery::PHOTO)
                    ->label(__('projects.gallery.photo'))
                    ->icon(Heroicon::OutlinedPhoto)
                    ->schema([
                        ImageField::make('image', __('projects.gallery.image'), '2400 px', required: true),
                        self::caption(),
                    ]),
                Block::make(ProjectGallery::VIDEO)
                    ->label(__('projects.gallery.video'))
                    ->icon(Heroicon::OutlinedPlayCircle)
                    ->schema([
                        TextInput::make('url')
                            ->label(__('projects.gallery.video_url'))
                            ->helperText(__('projects.gallery.video_url_help'))
                            ->placeholder('https://www.youtube.com/watch?v=…')
                            ->url()
                            ->required()
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                if (EmbedUrl::parse(is_string($value) ? $value : null) === null) {
                                    $fail(__('rich-content.embed.unsupported'));
                                }
                            }),
                        TextInput::make('title')
                            ->label(__('projects.gallery.video_title'))
                            ->maxLength(80),
                        Textarea::make('text')
                            ->label(__('projects.gallery.video_text'))
                            ->rows(3)
                            ->maxLength(400),
                        self::caption(),
                    ]),
                Block::make(ProjectGallery::COMPARE)
                    ->label(__('projects.gallery.compare'))
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->schema(self::compareFields()),
            ]);
    }

    /**
     * Campos do antes e depois (também usados no bloco próprio do editor de posts).
     *
     * @return list<Component>
     */
    public static function compareFields(): array
    {
        return [
            ImageField::make('before', __('projects.gallery.before_image'), '2400 px', required: true),
            ImageField::make('after', __('projects.gallery.after_image'), '2400 px', required: true),
            TextInput::make('before_label')
                ->label(__('projects.gallery.before_label'))
                ->placeholder(__('projects.gallery.before_default'))
                ->maxLength(30),
            TextInput::make('after_label')
                ->label(__('projects.gallery.after_label'))
                ->placeholder(__('projects.gallery.after_default'))
                ->maxLength(30),
            self::caption(),
        ];
    }

    private static function caption(): TextInput
    {
        return TextInput::make('caption')
            ->label(__('projects.gallery.caption'))
            ->maxLength(255);
    }
}
