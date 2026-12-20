<?php

use App\Http\Controllers\PostController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

/*
 * Site público: URLs em português, nomes de rota em inglês.
 * Páginas sem lógica ainda usam Route::view; ganham controller quando precisarem de dados.
 */
Route::view('/', 'pages.home')->name('home');

Route::get('/projetos', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projetos/{slug}', [ProjectController::class, 'show'])->name('projects.show');

Route::get('/blog', [PostController::class, 'index'])->name('posts.index');
Route::get('/blog/{slug}', [PostController::class, 'show'])->name('posts.show');

Route::view('/sobre', 'pages.about')->name('about');
Route::view('/contato', 'pages.contact')->name('contact');
Route::view('/privacidade', 'pages.privacy')->name('privacy');
