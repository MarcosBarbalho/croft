<?php

namespace App\Models\Concerns;

use App\Enums\PublicationStatus;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Fluxo de publicação compartilhado por posts e projetos.
 * Requer as colunas `status` (PublicationStatus) e `published_at`.
 */
trait HasPublication
{
    public function initializeHasPublication(): void
    {
        $this->mergeCasts([
            'status' => PublicationStatus::class,
            'published_at' => 'datetime',
        ]);
    }

    /**
     * Visíveis no site: publicados e com data de publicação já alcançada.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', PublicationStatus::Published)
            ->where('published_at', '<=', now());
    }

    /**
     * Visível no site agora (mesma regra do escopo published).
     */
    public function isLive(): bool
    {
        return $this->status === PublicationStatus::Published
            && $this->published_at?->isPast() === true;
    }

    public function isScheduled(): bool
    {
        return $this->status === PublicationStatus::Published
            && $this->published_at?->isFuture() === true;
    }
}
