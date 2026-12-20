<?php

namespace App\Filament\Pages\SitePages;

use App\Enums\SitePage;

class ManageAboutPage extends ManageSitePage
{
    protected static ?string $slug = 'pages/about';

    protected static ?int $navigationSort = 40;

    public static function sitePage(): SitePage
    {
        return SitePage::About;
    }
}
