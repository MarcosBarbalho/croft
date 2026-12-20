<?php

namespace App\Settings;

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
            ->take(self::LIMIT)
            ->all();

        $this->palettes = array_values($palettes);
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
            ->take(self::LIMIT)
            ->all();

        $this->palettes = array_values($palettes);
    }

    /**
     * @return array<string, string>|null
     */
    public function colors(int $index): ?array
    {
        return $this->palettes[$index]['colors'] ?? null;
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
