<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\Pages\Concerns\LogsTagChanges;
use App\Filament\Resources\Posts\PostResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePost extends CreateRecord
{
    use LogsTagChanges;

    protected static string $resource = PostResource::class;

    protected function afterCreate(): void
    {
        $this->logTagChanges();
    }

    /**
     * Após criar, segue para a edição (onde ficam a pré-visualização e as demais ações).
     */
    protected function getRedirectUrl(): string
    {
        return PostResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
