<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\Pages\Concerns\LogsTagChanges;
use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditPost extends EditRecord
{
    use LogsTagChanges;

    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label(__('posts.preview'))
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->url(fn (Post $record): string => PostResource::previewUrl($record))
                ->openUrlInNewTab(),
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }

    protected function beforeSave(): void
    {
        $this->rememberTagNames();
    }

    protected function afterSave(): void
    {
        $this->logTagChanges();
    }
}
