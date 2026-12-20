<?php

namespace App\Filament\Pages\SitePages;

use App\Enums\SitePage;

class ManageContactPage extends ManageSitePage
{
    protected static ?string $slug = 'pages/contact';

    protected static ?int $navigationSort = 50;

    public static function sitePage(): SitePage
    {
        return SitePage::Contact;
    }
}
