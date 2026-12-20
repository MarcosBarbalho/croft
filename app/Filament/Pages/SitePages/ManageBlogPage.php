<?php

namespace App\Filament\Pages\SitePages;

use App\Enums\SitePage;

class ManageBlogPage extends ManageSitePage
{
    protected static ?string $slug = 'pages/blog';

    protected static ?int $navigationSort = 30;

    public static function sitePage(): SitePage
    {
        return SitePage::Blog;
    }
}
