<?php

namespace App\Support\Pages\Sections;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;

/**
 * Faixa de números (anos de escritório, projetos entregues...).
 */
class NumbersSection extends SectionType
{
    public const int MIN_ITEMS = 2;

    public const int MAX_ITEMS = 4;

    public function view(): string
    {
        return 'sections.numbers';
    }

    public function fields(): array
    {
        return [
            Repeater::make('items')
                ->label(__('pages.fields.numbers'))
                ->helperText(__('pages.fields.list_limits', ['min' => self::MIN_ITEMS, 'max' => self::MAX_ITEMS]))
                ->addActionLabel(__('pages.fields.add_item'))
                ->minItems(self::MIN_ITEMS)
                ->maxItems(self::MAX_ITEMS)
                ->reorderable()
                ->columns(2)
                ->schema([
                    TextInput::make('value')->label(__('pages.fields.number_value'))->required()->maxLength(12),
                    TextInput::make('label')->label(__('pages.fields.number_label'))->required()->maxLength(40),
                ]),
        ];
    }

    public function emptyContent(): array
    {
        return ['items' => []];
    }
}
