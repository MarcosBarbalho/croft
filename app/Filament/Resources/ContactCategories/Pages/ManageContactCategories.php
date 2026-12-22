<?php

namespace App\Filament\Resources\ContactCategories\Pages;

use App\Filament\Resources\ContactCategories\ContactCategoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageContactCategories extends ManageRecords
{
    protected static string $resource = ContactCategoryResource::class;

    public function getSubheading(): string
    {
        return __('forms.categories.help');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
