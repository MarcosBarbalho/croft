<?php

namespace App\Filament\Pages;

use App\Settings\LayoutSettings;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Partes comuns a todas as páginas: páginas ligadas, menu, rodapé e o bloco final de contato.
 */
class ManageLayout extends SettingsPage
{
    protected static string $settings = LayoutSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3BottomLeft;

    protected static ?string $slug = 'site/layout';

    protected static ?int $navigationSort = 22;

    public static function getNavigationGroup(): string
    {
        return __('settings.navigation_group');
    }

    public static function getNavigationLabel(): string
    {
        return __('settings.layout.title');
    }

    public function getTitle(): string
    {
        return __('settings.layout.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('settings.layout.pages'))
                ->description(__('settings.layout.pages_help'))
                ->columns(3)
                ->columnSpanFull()
                ->schema(array_map(
                    fn (string $page, string $property): Toggle => Toggle::make($property)->label(__("settings.layout.page_names.{$page}")),
                    array_keys(LayoutSettings::toggleablePages()),
                    LayoutSettings::toggleablePages(),
                )),
            Section::make(__('settings.layout.navigation'))
                ->description(__('settings.layout.navigation_help'))
                ->columns(5)
                ->columnSpanFull()
                ->schema(array_map(
                    fn (string $page): TextInput => TextInput::make("nav_{$page}")
                        ->label(__("settings.layout.page_names.{$page}"))
                        ->required()
                        ->maxLength(24),
                    ['home', 'projects', 'blog', 'about', 'contact'],
                )),
            Section::make(__('settings.layout.final_cta'))
                ->description(__('settings.layout.final_cta_help'))
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Toggle::make('final_cta_visible')
                        ->label(__('settings.layout.final_cta_visible'))
                        ->live()
                        ->columnSpanFull(),
                    TextInput::make('final_cta_eyebrow')
                        ->label(__('settings.layout.final_cta_eyebrow'))
                        ->required()
                        ->maxLength(40),
                    TextInput::make('final_cta_button')
                        ->label(__('settings.layout.final_cta_button'))
                        ->required()
                        ->maxLength(40),
                    TextInput::make('final_cta_title')
                        ->label(__('settings.layout.final_cta_title'))
                        ->required()
                        ->maxLength(120)
                        ->columnSpanFull(),
                ]),
            Section::make(__('settings.layout.footer'))
                ->columnSpanFull()
                ->schema([
                    Textarea::make('footer_note')
                        ->label(__('settings.layout.footer_note'))
                        ->helperText(__('settings.layout.footer_note_help'))
                        ->rows(2)
                        ->maxLength(240),
                ]),
        ]);
    }
}
