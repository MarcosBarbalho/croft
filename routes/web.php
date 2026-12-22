<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ContactSubmissionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PostPreviewController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TagController;
use App\Http\Middleware\EnsurePageIsEnabled;
use App\Http\Middleware\ResolvePagePreview;
use Illuminate\Support\Facades\Route;

/*
 * Site público: URLs em português, nomes de rota em inglês.
 * Links "?preview=1" assinados no painel mostram o rascunho das páginas (ResolvePagePreview).
 */
Route::middleware(ResolvePagePreview::class)->group(function (): void {
    Route::get('/', HomeController::class)->name('home');

    // Páginas que o cliente pode desligar no painel (respondem 404 quando desligadas).
    Route::middleware(EnsurePageIsEnabled::class.':projects')->group(function (): void {
        Route::get('/projetos', [ProjectController::class, 'index'])->name('projects.index');
        Route::get('/projetos/{slug}', [ProjectController::class, 'show'])->name('projects.show');
    });

    // A pré-visualização assinada funciona mesmo com o blog desligado (uso do painel).
    Route::get('/blog/preview/{post}', PostPreviewController::class)->middleware('signed')->name('posts.preview');

    Route::middleware(EnsurePageIsEnabled::class.':blog')->group(function (): void {
        Route::get('/blog', [PostController::class, 'index'])->name('posts.index');
        Route::get('/blog/tag/{slug}', [TagController::class, 'show'])->name('posts.tag');
        Route::get('/blog/{slug}', [PostController::class, 'show'])->name('posts.show');
    });

    Route::get('/sobre', AboutController::class)->middleware(EnsurePageIsEnabled::class.':about')->name('about');
    Route::get('/contato', ContactController::class)->name('contact');
    Route::get('/privacidade', PrivacyController::class)->name('privacy');
});

// Envio do formulário do Contato (limite de envios por IP em AppServiceProvider).
Route::post('/contato', [ContactSubmissionController::class, 'store'])->middleware('throttle:contact-form')->name('contact.store');
