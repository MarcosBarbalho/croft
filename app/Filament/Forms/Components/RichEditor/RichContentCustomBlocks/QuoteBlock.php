<?php

namespace App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks;

use App\Support\Value;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Citação em destaque: trecho grande, bem aparente, com autor opcional. A citação
 * sutil continua sendo a do botão de citação da barra do editor.
 */
class QuoteBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'quote';
    }

    public static function getLabel(): string
    {
        return __('rich-content.quote.label');
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::ChatBubbleBottomCenterText;
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalDescription(__('rich-content.quote.description'))
            ->schema([
                Textarea::make('quote')
                    ->label(__('rich-content.quote.text'))
                    ->rows(3)
                    ->maxLength(400)
                    ->required(),
                TextInput::make('author')
                    ->label(__('rich-content.quote.author'))
                    ->helperText(__('rich-content.quote.author_help'))
                    ->maxLength(120),
            ]);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function getPreviewLabel(array $config): string
    {
        return static::getLabel();
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function toPreviewHtml(array $config): string
    {
        return static::toHtml($config, []);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $data
     */
    public static function toHtml(array $config, array $data): string
    {
        $quote = trim(Value::string($config['quote'] ?? null));

        if ($quote === '') {
            return '';
        }

        return view('rich-content.quote', [
            'quote' => $quote,
            'author' => trim(Value::string($config['author'] ?? null)),
        ])->render();
    }
}
