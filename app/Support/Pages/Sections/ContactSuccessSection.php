<?php

namespace App\Support\Pages\Sections;

use App\Support\Images\SectionImage;
use App\Support\Pages\ImageField;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;

/**
 * Tela exibida depois do envio do formulário: agradecimento, próximos passos e links.
 */
class ContactSuccessSection extends SectionType
{
    public const int MAX_STEPS = 4;

    public function view(): string
    {
        return 'sections.contact-success';
    }

    public function fields(): array
    {
        return [
            TextInput::make('title')
                ->label(__('pages.fields.title'))
                ->helperText(__('pages.fields.success_title_help'))
                ->required()
                ->maxLength(80),
            Textarea::make('text')->label(__('pages.fields.text'))->rows(2)->maxLength(240),
            TextInput::make('steps_title')->label(__('pages.fields.steps_title'))->maxLength(60),
            Repeater::make('steps')
                ->label(__('pages.fields.steps'))
                ->helperText(__('pages.fields.list_max', ['max' => self::MAX_STEPS]))
                ->addActionLabel(__('pages.fields.add_item'))
                ->maxItems(self::MAX_STEPS)
                ->reorderable()
                ->columns(2)
                ->schema([
                    TextInput::make('title')->label(__('pages.fields.title'))->required()->maxLength(60),
                    TextInput::make('text')->label(__('pages.fields.text'))->maxLength(140),
                ]),
            Fieldset::make(__('pages.fields.projects_link'))
                ->schema([
                    TextInput::make('projects_eyebrow')->label(__('pages.fields.eyebrow'))->maxLength(40),
                    TextInput::make('projects_label')->label(__('pages.fields.link_label'))->required()->maxLength(40),
                    ImageField::make('projects_image', __('pages.fields.background_image'), '1200 × 600 px')->columnSpanFull(),
                ]),
            Fieldset::make(__('pages.fields.blog_link'))
                ->schema([
                    TextInput::make('blog_eyebrow')->label(__('pages.fields.eyebrow'))->maxLength(40),
                    TextInput::make('blog_label')->label(__('pages.fields.link_label'))->required()->maxLength(40),
                    ImageField::make('blog_image', __('pages.fields.background_image'), '1200 × 600 px')->columnSpanFull(),
                ]),
        ];
    }

    public function emptyContent(): array
    {
        return [
            'title' => null,
            'text' => null,
            'steps_title' => null,
            'steps' => [],
            'projects_eyebrow' => null,
            'projects_label' => null,
            'projects_image' => ImageField::empty(),
            'blog_eyebrow' => null,
            'blog_label' => null,
            'blog_image' => ImageField::empty(),
        ];
    }

    public function viewData(array $content): array
    {
        return [
            ...$content,
            'projects_image' => SectionImage::resolve($content['projects_image'] ?? null),
            'blog_image' => SectionImage::resolve($content['blog_image'] ?? null),
        ];
    }
}
