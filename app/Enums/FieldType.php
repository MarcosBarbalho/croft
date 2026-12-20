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
    case Select = 'select';
    case Checkbox = 'checkbox';
    case Choice = 'choice';

    /**
     * Tipos com lista de opções definida pelo cliente.
     */
    public function hasOptions(): bool
    {
        return $this === self::Select || $this === self::Choice;
    }

    public function getLabel(): string
    {
        return __("forms.field_types.{$this->value}");
    }
}
