<?php

return [
    'model' => 'post',
    'plural' => 'posts',
    'navigation_group' => 'Blog',
    'title' => 'Título',
    'slug' => 'Endereço (slug)',
    'slug_help' => 'Parte final do endereço do post. Use letras minúsculas, números e hífens.',
    'excerpt' => 'Resumo',
    'excerpt_help' => 'Aparece na listagem do blog.',
    'content' => 'Conteúdo',
    'tags' => 'Tags',
    'status' => 'Status',
    'published_at' => 'Data de publicação',
    'published_at_help' => 'Com data futura, o post fica agendado e aparece sozinho no site nesse momento.',
    'meta_description' => 'Descrição para buscadores',
    'meta_description_help' => 'Até 160 caracteres. Se ficar em branco, usamos o resumo.',
    'sections' => [
        'content' => 'Conteúdo',
        'publication' => 'Publicação',
        'seo' => 'SEO',
    ],
    'preview' => 'Pré-visualizar',
    'preview_banner' => 'Pré-visualização: este post pode não estar publicado.',
    'updated_at' => 'Atualizado em',
];
