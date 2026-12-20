<?php

namespace App\Support\Pages;

/**
 * Indica se a requisição atual é uma pré-visualização assinada do rascunho
 * (definido pelo middleware ResolvePagePreview).
 */
final class PagePreview
{
    public bool $active = false;
}
