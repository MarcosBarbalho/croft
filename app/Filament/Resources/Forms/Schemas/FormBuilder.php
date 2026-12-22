<?php

namespace App\Filament\Resources\Forms\Schemas;

use App\Enums\FieldType;
use App\Support\Forms\FormConditions;
use App\Support\Forms\FormFields;
use App\Support\Value;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

/**
 * Construtor de formulários: grupos numerados com perguntas. A posição do
 * formulário no site é fixa (página Contato, conforme a categoria escolhida);
 * o cliente só define o conteúdo.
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
                            ->itemLabel(fn (array $state): ?string => self::groupLabel($state))
                            ->schema([
                                TextInput::make('title')
                                    ->label(__('forms.group_title'))
                                    ->maxLength(60),
                                self::conditions(group: true),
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
                // Id estável desde a criação: é por ele que as condições apontam para a pergunta.
                Hidden::make('id')
                    ->default(fn (): string => FormFields::newId())
                    ->afterStateHydrated(fn (Hidden $component, mixed $state) => $component->state(Value::nullableString($state) ?? FormFields::newId())),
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
                TextInput::make('max_choices')
                    ->label(__('forms.field.max_choices'))
                    ->helperText(__('forms.field.max_choices_help'))
                    ->integer()
                    ->minValue(1)
                    ->visible(fn (Get $get): bool => self::type($get('type'))?->isMultiple() ?? false),
                ...self::numberSettings(),
                ...self::dateSettings(),
                TextInput::make('placeholder')
                    ->label(__('forms.field.placeholder'))
                    ->helperText(__('forms.field.placeholder_help'))
                    ->maxLength(120)
                    ->visible(fn (Get $get): bool => self::type($get('type'))?->hasPlaceholder() ?? false)
                    ->columnSpanFull(),
                Toggle::make('required')
                    ->label(__('forms.field.required'))
                    ->default(true),
                Toggle::make('half')
                    ->label(__('forms.field.half'))
                    ->helperText(__('forms.field.half_help'))
                    ->visible(fn (Get $get): bool => self::type($get('type'))?->canBeHalf() ?? false),
                self::conditions(group: false),
            ]);
    }

    /**
     * Número: faixa, decimais, unidade, mínimo e máximo.
     *
     * @return list<TextInput|Toggle>
     */
    private static function numberSettings(): array
    {
        $isNumber = fn (Get $get): bool => self::type($get('type')) === FieldType::Number;

        return [
            Toggle::make('range')
                ->label(__('forms.field.range'))
                ->helperText(__('forms.field.range_help'))
                ->visible($isNumber),
            Toggle::make('decimals')
                ->label(__('forms.field.decimals'))
                ->visible($isNumber),
            TextInput::make('unit')
                ->label(__('forms.field.unit'))
                ->helperText(__('forms.field.unit_help'))
                ->maxLength(20)
                ->visible($isNumber),
            TextInput::make('min')
                ->label(__('forms.field.min'))
                ->numeric()
                ->visible($isNumber),
            TextInput::make('max')
                ->label(__('forms.field.max'))
                ->numeric()
                ->visible($isNumber),
        ];
    }

    /**
     * Data: data completa ou mês e ano; qualquer data, só futuras ou só passadas.
     *
     * @return list<ToggleButtons>
     */
    private static function dateSettings(): array
    {
        $isDate = fn (Get $get): bool => self::type($get('type')) === FieldType::Date;

        return [
            ToggleButtons::make('date_mode')
                ->label(__('forms.field.date_mode'))
                ->options(self::labels(FormFields::DATE_MODES, 'forms.field.date_modes'))
                ->default('date')
                ->inline()
                ->visible($isDate),
            ToggleButtons::make('date_range')
                ->label(__('forms.field.date_range'))
                ->options(self::labels(FormFields::DATE_RANGES, 'forms.field.date_ranges'))
                ->default('any')
                ->inline()
                ->visible($isDate),
        ];
    }

    /**
     * "Mostrar só quando…": condições sobre perguntas anteriores, combinadas com
     * "e" ou "ou". No grupo, valem as perguntas dos grupos anteriores.
     */
    private static function conditions(bool $group): Fieldset
    {
        // Onde parar de oferecer perguntas: na própria pergunta ou nas do grupo.
        $stopAt = fn (Get $get): array => $group
            ? array_values(array_filter(array_map(fn (mixed $field): string => is_array($field) ? Value::string($field['id'] ?? null) : '', is_array($get('../../fields')) ? $get('../../fields') : [])))
            : [Value::string($get('../../id'))];
        $targets = fn (Get $get): array => FormConditions::targets(is_array($get('/data.groups')) ? $get('/data.groups') : [], $stopAt($get));

        return Fieldset::make(__('forms.conditions.title'))
            ->columns(1)
            ->columnSpanFull()
            ->schema([
                Repeater::make('conditions')
                    ->hiddenLabel()
                    ->helperText(__($group ? 'forms.conditions.group_help' : 'forms.conditions.field_help'))
                    ->addActionLabel(__('forms.conditions.add'))
                    ->defaultItems(0)
                    ->maxItems(FormFields::MAX_CONDITIONS)
                    ->columns(2)
                    ->live()
                    ->schema([
                        Select::make('field')
                            ->label(__('forms.conditions.field'))
                            ->options(fn (Get $get): array => array_map(fn (array $field): string => Value::string($field['label'] ?? null), $targets($get)))
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('values', [])),
                        Select::make('values')
                            ->label(__('forms.conditions.values'))
                            ->helperText(__('forms.conditions.values_help'))
                            ->multiple()
                            ->required()
                            ->options(function (Get $get) use ($targets): array {
                                $target = $targets($get)[Value::string($get('field'))] ?? null;

                                return $target === null ? [] : FormConditions::valueLabels($target);
                            }),
                    ]),
                ToggleButtons::make('match')
                    ->label(__('forms.conditions.match'))
                    ->options(self::labels(FormFields::MATCHES, 'forms.conditions.matches'))
                    ->default('all')
                    ->inline()
                    ->visible(fn (Get $get): bool => is_array($get('conditions')) && count($get('conditions')) > 1),
            ]);
    }

    /**
     * @param  list<string>  $values
     * @return array<string, string>
     */
    private static function labels(array $values, string $translationKey): array
    {
        $labels = [];

        foreach ($values as $value) {
            $labels[$value] = __("{$translationKey}.{$value}");
        }

        return $labels;
    }

    /**
     * @param  array<mixed>  $state
     */
    private static function groupLabel(array $state): ?string
    {
        $title = Value::nullableString($state['title'] ?? null);

        return $title === null ? null : $title.(self::hasConditions($state) ? ' · '.__('forms.conditions.badge') : '');
    }

    /**
     * @param  array<mixed>  $state
     */
    private static function hasConditions(array $state): bool
    {
        return is_array($state['conditions'] ?? null) && $state['conditions'] !== [];
    }

    /**
     * @param  array<mixed>  $state
     */
    private static function itemLabel(array $state): ?string
    {
        $label = Value::nullableString($state['label'] ?? null);
        $type = self::type($state['type'] ?? null);

        return $label === null ? null : $label
            .($type ? ' · '.$type->getLabel() : '')
            .(self::hasConditions($state) ? ' · '.__('forms.conditions.badge') : '')
            .(($state['required'] ?? false) ? ' *' : '');
    }

    /**
     * O estado do Select pode chegar como enum ou como string.
     */
    private static function type(mixed $state): ?FieldType
    {
        return $state instanceof FieldType ? $state : FieldType::tryFrom(Value::string($state));
    }
}
