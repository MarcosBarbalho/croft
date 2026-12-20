<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PostPreviewController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TagController;
use Illuminate\Support\Facades\Route;

/*
 * Site público: URLs em português, nomes de rota em inglês.
 * Páginas sem lógica ainda usam Route::view; ganham controller quando precisarem de dados.
 */
Route::get('/', HomeController::class)->name('home');

Route::get('/projetos', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projetos/{slug}', [ProjectController::class, 'show'])->name('projects.show');

Route::get('/blog', [PostController::class, 'index'])->name('posts.index');
Route::get('/blog/tag/{slug}', [TagController::class, 'show'])->name('posts.tag');
Route::get('/blog/preview/{post}', PostPreviewController::class)->middleware('signed')->name('posts.preview');
Route::get('/blog/{slug}', [PostController::class, 'show'])->name('posts.show');

Route::view('/sobre', 'pages.about')->name('about');
Route::view('/contato', 'pages.contact')->name('contact');
Route::view('/privacidade', 'pages.privacy')->name('privacy');
