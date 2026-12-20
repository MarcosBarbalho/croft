<?php

namespace App\Filament\Pages;

use App\Enums\ThemePreset;
use App\Settings\AppearanceSettings;
use App\Settings\ColorHistorySettings;
use App\Support\Theme\Color;
use App\Support\Value;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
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

    /**
     * Cores no ar antes de salvar (para guardar no histórico).
     *
     * @var array<string, string>
     */
    private array $previousColors = [];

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
                                $preset = $state instanceof ThemePreset ? $state : ThemePreset::tryFrom(Value::string($state));

                                foreach ($preset?->colors() ?? [] as $field => $color) {
                                    $set($field, $color);
                                }
                            }),
                        TextInput::make('palette_name')
                            ->label(__('settings.appearance.palette_name'))
                            ->helperText(__('settings.appearance.palette_name_help'))
                            ->maxLength(40)
                            ->dehydrated(false),
                        // Duas colunas iguais: menos rolagem, a prévia ao lado fica à vista.
                        Grid::make(['default' => 1, 'sm' => 2])
                            ->schema(array_map(
                                fn (string $field): ColorPicker => ColorPicker::make($field)
                                    ->label(__("settings.appearance.{$field}"))
                                    ->helperText(__("settings.appearance.{$field}_help"))
                                    ->hexColor()
                                    ->required()
                                    ->live(),
                                AppearanceSettings::colorFields(),
                            )),
                    ]),
                Section::make(__('settings.appearance.history'))
                    ->description(__('settings.appearance.history_help'))
                    ->collapsible()
                    ->schema([
                        View::make('filament.settings.color-history')
                            ->viewData(fn (Get $get): array => [
                                'palettes' => app(ColorHistorySettings::class)->palettes,
                                'liveColors' => app(AppearanceSettings::class)->colors(),
                                'formColors' => self::colors($get),
                            ]),
                    ]),
            ]),
            // Prévia, aviso e aprovação acompanham a rolagem (fixos abaixo da barra do topo).
            Group::make([
                Section::make(__('settings.appearance.preview'))
                    ->description(__('settings.appearance.preview_help'))
                    ->schema([
                        View::make('filament.settings.theme-preview')
                            ->viewData(fn (Get $get): array => [
                                'variables' => app(AppearanceSettings::class)->cssVariables(self::colors($get)),
                                'siteName' => Value::string($get('site_name')),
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
            ])->extraAttributes(['style' => 'position: sticky; top: 5rem; align-self: start']),
        ]);
    }

    protected function beforeSave(): void
    {
        $this->previousColors = app(AppearanceSettings::class)->colors();
    }

    /**
     * Cores novas entram no topo do histórico; as anteriores são guardadas antes,
     * para não se perderem na primeira troca.
     */
    protected function afterSave(): void
    {
        $current = app(AppearanceSettings::class)->colors();

        if ($current === $this->previousColors) {
            return;
        }

        $history = app(ColorHistorySettings::class);
        $history->ensure($this->previousColors);
        $history->record($current, Value::nullableString(trim(Value::string($this->data['palette_name'] ?? null))));
        $history->save();

        $this->data['palette_name'] = null;
        $this->data['approve_colors'] = false;
    }

    /**
     * Botão "Usar" do histórico: preenche as cores para revisar na prévia e salvar.
     */
    #[Exposed]
    public function usePalette(int $index): void
    {
        foreach (app(ColorHistorySettings::class)->colors($index) ?? [] as $field => $color) {
            $this->data[$field] = $color;
        }

        $this->data['approve_colors'] = false;
    }

    /**
     * Botão "Remover" do histórico. A combinação padrão e a que está no ar ficam.
     */
    #[Exposed]
    public function removePalette(int $index): void
    {
        $history = app(ColorHistorySettings::class);

        if (! $history->remove($index, app(AppearanceSettings::class)->colors())) {
            Notification::make()->title(__('settings.appearance.history_protected'))->warning()->send();

            return;
        }

        $history->save();

        Notification::make()->title(__('settings.appearance.history_removed'))->success()->send();
    }

    /**
     * @return array<string, string>
     */
    private static function colors(Get $get): array
    {
        return collect(AppearanceSettings::colorFields())
            ->mapWithKeys(fn (string $field): array => [$field => Color::normalize(Value::string($get($field)))])
            ->all();
    }

    private static function colorsChanged(Get $get): bool
    {
        return self::colors($get) !== app(AppearanceSettings::class)->colors();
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

        $warnings = [];

        foreach ($pairs as [$foreground, $background]) {
            $ratio = Color::contrast($colors[$foreground], $colors[$background]);

            if ($ratio < self::MIN_CONTRAST) {
                $warnings[] = Value::string(__('settings.appearance.contrast_warning', [
                    'foreground' => Value::string(__("settings.appearance.{$foreground}")),
                    'background' => Value::string(__("settings.appearance.{$background}")),
                    'ratio' => number_format($ratio, 1, ',', ''),
                ]));
            }
        }

        return $warnings;
    }
}
