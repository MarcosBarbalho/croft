<?php

use App\Settings\AppearanceSettings;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Começa o histórico com as cores atuais do site, para ele nunca aparecer vazio.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $colors = app(AppearanceSettings::class)->colors();

        $this->migrator->update('color_history.palettes', function (mixed $palettes) use ($colors): array {
            $palettes = is_array($palettes) ? $palettes : [];

            foreach ($palettes as $palette) {
                if (is_array($palette) && ($palette['colors'] ?? null) === $colors) {
                    return $palettes;
                }
            }

            $palettes[] = ['name' => 'Padrão', 'colors' => $colors, 'saved_at' => now()->toIso8601String()];

            return $palettes;
        });
    }
};
