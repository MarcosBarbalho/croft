<?php

namespace App\Models;

use App\Enums\SitePage;
use App\Support\Pages\PagePreview;
use App\Support\Pages\PageSection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * Conteúdo editável de uma página do site, em rascunho e publicado.
 *
 * O conteúdo é um array por seção (['hero' => ['visible' => true, ...], ...]).
 * Na leitura, seções e campos que faltam vêm dos padrões do código e os que não
 * existem mais são descartados: seções novas aparecem sem precisar de migração.
 *
 * @property SitePage $key
 * @property array<string, mixed>|null $draft
 * @property array<string, mixed>|null $published
 * @property Carbon|null $published_at
 */
#[Fillable(['key', 'draft', 'published', 'published_at'])]
class Page extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'key' => SitePage::class,
            'draft' => 'array',
            'published' => 'array',
            'published_at' => 'datetime',
        ];
    }

    /**
     * A página, ainda não salva quando nunca foi editada (mostra os padrões).
     */
    public static function for(SitePage $page): self
    {
        return self::query()->firstOrNew(['key' => $page]);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function draftContent(): array
    {
        return $this->resolve($this->draft ?? $this->published);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function publishedContent(): array
    {
        return $this->resolve($this->published);
    }

    public function hasUnpublishedChanges(): bool
    {
        return $this->draft !== null && $this->draftContent() != $this->publishedContent();
    }

    /**
     * @param  array<array-key, mixed>  $content
     */
    public function saveDraft(array $content): void
    {
        $before = $this->draftContent();
        $this->draft = $this->resolve($content);
        $this->save();

        $changed = array_keys(array_filter(
            $this->draft,
            fn (array $section, string $key): bool => $section != ($before[$key] ?? null),
            ARRAY_FILTER_USE_BOTH,
        ));

        if ($changed !== []) {
            $this->log('draft_saved', ['old' => Arr::only($before, $changed), 'attributes' => Arr::only($this->draft, $changed)]);
        }
    }

    public function publish(): void
    {
        $this->published = $this->draftContent();
        $this->draft = null;
        $this->published_at = now();
        $this->save();

        $this->log('published');
    }

    /**
     * Volta o rascunho para o conteúdo publicado.
     */
    public function discardDraft(): void
    {
        $this->draft = null;
        $this->save();

        $this->log('draft_discarded');
    }

    /**
     * Seções visíveis da página para a requisição atual: o rascunho numa
     * pré-visualização assinada, senão o conteúdo publicado.
     *
     * @return array<string, PageSection>
     */
    public static function sectionsFor(SitePage $page): array
    {
        $record = self::for($page);

        return $record->visibleSections(app(PagePreview::class)->active ? $record->draftContent() : $record->publishedContent());
    }

    /**
     * Seções visíveis do conteúdo informado, prontas para a view, pela chave.
     *
     * @param  array<string, array<string, mixed>>  $content
     * @return array<string, PageSection>
     */
    public function visibleSections(array $content): array
    {
        $sections = [];

        foreach ($this->key->sections() as $key => $type) {
            if (! ($content[$key]['visible'] ?? false) || ! $type->isAvailable()) {
                continue;
            }

            $sections[$key] = new PageSection($key, $type->view(), $type->viewData($content[$key]));
        }

        return $sections;
    }

    /**
     * @param  array<array-key, mixed>|null  $stored
     * @return array<string, array<string, mixed>>
     */
    private function resolve(?array $stored): array
    {
        $content = [];

        foreach ($this->key->sections() as $key => $type) {
            $defaults = $this->key->defaults($key);
            $values = is_array($stored[$key] ?? null) ? $stored[$key] : [];

            /** @var array<string, mixed> $section */
            $section = array_replace($defaults, Arr::only($values, array_keys($defaults)));
            $section['visible'] = ! $type->isHideable() || (bool) $section['visible'];
            $content[$key] = $section;
        }

        return $content;
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function log(string $event, array $properties = []): void
    {
        activity('default')
            ->performedOn($this)
            ->event($event)
            ->withProperties($properties)
            ->log("page.{$this->key->value}");
    }
}
