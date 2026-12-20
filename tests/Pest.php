<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Testes de Feature e Browser usam a aplicação Laravel e recriam o banco
| `testing` a cada teste. Testes de Unit rodam sem o framework.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Browser');

// Feature tests não dependem dos assets compilados (CI sem `npm run build`);
// Browser tests precisam do CSS/JS reais e continuam usando o Vite.
pest()->beforeEach(function (): void {
    $this->withoutVite();
    // Uploads, fotos e miniaturas nunca vão para o disco real do ambiente de dev.
    Storage::fake('public');
})->in('Feature');

// O Chromium roda dentro do container `app` e não alcança o Vite dev server do
// container `node` (public/hot): Browser tests usam sempre o build (public/build).
pest()->beforeEach(function (): void {
    Vite::useHotFile(storage_path('framework/testing/vite.hot'));
})->in('Browser');
