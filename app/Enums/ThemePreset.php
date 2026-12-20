<?php

namespace App\Enums;

use App\Settings\AppearanceSettings;
use Filament\Support\Contracts\HasLabel;

/**
 * Combinações prontas de cores, ponto de partida na tela de Aparência.
 */
enum ThemePreset: string implements HasLabel
{
    case Concrete = 'concrete';
    case Sand = 'sand';
    case Forest = 'forest';
    case Light = 'light';

    public function getLabel(): string
    {
        return __("settings.appearance.presets.{$this->value}");
    }

    /**
     * @return array<string, string>
     */
    public function colors(): array
    {
        $values = match ($this) {
            self::Concrete => ['#0b0d10', '#14181d', '#232a32', '#e6edf3', '#9aa7b4', '#7aa2c7', '#0b0d10'],
            self::Sand => ['#0f0f0f', '#1a1a1a', '#2a2a2a', '#f2ede6', '#a8a29a', '#c8a97e', '#0f0f0f'],
            self::Forest => ['#0c100e', '#151b18', '#24302a', '#e7efe9', '#9caba1', '#86b39a', '#0c100e'],
            self::Light => ['#f7f6f3', '#ffffff', '#e3e1dc', '#1c1f23', '#5b6168', '#3d6a91', '#ffffff'],
        };

        return array_combine(AppearanceSettings::colorFields(), $values);
    }
}
