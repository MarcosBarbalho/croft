<?php

arch('php')->preset()->php();

arch('security')->preset()->security();

// Filament panel providers follow Filament's "*PanelProvider" naming convention.
arch('laravel')->preset()->laravel()->ignoring('App\Providers\Filament');
