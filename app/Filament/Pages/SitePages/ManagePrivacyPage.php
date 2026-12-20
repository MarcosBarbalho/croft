<?php

namespace App\Filament\Pages\SitePages;

use App\Enums\SitePage;

class ManagePrivacyPage extends ManageSitePage
{
    protected static ?string $slug = 'pages/privacy';

    protected static ?int $navigationSort = 60;

    public static function sitePage(): SitePage
    {
        return SitePage::Privacy;
    }
}
