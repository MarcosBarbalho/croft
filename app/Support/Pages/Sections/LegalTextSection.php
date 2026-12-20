<?php

namespace App\Support\Pages\Sections;

use App\Settings\AppearanceSettings;
use App\Settings\ContactSettings;
use App\Support\Pages\TableOfContents;
use App\Support\Value;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\RichContentRenderer;

/**
 * Texto longo com índice gerado pelos títulos (ex.: Política de privacidade).
 * {escritorio} e {email} viram o nome do site e o email de contato.
 */
class LegalTextSection extends SectionType
{
    public function view(): string
    {
        return 'sections.legal-text';
    }

    public function fields(): array
    {
        return [
            RichEditor::make('body')
                ->label(__('pages.fields.body'))
                ->helperText(__('pages.fields.legal_body_help'))
                ->toolbarButtons([['bold', 'italic', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList']])
                ->fileAttachments(false)
                ->required(),
        ];
    }

    public function emptyContent(): array
    {
        return ['body' => null];
    }

    public function viewData(array $content): array
    {
        $html = RichContentRenderer::make(Value::string($content['body'] ?? null))->toHtml();

        return ['toc' => TableOfContents::from(self::fillPlaceholders($html))];
    }

    /**
     * Troca {escritorio} e {email} pelos dados do site (já escapados).
     */
    public static function fillPlaceholders(string $text): string
    {
        return strtr($text, [
            '{escritorio}' => e(app(AppearanceSettings::class)->site_name),
            '{email}' => e(app(ContactSettings::class)->email ?? ''),
        ]);
    }
}
