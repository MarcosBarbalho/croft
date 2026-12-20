<?php

namespace App\Filament\Pages;

use App\Enums\ThemePreset;
use App\Settings\AppearanceSettings;
use App\Support\Theme\Color;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Nome, logo, favicon e cores do site. Trocar cores exige aprovar a prévia: a
 * legibilidade é responsabilidade de quem aprova (o aviso de contraste não bloqueia).
 */
class ManageAppearance extends SettingsPage
{
    protected static string $settings = AppearanceSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?string $slug = 'site/appearance';

    protected static ?int $navigationSort = 20;

    /** Contraste mínimo recomendado para texto (WCAG AA). */
    private const float MIN_CONTRAST = 4.5;

    public static function getNavigationGroup(): string
    {
        return __('settings.navigation_group');
    }

    public static function getNavigationLabel(): string
    {
        return __('settings.appearance.title');
    }

    public function getTitle(): string
    {
        return __('settings.appearance.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Group::make([
                Section::make(__('settings.appearance.identity'))
                    ->schema([
                        TextInput::make('site_name')
                            ->label(__('settings.appearance.site_name'))
                            ->required()
                            ->maxLength(80),
                        FileUpload::make('logo')
                            ->label(__('settings.appearance.logo'))
                            ->helperText(__('settings.appearance.logo_help'))
                            ->disk('public')
                            ->directory('site')
                            ->acceptedFileTypes(['image/svg+xml', 'image/png', 'image/webp', 'image/jpeg'])
                            ->maxSize(1024),
                        FileUpload::make('favicon')
                            ->label(__('settings.appearance.favicon'))
                            ->helperText(__('settings.appearance.favicon_help'))
                            ->disk('public')
                            ->directory('site')
                            ->acceptedFileTypes(['image/svg+xml', 'image/png'])
                            ->maxSize(512),
                    ]),
                Section::make(__('settings.appearance.colors'))
                    ->schema([
                        Select::make('preset')
                            ->label(__('settings.appearance.preset'))
                            ->helperText(__('settings.appearance.preset_help'))
                            ->options(ThemePreset::class)
                            ->dehydrated(false)
                            ->live()
                            ->afterStateUpdated(function (mixed $state, Set $set): void {
                                $preset = $state instanceof ThemePreset ? $state : ThemePreset::tryFrom((string) $state);

                                foreach ($preset?->colors() ?? [] as $field => $color) {
                                    $set($field, $color);
                                }
                            }),
                        ...array_map(
                            fn (string $field): ColorPicker => ColorPicker::make($field)
                                ->label(__("settings.appearance.{$field}"))
                                ->helperText(__("settings.appearance.{$field}_help"))
                                ->hexColor()
                                ->required()
                                ->live(),
                            AppearanceSettings::colorFields(),
                        ),
                    ]),
            ]),
            Group::make([
                Section::make(__('settings.appearance.preview'))
                    ->description(__('settings.appearance.preview_help'))
                    ->schema([
                        View::make('filament.settings.theme-preview')
                            ->viewData(fn (Get $get): array => [
                                'variables' => app(AppearanceSettings::class)->cssVariables(self::colors($get)),
                                'siteName' => (string) $get('site_name'),
                            ]),
                    ]),
                View::make('filament.settings.theme-contrast')
                    ->viewData(fn (Get $get): array => ['warnings' => self::contrastWarnings(self::colors($get))]),
                Section::make()
                    ->schema([
                        Checkbox::make('approve_colors')
                            ->label(__('settings.appearance.approve'))
                            ->helperText(__('settings.appearance.approve_help'))
                            ->dehydrated(false)
                            ->accepted(fn (Get $get): bool => self::colorsChanged($get))
                            ->validationMessages(['accepted' => __('settings.appearance.approve_required')]),
                    ]),
            ]),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private static function colors(Get $get): array
    {
        return collect(AppearanceSettings::colorFields())
            ->mapWithKeys(fn (string $field): array => [$field => Color::normalize((string) $get($field))])
            ->all();
    }

    private static function colorsChanged(Get $get): bool
    {
        $saved = app(AppearanceSettings::class);

        return collect(self::colors($get))
            ->contains(fn (string $color, string $field): bool => $color !== Color::normalize($saved->{$field}));
    }

    /**
     * Pares de cores usados juntos no site com contraste abaixo do recomendado.
     *
     * @param  array<string, string>  $colors
     * @return list<string>
     */
    public static function contrastWarnings(array $colors): array
    {
        $pairs = [
            ['color_text', 'color_background'],
            ['color_text', 'color_surface'],
            ['color_text_muted', 'color_background'],
            ['color_text_muted', 'color_surface'],
            ['color_accent', 'color_background'],
            ['color_accent_contrast', 'color_accent'],
        ];

        return collect($pairs)
            ->map(function (array $pair) use ($colors): ?string {
                $ratio = Color::contrast($colors[$pair[0]], $colors[$pair[1]]);

                return $ratio < self::MIN_CONTRAST
                    ? __('settings.appearance.contrast_warning', [
                        'foreground' => __("settings.appearance.{$pair[0]}"),
                        'background' => __("settings.appearance.{$pair[1]}"),
                        'ratio' => number_format($ratio, 1, ',', ''),
                    ])
                    : null;
            })
            ->filter()
            ->values()
            ->all();
    }
}
