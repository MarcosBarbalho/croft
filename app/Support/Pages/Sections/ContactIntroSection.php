<?php

namespace App\Support\Pages\Sections;

use App\Settings\ContactSettings;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/**
 * Contato: título da página, convite, prazo de resposta, email e redes (coluna da
 * esquerda) e os textos fixos do formulário (pergunta da categoria, "Outro", botão).
 */
class ContactIntroSection extends SectionType
{
    public function view(): string
    {
        return 'sections.contact-intro';
    }

    public function fields(): array
    {
        return [
            TextInput::make('eyebrow')->label(__('pages.fields.eyebrow'))->maxLength(40),
            TextInput::make('title')->label(__('pages.fields.page_title'))->required()->maxLength(80),
            Textarea::make('lead')->label(__('pages.fields.lead'))->rows(3)->maxLength(300),
            TextInput::make('response_time')
                ->label(__('pages.fields.response_time'))
                ->helperText(__('pages.fields.response_time_help'))
                ->maxLength(60),
            Toggle::make('show_email')->label(__('pages.fields.show_email'))->helperText(__('pages.fields.show_social_links_help')),
            Toggle::make('show_social_links')->label(__('pages.fields.show_social_links'))->helperText(__('pages.fields.show_social_links_help')),
            TextInput::make('category_question')
                ->label(__('pages.fields.category_question'))
                ->helperText(__('pages.fields.category_question_help'))
                ->required()
                ->maxLength(80),
            TextInput::make('category_hint')
                ->label(__('pages.fields.category_hint'))
                ->helperText(__('pages.fields.category_hint_help'))
                ->required()
                ->maxLength(120),
            TextInput::make('other_label')
                ->label(__('pages.fields.other_label'))
                ->helperText(__('pages.fields.other_label_help'))
                ->required()
                ->maxLength(40),
            TextInput::make('submit_label')->label(__('pages.fields.submit_label'))->required()->maxLength(40),
            TextInput::make('form_note')->label(__('pages.fields.form_note'))->maxLength(120),
        ];
    }

    public function emptyContent(): array
    {
        return [
            'eyebrow' => null, 'title' => null, 'lead' => null, 'response_time' => null, 'show_email' => true, 'show_social_links' => true,
            'category_question' => null, 'category_hint' => null, 'other_label' => null, 'submit_label' => null, 'form_note' => null,
        ];
    }

    public function viewData(array $content): array
    {
        $contact = app(ContactSettings::class);

        return [
            ...$content,
            'email' => ($content['show_email'] ?? false) ? $contact->email : null,
            'socialLinks' => ($content['show_social_links'] ?? false) ? $contact->visibleSocialLinks() : [],
        ];
    }
}
