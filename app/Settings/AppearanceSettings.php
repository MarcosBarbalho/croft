<?php

namespace App\Settings;

use App\Support\Theme\Color;
use App\Support\Value;
use Spatie\LaravelSettings\Settings;

/**
 * Identidade visual: nome, logo, favicon e as 7 cores do tema. As demais cores
 * do site (bordas fortes, fundos suaves) são derivadas destas.
 */
class AppearanceSettings extends Settings
{
    public string $site_name;

    public ?string $logo;

    public ?string $favicon;

    public string $color_background;

    public string $color_surface;

    public string $color_border;

    public string $color_text;

    public string $color_text_muted;

    public string $color_accent;

    public string $color_accent_contrast;

    public static function group(): string
    {
        return 'appearance';
    }

    /**
     * Campos de cor, na ordem do painel.
     *
     * @return list<string>
     */
    public static function colorFields(): array
    {
        return [
            'color_background', 'color_surface', 'color_border', 'color_text',
            'color_text_muted', 'color_accent', 'color_accent_contrast',
        ];
    }

    /**
     * As 7 cores salvas, normalizadas (#rrggbb).
     *
     * @return array<string, string>
     */
    public function colors(): array
    {
        $colors = [];

        foreach (self::colorFields() as $field) {
            $colors[$field] = Color::normalize(Value::string($this->{$field}));
        }

        return $colors;
    }

    /**
     * Variáveis CSS do tema (substituem as de tokens.css).
     *
     * @param  array<string, string>|null  $colors  cores alternativas (prévia do painel)
     * @return array<string, string>
     */
    public function cssVariables(?array $colors = null): array
    {
        $c = fn (string $field): string => Color::normalize($colors[$field] ?? Value::string($this->{$field}));

        $background = $c('color_background');
        $surface = $c('color_surface');
        $border = $c('color_border');
        $text = $c('color_text');
        $accent = $c('color_accent');
        $accentHover = Color::mix($accent, $text, 0.2);

        return [
            '--color-bg' => $background,
            '--color-bg-translucent' => Color::withAlpha($background, 0.8),
            '--color-surface' => $surface,
            '--color-surface-raised' => Color::mix($surface, $text, 0.04),
            '--color-border' => $border,
            '--color-border-strong' => Color::mix($border, $text, 0.06),
            '--color-text' => $text,
            '--color-text-muted' => $c('color_text_muted'),
            // Texto corrido mais suave que o principal (entre o texto e o texto secundário).
            '--color-text-soft' => Color::mix($text, $c('color_text_muted'), 0.45),
            '--color-accent' => $accent,
            '--color-accent-hover' => $accentHover,
            '--color-accent-soft' => Color::mix($background, $accent, 0.12),
            '--color-accent-contrast' => $c('color_accent_contrast'),
            '--color-placeholder' => Color::mix($background, $accent, 0.08),
            '--color-focus' => $accentHover,
        ];
    }

    /**
     * Bloco CSS pronto para o <head>. Os valores passam por Color::normalize, então
     * nada além de cores hexadecimais chega aqui.
     */
    public function cssDeclaration(): string
    {
        $scheme = Color::isDark(Color::normalize($this->color_background)) ? 'dark' : 'light';
        $declarations = collect($this->cssVariables())
            ->map(fn (string $value, string $name): string => "{$name}: {$value};")
            ->implode(' ');

        return ":root { color-scheme: {$scheme}; {$declarations} }";
    }
}
