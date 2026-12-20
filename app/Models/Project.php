<?php

namespace App\Models;

use App\Enums\ProjectCategory;
use App\Enums\PublicationStatus;
use App\Models\Concerns\HasPublication;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Projeto do portfólio. Capa e galeria virão do medialibrary (passo 7).
 *
 * @property PublicationStatus $status
 * @property Carbon|null $published_at
 * @property ProjectCategory|null $category
 */
#[Fillable([
    'title', 'slug', 'summary', 'description', 'location', 'year', 'area',
    'category', 'status', 'published_at', 'sort_order', 'is_featured',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, HasPublication, LogsActivity, SoftDeletes;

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
            'is_featured' => 'boolean',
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
     * "Residencial · Cidade · 2026", sem as partes vazias.
     */
    public function meta(): string
    {
        return collect([$this->category?->getLabel(), $this->location, $this->year])->filter()->implode(' · ');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'title', 'slug', 'summary', 'description', 'location', 'year', 'area',
                'category', 'status', 'published_at', 'sort_order', 'is_featured',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
