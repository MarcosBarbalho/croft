<?php

namespace App\Filament\Pages;

use App\Enums\SocialNetwork;
use App\Filament\Pages\Concerns\ManagesNotifications;
use App\Models\Form;
use App\Settings\ContactSettings;
use App\Support\SocialLink;
use App\Support\Value;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Contato público (só email e redes sociais), o link da Área do cliente e quem é
 * avisado dos novos pedidos.
 */
class ManageContact extends SettingsPage
{
    use ManagesNotifications;

    protected static string $settings = ContactSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAtSymbol;

    protected static ?string $slug = 'site/contact';

    protected static ?int $navigationSort = 21;

    /** Duas classes de configurações: ou as duas são salvas, ou nenhuma. */
    protected ?bool $hasDatabaseTransactions = true;

    /** Limite de redes na lista (definido no código). */
    private const int MAX_SOCIAL_LINKS = 12;

    public static function getNavigationGroup(): string
    {
        return __('settings.navigation_group');
    }

    public static function getNavigationLabel(): string
    {
        return __('settings.contact.title');
    }

    public function getTitle(): string
    {
        return __('settings.contact.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('settings.contact.public'))
                ->description(__('settings.contact.public_help'))
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('email')
                        ->label(__('settings.contact.email'))
                        ->email()
                        ->maxLength(255),
                    TextInput::make('client_area_url')
                        ->label(__('settings.contact.client_area_url'))
                        ->helperText(__('settings.contact.client_area_url_help'))
                        ->url()
                        ->maxLength(255),
                ]),
            Section::make(__('settings.contact.form_section'))
                ->description(__('settings.contact.form_section_help'))
                ->columnSpanFull()
                ->schema([
                    Select::make('form_id')
                        ->label(__('settings.contact.form'))
                        ->helperText(__('settings.contact.form_help'))
                        ->options(fn (): array => Form::query()->orderBy('name')->pluck('name', 'id')->all()),
                ]),
            $this->notificationsSection(),
            Section::make(__('settings.social.title'))
                ->description(__('settings.social.help'))
                ->columnSpanFull()
                ->schema([
                    Repeater::make('social_links')
                        ->hiddenLabel()
                        ->addActionLabel(__('settings.social.add'))
                        ->maxItems(self::MAX_SOCIAL_LINKS)
                        ->reorderableWithDragAndDrop()
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => self::network($state['network'] ?? null)?->getLabel())
                        ->columns(2)
                        ->schema([
                            Select::make('network')
                                ->label(__('settings.social.network'))
                                ->options(SocialNetwork::class)
                                ->required()
                                ->live(),
                            TextInput::make('url')
                                ->label(__('settings.social.url'))
                                ->url()
                                ->regex('#^https?://#i')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('label')
                                ->label(__('settings.social.label'))
                                ->helperText(__('settings.social.label_help'))
                                ->maxLength(40),
                            Toggle::make('visible')
                                ->label(__('settings.social.visible'))
                                ->default(true)
                                ->inline(false),
                            FileUpload::make('icon')
                                ->label(__('settings.social.icon'))
                                ->helperText(__('settings.social.icon_help'))
                                ->disk('public')
                                ->directory(SocialLink::ICON_DIRECTORY)
                                ->acceptedFileTypes(['image/svg+xml'])
                                ->maxSize(50)
                                ->visible(fn (Get $get): bool => self::isOther($get('network')))
                                ->columnSpanFull(),
                        ]),
                ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, 'notifications' => $this->notificationsState()];
    }

    protected function afterSave(): void
    {
        $this->forgetTypedToken();
    }

    /**
     * O Repeater indexa os itens por UUID; salva como lista simples. Os avisos têm a
     * própria classe de configurações.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->saveNotifications($data['notifications'] ?? null);
        unset($data['notifications']);

        $links = $data['social_links'] ?? [];
        $data['social_links'] = is_array($links) ? array_values($links) : [];

        return $data;
    }

    private static function isOther(mixed $network): bool
    {
        return self::network($network) === SocialNetwork::Other;
    }

    /**
     * O estado do Select pode chegar como enum ou como string.
     */
    private static function network(mixed $state): ?SocialNetwork
    {
        return $state instanceof SocialNetwork ? $state : SocialNetwork::tryFrom(Value::string($state));
    }
}
