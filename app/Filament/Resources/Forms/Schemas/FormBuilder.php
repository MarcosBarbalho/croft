<?php

namespace App\Filament\Resources\Forms\Schemas;

use App\Enums\FieldType;
use App\Support\Value;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Construtor de formulários: grupos numerados com perguntas. A posição do
 * formulário no site é fixa (página Contato); o cliente só define o conteúdo.
 */
class FormBuilder
{
    /** Limites definidos no código. */
    public const int MAX_GROUPS = 8;

    public const int MAX_FIELDS_PER_GROUP = 12;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->schema([
                        TextInput::make('name')
                            ->label(__('forms.name'))
                            ->helperText(__('forms.name_help'))
                            ->required()
                            ->maxLength(120),
                    ]),
                Section::make(__('forms.groups'))
                    ->description(__('forms.groups_help'))
                    ->schema([
                        Repeater::make('groups')
                            ->hiddenLabel()
                            ->addActionLabel(__('forms.add_group'))
                            ->minItems(1)
                            ->maxItems(self::MAX_GROUPS)
                            ->reorderableWithButtons()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => Value::nullableString($state['title'] ?? null))
                            ->schema([
                                TextInput::make('title')
                                    ->label(__('forms.group_title'))
                                    ->maxLength(60),
                                self::fields(),
                            ]),
                    ]),
            ]);
    }

    private static function fields(): Repeater
    {
        return Repeater::make('fields')
            ->label(__('forms.fields'))
            ->addActionLabel(__('forms.add_field'))
            ->minItems(1)
            ->maxItems(self::MAX_FIELDS_PER_GROUP)
            ->reorderableWithButtons()
            ->collapsible()
            ->collapsed(fn (string $operation): bool => $operation === 'edit')
            ->itemLabel(fn (array $state): ?string => self::itemLabel($state))
            ->columns(2)
            ->schema([
                // Chave estável gerada no salvamento (App\Support\Forms\FormFields).
                Hidden::make('key'),
                TextInput::make('label')
                    ->label(__('forms.field.label'))
                    ->required()
                    ->maxLength(120),
                Select::make('type')
                    ->label(__('forms.field.type'))
                    ->options(FieldType::class)
                    ->default(FieldType::Text->value)
                    ->selectablePlaceholder(false)
                    ->required()
                    ->live(),
                TagsInput::make('options')
                    ->label(__('forms.field.options'))
                    ->helperText(__('forms.field.options_help'))
                    ->placeholder(__('forms.field.new_option'))
                    ->required(fn (Get $get): bool => self::type($get('type'))?->hasOptions() ?? false)
                    ->visible(fn (Get $get): bool => self::type($get('type'))?->hasOptions() ?? false)
                    ->columnSpanFull(),
                TextInput::make('placeholder')
                    ->label(__('forms.field.placeholder'))
                    ->helperText(__('forms.field.placeholder_help'))
                    ->maxLength(120)
                    ->visible(fn (Get $get): bool => in_array(self::type($get('type')), [FieldType::Text, FieldType::Email, FieldType::Tel, FieldType::Textarea], true))
                    ->columnSpanFull(),
                Toggle::make('required')
                    ->label(__('forms.field.required'))
                    ->default(true),
                Toggle::make('half')
                    ->label(__('forms.field.half'))
                    ->helperText(__('forms.field.half_help'))
                    ->visible(fn (Get $get): bool => ! in_array(self::type($get('type')), [FieldType::Textarea, FieldType::Choice, FieldType::Checkbox], true)),
                Toggle::make('request_type')
                    ->label(__('forms.field.request_type'))
                    ->helperText(__('forms.field.request_type_help'))
                    ->visible(fn (Get $get): bool => self::type($get('type'))?->hasOptions() ?? false),
            ]);
    }

    /**
     * @param  array<mixed>  $state
     */
    private static function itemLabel(array $state): ?string
    {
        $label = Value::nullableString($state['label'] ?? null);
        $type = self::type($state['type'] ?? null);

        return $label === null ? null : $label.($type ? ' · '.$type->getLabel() : '').(($state['required'] ?? false) ? ' *' : '');
    }

    /**
     * O estado do Select pode chegar como enum ou como string.
     */
    private static function type(mixed $state): ?FieldType
    {
        return $state instanceof FieldType ? $state : FieldType::tryFrom(Value::string($state));
    }
}
