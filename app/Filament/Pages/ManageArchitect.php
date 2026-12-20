<?php

namespace App\Filament\Pages;

use App\Settings\ArchitectSettings;
use App\Support\Pages\ImageField;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Arquiteto responsável: aparece na home, no Sobre e na caixa do autor dos posts.
 */
class ManageArchitect extends SettingsPage
{
    protected static string $settings = ArchitectSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static ?string $slug = 'site/architect';

    protected static ?int $navigationSort = 23;

    public static function getNavigationGroup(): string
    {
        return __('settings.navigation_group');
    }

    public static function getNavigationLabel(): string
    {
        return __('settings.architect.title');
    }

    public function getTitle(): string
    {
        return __('settings.architect.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->description(__('settings.architect.help'))
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')->label(__('settings.architect.name'))->required()->maxLength(80),
                    TextInput::make('role')
                        ->label(__('settings.architect.role'))
                        ->helperText(__('settings.architect.role_help'))
                        ->maxLength(60),
                    TextInput::make('registration')
                        ->label(__('settings.architect.registration'))
                        ->helperText(__('settings.architect.registration_help'))
                        ->maxLength(40),
                    Textarea::make('short_bio')
                        ->label(__('settings.architect.short_bio'))
                        ->helperText(__('settings.architect.short_bio_help'))
                        ->rows(3)
                        ->maxLength(300)
                        ->columnSpanFull(),
                    ImageField::make('photo', __('settings.architect.photo'), '1600 × 2000 px')->columnSpanFull(),
                ]),
        ]);
    }
}
