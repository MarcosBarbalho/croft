<?php

namespace App\Support\Pages\Sections;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * "Como trabalhamos": etapas numeradas em cards escalonados.
 */
class StepsSection extends SectionType
{
    public const int MIN_ITEMS = 3;

    public const int MAX_ITEMS = 6;

    public function view(): string
    {
        return 'sections.steps';
    }

    public function fields(): array
    {
        return [
            TextInput::make('eyebrow')->label(__('pages.fields.eyebrow'))->maxLength(40),
            TextInput::make('title')->label(__('pages.fields.title'))->required()->maxLength(80),
            Textarea::make('intro')->label(__('pages.fields.intro'))->rows(2)->maxLength(300),
            Repeater::make('steps')
                ->label(__('pages.fields.steps'))
                ->helperText(__('pages.fields.list_limits', ['min' => self::MIN_ITEMS, 'max' => self::MAX_ITEMS]))
                ->addActionLabel(__('pages.fields.add_item'))
                ->minItems(self::MIN_ITEMS)
                ->maxItems(self::MAX_ITEMS)
                ->reorderable()
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => is_string($state['title'] ?? null) ? $state['title'] : null)
                ->schema([
                    TextInput::make('title')->label(__('pages.fields.title'))->required()->maxLength(60),
                    Textarea::make('text')->label(__('pages.fields.text'))->rows(2)->maxLength(200),
                ]),
        ];
    }

    public function emptyContent(): array
    {
        return ['eyebrow' => null, 'title' => null, 'intro' => null, 'steps' => []];
    }
}
