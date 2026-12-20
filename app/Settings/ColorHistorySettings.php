<?php

namespace App\Settings;

use App\Enums\ThemePreset;
use App\Support\Theme\Color;
use App\Support\Value;
use Spatie\LaravelSettings\Settings;

/**
 * Histórico das combinações de cores que já estiveram no ar, para voltar a uma
 * delas com um clique na tela de Aparência. Não entra no log de auditoria (a troca
 * de cores já é registrada pela Aparência).
 */
class ColorHistorySettings extends Settings
{
    /** Quantas combinações o histórico guarda. */
    public const int LIMIT = 20;

    /**
     * Só phpstan-var: o laravel-settings lê a tag var comum para converter tipos.
     *
     * @phpstan-var list<array{name: string|null, colors: array<string, string>, saved_at: string}>
     */
    public array $palettes;

    public static function group(): string
    {
        return 'color_history';
    }

    /**
     * Guarda a combinação no topo. Se ela já existir, sobe para o topo (mantendo o
     * nome antigo quando nenhum novo for dado).
     *
     * @param  array<string, string>  $colors
     */
    public function record(array $colors, ?string $name = null): void
    {
        $colors = self::normalize($colors);
        $existing = collect($this->palettes)->first(fn (array $palette): bool => $palette['colors'] === $colors);

        $palettes = collect($this->palettes)
            ->reject(fn (array $palette): bool => $palette['colors'] === $colors)
            ->prepend([
                'name' => $name ?? $existing['name'] ?? null,
                'colors' => $colors,
                'saved_at' => now()->toIso8601String(),
            ])
            ->all();

        $this->palettes = self::trim(array_values($palettes));
    }

    /**
     * Garante que a combinação está no histórico sem mudar a ordem nem a data
     * (usado para não perder as cores atuais na primeira troca).
     *
     * @param  array<string, string>  $colors
     */
    public function ensure(array $colors): void
    {
        $colors = self::normalize($colors);

        if (collect($this->palettes)->contains(fn (array $palette): bool => $palette['colors'] === $colors)) {
            return;
        }

        $palettes = collect($this->palettes)
            ->push(['name' => null, 'colors' => $colors, 'saved_at' => now()->toIso8601String()])
            ->all();

        $this->palettes = self::trim(array_values($palettes));
    }

    /**
     * Remove uma combinação, exceto a padrão do site e a que está no ar.
     *
     * @param  array<string, string>  $liveColors
     */
    public function remove(int $index, array $liveColors): bool
    {
        $palette = $this->palettes[$index] ?? null;

        if ($palette === null || self::isProtected($palette['colors'], $liveColors)) {
            return false;
        }

        $palettes = $this->palettes;
        array_splice($palettes, $index, 1);
        $this->palettes = $palettes;

        return true;
    }

    /**
     * A combinação padrão (Concreto frio escuro) e a que está no ar não podem sair do histórico.
     *
     * @param  array<string, string>  $colors
     * @param  array<string, string>  $liveColors
     */
    public static function isProtected(array $colors, array $liveColors): bool
    {
        return $colors === self::normalize($liveColors) || self::isDefault($colors);
    }

    /**
     * @param  array<string, string>  $colors
     */
    public static function isDefault(array $colors): bool
    {
        return $colors === self::normalize(ThemePreset::Concrete->colors());
    }

    /**
     * @return array<string, string>|null
     */
    public function colors(int $index): ?array
    {
        return $this->palettes[$index]['colors'] ?? null;
    }

    /**
     * Acima do limite, descarta as mais antigas, mas nunca a padrão (a do topo é a que está no ar).
     *
     * @param  list<array{name: string|null, colors: array<string, string>, saved_at: string}>  $palettes
     * @return list<array{name: string|null, colors: array<string, string>, saved_at: string}>
     */
    private static function trim(array $palettes): array
    {
        for ($index = count($palettes) - 1; $index > 0 && count($palettes) > self::LIMIT; $index--) {
            if (! self::isDefault($palettes[$index]['colors'])) {
                array_splice($palettes, $index, 1);
            }
        }

        return $palettes;
    }

    /**
     * @param  array<string, string>  $colors
     * @return array<string, string>
     */
    private static function normalize(array $colors): array
    {
        return collect(AppearanceSettings::colorFields())
            ->mapWithKeys(fn (string $field): array => [$field => Color::normalize(Value::string($colors[$field] ?? null))])
            ->all();
    }
}
