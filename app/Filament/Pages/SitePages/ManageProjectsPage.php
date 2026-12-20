<?php

namespace App\Filament\Pages\SitePages;

use App\Enums\SitePage;

class ManageProjectsPage extends ManageSitePage
{
    protected static ?string $slug = 'pages/projects';

    protected static ?int $navigationSort = 20;

    public static function sitePage(): SitePage
    {
        return SitePage::Projects;
    }
}
