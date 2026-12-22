<?php

namespace App\Models;

use App\Enums\ProjectCategory;
use App\Enums\ProjectSituation;
use App\Enums\PublicationStatus;
use App\Models\Concerns\HasPublication;
use App\Models\Concerns\HasSuggestions;
use App\Support\Images\ResponsiveImage;
use App\Support\Images\SectionImage;
use App\Support\Projects\GalleryRow;
use App\Support\Projects\ProjectGallery;
use App\Support\Suggestions;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Projeto do portfólio. Capa e galeria ficam no próprio registro (JSON), com texto
 * alternativo, legenda e ponto focal por foto; os arquivos são WebP gerados por
 * App\Support\Images\SectionImage.
 *
 * @property PublicationStatus $status
 * @property Carbon|null $published_at
 * @property ProjectCategory|null $category
 * @property ProjectSituation|null $situation
 * @property array<string, mixed>|null $cover
 * @property list<array{type: string, data: array<string, mixed>}>|null $gallery
 */
#[Fillable([
    'title', 'slug', 'summary', 'description', 'cover', 'gallery', 'location', 'year', 'area',
    'category', 'situation', 'status', 'published_at', 'sort_order',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, HasPublication, HasSuggestions, LogsActivity, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ProjectCategory::class,
            'year' => 'integer',
            'area' => 'decimal:2',
            'sort_order' => 'integer',
            'situation' => ProjectSituation::class,
            'cover' => 'array',
            'gallery' => 'array',
        ];
    }

    /**
     * Ordem manual definida pelo cliente; empate pelo mais recente.
     *
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderByDesc('published_at');
    }

    /**
     * Posts ligados ao projeto (os que contam o processo dele).
     *
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * "Residencial · Cidade · 2026", sem as partes vazias.
     */
    public function meta(): string
    {
        return collect([$this->category?->getLabel(), $this->location, $this->year])->filter()->implode(' · ');
    }

    /**
     * Capa pronta para exibir, ou null quando não há foto.
     */
    public function coverImage(): ?ResponsiveImage
    {
        return SectionImage::resolve($this->cover);
    }

    /**
     * Galeria agrupada nas linhas do layout orgânico.
     *
     * @return list<GalleryRow>
     */
    public function galleryRows(): array
    {
        return ProjectGallery::rows($this->gallery ?? []);
    }

    /**
     * Posts afins escolhidos no painel (só os publicados, na ordem escolhida).
     *
     * @return Collection<int, Post>
     */
    public function suggestedPosts(): Collection
    {
        return Suggestions::posts($this->suggested_post_ids);
    }

    /**
     * Projetos afins escolhidos no painel (só os publicados, na ordem escolhida).
     *
     * @return Collection<int, Project>
     */
    public function suggestedProjects(): Collection
    {
        return Suggestions::projects($this->suggested_project_ids);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'title', 'slug', 'summary', 'description', 'cover', 'gallery', 'location', 'year', 'area',
                'category', 'situation', 'status', 'published_at', 'sort_order',
                'suggested_post_ids', 'suggested_project_ids',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
