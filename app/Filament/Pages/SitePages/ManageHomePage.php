<?php

namespace App\Filament\Pages\SitePages;

use App\Enums\SitePage;

class ManageHomePage extends ManageSitePage
{
    protected static ?string $slug = 'pages/home';

    protected static ?int $navigationSort = 10;

    public static function sitePage(): SitePage
    {
        return SitePage::Home;
    }
}
