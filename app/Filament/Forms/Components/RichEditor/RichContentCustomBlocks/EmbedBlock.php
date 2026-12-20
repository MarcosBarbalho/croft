<?php

namespace App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks;

use App\Support\Embeds\EmbedThumbnails;
use App\Support\Embeds\EmbedUrl;
use App\Support\Value;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Vídeo do YouTube/Vimeo ou post do Instagram. O cliente cola só o link; o markup é
 * gerado pelo site e o player de terceiros só carrega quando o visitante clica.
 */
class EmbedBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'embed';
    }

    public static function getLabel(): string
    {
        return __('rich-content.embed.label');
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::PlayCircle;
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalDescription(__('rich-content.embed.description'))
            ->schema([
                TextInput::make('url')
                    ->label(__('rich-content.embed.url'))
                    ->placeholder('https://www.youtube.com/watch?v=…')
                    ->url()
                    ->required()
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (EmbedUrl::parse(is_string($value) ? $value : null) === null) {
                            $fail(__('rich-content.embed.unsupported'));
                        }
                    }),
                TextInput::make('caption')
                    ->label(__('rich-content.caption'))
                    ->maxLength(255),
            ])
            ->mutateDataUsing(function (array $data): array {
                $embed = EmbedUrl::parse(Value::nullableString($data['url'] ?? null));

                if ($embed !== null) {
                    app(EmbedThumbnails::class)->fetch($embed);
                }

                return $data;
            });
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function getPreviewLabel(array $config): string
    {
        $embed = EmbedUrl::parse(self::url($config));

        return $embed === null ? static::getLabel() : static::getLabel().' · '.$embed->provider->label();
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function toPreviewHtml(array $config): string
    {
        return static::toHtml($config, ['preview' => true]);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $data
     */
    public static function toHtml(array $config, array $data): string
    {
        $embed = EmbedUrl::parse(self::url($config));

        if ($embed === null) {
            return '';
        }

        return view('rich-content.embed', [
            'embed' => $embed,
            'thumbnailUrl' => app(EmbedThumbnails::class)->url($embed),
            'caption' => Value::string($config['caption'] ?? null),
            'isPreview' => (bool) ($data['preview'] ?? false),
        ])->render();
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function url(array $config): ?string
    {
        return is_string($config['url'] ?? null) ? $config['url'] : null;
    }
}
