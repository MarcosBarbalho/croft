<?php

return [
    'caption' => 'Legenda',
    'image' => [
        'label' => 'Imagem com legenda',
        'description' => 'A imagem é otimizada automaticamente (WebP, até 1600 px).',
        'file' => 'Imagem',
        'alt' => 'Texto alternativo',
        'alt_help' => 'Descreva a imagem para quem não pode vê-la. Ex.: "Sala com pé-direito duplo e luz natural".',
        'align' => 'Posição',
        'align_help' => 'Nas laterais, a imagem fica ao lado do parágrafo seguinte, que a contorna. No celular, ocupa a largura toda.',
        'alignments' => [
            'wide' => 'Larga',
            'column' => 'Na coluna',
            'left' => 'À esquerda',
            'right' => 'À direita',
        ],
    ],
    'quote' => [
        'label' => 'Citação em destaque',
        'description' => 'Um trecho em letras grandes, para dar ênfase. Para uma citação discreta, use o botão de citação da barra.',
        'text' => 'Citação',
        'author' => 'Autor',
        'author_help' => 'Opcional. Ex.: "Lina Bo Bardi" ou "Cliente da Casa Mirante".',
    ],
    'embed' => [
        'label' => 'Vídeo ou post incorporado',
        'description' => 'Cole o link de um vídeo do YouTube ou Vimeo, ou de um post do Instagram.',
        'url' => 'Link',
        'unsupported' => 'Link não aceito. Use um link de vídeo do YouTube ou Vimeo, ou de um post do Instagram.',
        'play' => 'Reproduzir conteúdo do :provider',
        'title' => 'Conteúdo incorporado do :provider',
    ],
];
