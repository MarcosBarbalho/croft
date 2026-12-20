<?php

namespace App\Support\Pages\Sections;

use App\Settings\ArchitectSettings;
use App\Settings\ContactSettings;
use App\Support\Value;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/**
 * Perfil do arquiteto no Sobre: foto, nome e registro do bloco global; bio e trajetória aqui.
 */
class ProfileSection extends SectionType
{
    public const int MAX_TIMELINE = 8;

    public function view(): string
    {
        return 'sections.profile';
    }

    public function fields(): array
    {
        return [
            TextInput::make('eyebrow')
                ->label(__('pages.fields.eyebrow'))
                ->helperText(__('pages.fields.architect_help'))
                ->maxLength(40),
            Textarea::make('bio')
                ->label(__('pages.fields.bio'))
                ->helperText(__('pages.fields.paragraphs_help'))
                ->rows(6)
                ->maxLength(1500),
            TextInput::make('timeline_title')->label(__('pages.fields.timeline_title'))->maxLength(40),
            Repeater::make('timeline')
                ->label(__('pages.fields.timeline'))
                ->helperText(__('pages.fields.list_max', ['max' => self::MAX_TIMELINE]))
                ->addActionLabel(__('pages.fields.add_item'))
                ->maxItems(self::MAX_TIMELINE)
                ->reorderable()
                ->columns(['default' => 1, 'md' => 4])
                ->schema([
                    TextInput::make('year')->label(__('pages.fields.year'))->required()->maxLength(10),
                    TextInput::make('text')->label(__('pages.fields.text'))->required()->maxLength(160)->columnSpan(['md' => 3]),
                ]),
            Toggle::make('show_social_links')
                ->label(__('pages.fields.show_social_links'))
                ->helperText(__('pages.fields.show_social_links_help')),
        ];
    }

    public function emptyContent(): array
    {
        return ['eyebrow' => null, 'bio' => null, 'timeline_title' => null, 'timeline' => [], 'show_social_links' => true];
    }

    public function viewData(array $content): array
    {
        return [
            ...$content,
            'architect' => app(ArchitectSettings::class),
            'paragraphs' => Value::paragraphs($content['bio'] ?? null),
            'socialLinks' => ($content['show_social_links'] ?? false) ? app(ContactSettings::class)->visibleSocialLinks() : [],
        ];
    }
}
