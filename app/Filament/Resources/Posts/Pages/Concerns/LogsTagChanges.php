<?php

namespace App\Filament\Resources\Posts\Pages\Concerns;

use App\Models\Post;

/**
 * O activitylog não registra mudanças em relações N:N; aqui as tags
 * do post são comparadas antes e depois de salvar e a diferença vai para o log.
 */
trait LogsTagChanges
{
    /** @var list<string> */
    protected array $tagNamesBeforeSave = [];

    protected function rememberTagNames(): void
    {
        $this->tagNamesBeforeSave = $this->currentTagNames();
    }

    protected function logTagChanges(): void
    {
        $current = $this->currentTagNames();

        if ($current === $this->tagNamesBeforeSave) {
            return;
        }

        /** @var Post $post */
        $post = $this->getRecord();

        activity()
            ->performedOn($post)
            ->event('tags_updated')
            ->withProperties([
                'old' => ['tags' => implode(', ', $this->tagNamesBeforeSave)],
                'attributes' => ['tags' => implode(', ', $current)],
            ])
            ->log('tags_updated');
    }

    /**
     * @return list<string>
     */
    private function currentTagNames(): array
    {
        /** @var Post $post */
        $post = $this->getRecord();

        /** @var list<string> */
        return $post->tags()->orderBy('name')->pluck('name')->values()->all();
    }
}
