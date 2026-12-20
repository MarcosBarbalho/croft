<?php

namespace App\Enums;

use App\Settings\AppearanceSettings;
use Filament\Support\Contracts\HasLabel;

/**
 * Combinações prontas de cores, ponto de partida na tela de Aparência. Cada tom
 * escuro tem uma versão clara; todas passam no contraste mínimo de 4,5 (WCAG AA).
 */
enum ThemePreset: string implements HasLabel
{
    case Concrete = 'concrete';
    case ConcreteLight = 'concrete_light';
    case Sand = 'sand';
    case SandLight = 'sand_light';
    case Forest = 'forest';
    case ForestLight = 'forest_light';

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
            self::ConcreteLight => ['#f4f6f8', '#ffffff', '#dde3ea', '#14181d', '#55606c', '#36658f', '#ffffff'],
            self::SandLight => ['#f7f4ef', '#ffffff', '#e6dfd4', '#1c1a17', '#6b6359', '#86663a', '#ffffff'],
            self::ForestLight => ['#f3f6f4', '#ffffff', '#dbe4de', '#141a17', '#56635b', '#3d6b53', '#ffffff'],
        };

        return array_combine(AppearanceSettings::colorFields(), $values);
    }
}
