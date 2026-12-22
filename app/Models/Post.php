<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Models\Concerns\HasPublication;
use App\Models\Concerns\HasSuggestions;
use App\Support\RichContent;
use App\Support\Suggestions;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property PublicationStatus $status
 * @property Carbon|null $published_at
 * @property string|null $content
 * @property string|null $excerpt
 * @property string|null $meta_description
 * @property int|null $project_id projeto relacionado (chamada no fim do post)
 */
#[Fillable(['title', 'slug', 'excerpt', 'content', 'meta_description', 'project_id', 'status', 'published_at'])]
class Post extends Model implements HasMedia
{
    /** @use HasFactory<PostFactory> */
    use HasFactory, HasPublication, HasSuggestions, InteractsWithMedia, LogsActivity, SoftDeletes;

    public const string COVER = 'cover';

    /**
     * Projeto relacionado: o post conta o processo, o projeto mostra o resultado.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Projeto relacionado, só se estiver publicado (senão o post não o mostra).
     */
    public function publishedProject(): ?Project
    {
        return $this->project?->isLive() ? $this->project : null;
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * Conteúdo pronto para exibir no site: sanitizado, com os blocos de imagem e
     * embed gerados pelo nosso código.
     */
    public function renderedContent(): HtmlString
    {
        return RichContent::render($this->content);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COVER)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    /**
     * Versões da capa em WebP. Geradas na hora do upload (sem fila), para não
     * depender de um worker rodando.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        // Opções da conversão antes do redimensionamento: fit() e format() vêm do driver de imagem.
        $this->addMediaConversion('thumb')
            ->performOnCollections(self::COVER)
            ->nonQueued()
            ->fit(Fit::Crop, 320, 200)
            ->format('webp');

        $this->addMediaConversion('card')
            ->performOnCollections(self::COVER)
            ->nonQueued()
            ->fit(Fit::Crop, 960, 600)
            ->format('webp');

        $this->addMediaConversion('large')
            ->performOnCollections(self::COVER)
            ->nonQueued()
            ->fit(Fit::Max, 1920, 1920)
            ->format('webp');
    }

    /**
     * URL da capa na versão pedida, ou a original enquanto a versão não existir.
     */
    public function coverUrl(string $conversion = 'card'): ?string
    {
        return $this->getFirstMedia(self::COVER)?->getAvailableUrl([$conversion]);
    }

    /**
     * Descrição para buscadores: a meta descrição ou, na falta dela, o resumo.
     */
    /**
     * Tempo de leitura estimado (200 palavras por minuto), no mínimo 1.
     */
    public function readingMinutes(): int
    {
        $words = str_word_count(strip_tags(str_replace('<', ' <', (string) $this->content)));

        return max(1, (int) ceil($words / 200));
    }

    public function seoDescription(): ?string
    {
        return $this->meta_description ?: $this->excerpt;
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
            ->logOnly(['title', 'slug', 'excerpt', 'content', 'meta_description', 'project_id', 'suggested_post_ids', 'suggested_project_ids', 'status', 'published_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
