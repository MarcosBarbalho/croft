<?php

namespace App\Support\Pages;

use DOMDocument;
use DOMElement;
use Illuminate\Support\Str;

/**
 * Índice de um texto longo (ex.: Política de privacidade): cada <h2> ganha um id
 * para o link do índice.
 */
final readonly class TableOfContents
{
    /**
     * @param  list<array{id: string, text: string}>  $items
     */
    public function __construct(
        public string $html,
        public array $items,
    ) {}

    public static function from(string $html): self
    {
        if (trim($html) === '') {
            return new self('', []);
        }

        $document = new DOMDocument;
        // O prefixo de codificação mantém acentos; os avisos de HTML5 são ignorados.
        @$document->loadHTML('<?xml encoding="utf-8"?><div id="toc-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        $items = [];
        $used = [];

        foreach ($document->getElementsByTagName('h2') as $heading) {
            /** @var DOMElement $heading */
            $text = trim($heading->textContent);
            $id = Str::slug($text) ?: 'secao';
            $id = isset($used[$id]) ? $id.'-'.(++$used[$id]) : $id;
            $used[$id] ??= 1;

            $heading->setAttribute('id', $id);
            $items[] = ['id' => $id, 'text' => $text];
        }

        $root = $document->getElementById('toc-root');
        $output = '';

        foreach ($root->childNodes ?? [] as $child) {
            $output .= $document->saveHTML($child);
        }

        return new self($output, $items);
    }
}
