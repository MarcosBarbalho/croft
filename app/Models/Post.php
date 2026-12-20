<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Models\Concerns\HasPublication;
use Database\Factories\PostFactory;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property PublicationStatus $status
 * @property Carbon|null $published_at
 * @property string|null $content
 * @property string|null $excerpt
 * @property string|null $meta_description
 */
#[Fillable(['title', 'slug', 'excerpt', 'content', 'meta_description', 'status', 'published_at'])]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory, HasPublication, LogsActivity, SoftDeletes;

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * Conteúdo pronto para exibir no site: renderizado pelo Filament e sanitizado
     * (remove scripts, iframes e qualquer HTML fora da lista segura).
     */
    public function renderedContent(): HtmlString
    {
        return new HtmlString(RichContentRenderer::make($this->content ?? '')->toHtml());
    }

    /**
     * Descrição para buscadores: a meta descrição ou, na falta dela, o resumo.
     */
    public function seoDescription(): ?string
    {
        return $this->meta_description ?: $this->excerpt;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'slug', 'excerpt', 'content', 'meta_description', 'status', 'published_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
