<?php

namespace App\Support;

use App\Models\Post;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Sugestões escolhidas no painel (listas de ids): só os publicados, na ordem escolhida.
 */
final class Suggestions
{
    /**
     * @param  list<int>|null  $ids
     * @return Collection<int, Post>
     */
    public static function posts(?array $ids): Collection
    {
        return self::inChosenOrder(Post::query()->published()->with(['tags', 'media']), $ids);
    }

    /**
     * @param  list<int>|null  $ids
     * @return Collection<int, Project>
     */
    public static function projects(?array $ids): Collection
    {
        return self::inChosenOrder(Project::query()->published(), $ids);
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<int>|null  $ids
     * @return Collection<int, TModel>
     */
    private static function inChosenOrder(Builder $query, ?array $ids): Collection
    {
        $ids = array_map('intval', $ids ?? []);

        if ($ids === []) {
            return $query->getModel()->newCollection();
        }

        return $query->whereKey($ids)->get()
            ->sortBy(fn (Model $model): int|false => array_search($model->getKey(), $ids, true))
            ->values();
    }
}
