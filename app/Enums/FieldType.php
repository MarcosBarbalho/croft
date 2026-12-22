<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Tipos de campo disponíveis no construtor de formulários.
 */
enum FieldType: string implements HasLabel
{
    case Text = 'text';
    case Email = 'email';
    case Tel = 'tel';
    case Textarea = 'textarea';
    case Number = 'number';
    case Date = 'date';
    case Select = 'select';
    case Choice = 'choice';
    case MultiChoice = 'multi_choice';
    case CheckboxList = 'checkbox_list';
    case Checkbox = 'checkbox';

    /**
     * Tipos com lista de opções definida pelo cliente.
     */
    public function hasOptions(): bool
    {
        return in_array($this, [self::Select, self::Choice, self::MultiChoice, self::CheckboxList], true);
    }

    /**
     * Tipos em que o visitante marca várias opções (a resposta é uma lista).
     */
    public function isMultiple(): bool
    {
        return $this === self::MultiChoice || $this === self::CheckboxList;
    }

    /**
     * Tipos que podem servir de condição para mostrar outras perguntas.
     */
    public function canBeCondition(): bool
    {
        return $this->hasOptions() || $this === self::Checkbox;
    }

    /**
     * Tipos que aceitam texto de exemplo dentro do campo.
     */
    public function hasPlaceholder(): bool
    {
        return in_array($this, [self::Text, self::Email, self::Tel, self::Textarea, self::Number], true);
    }

    /**
     * Tipos que podem ocupar meia largura (os demais ocupam a linha toda).
     */
    public function canBeHalf(): bool
    {
        return in_array($this, [self::Text, self::Email, self::Tel, self::Number, self::Date, self::Select], true);
    }

    public function getLabel(): string
    {
        return __("forms.field_types.{$this->value}");
    }
}
