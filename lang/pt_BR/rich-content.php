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
    'gallery' => [
        'label' => 'Galeria',
        'description' => 'Fotos, vídeos e antes e depois, na ordem em que aparecem. O site monta o layout e mostra as fotos inteiras, no formato original.',
        'preview' => '{0} Galeria vazia|{1} Galeria: 1 item|[2,*] Galeria: :count itens',
    ],
    'compare' => [
        'description' => 'Duas fotos sobrepostas com uma alça para comparar. A foto de antes define o formato.',
    ],
    'project' => [
        'label' => 'Projeto do portfólio',
        'description' => 'Mostra um card do projeto, com capa e link. Se o projeto for despublicado, o card some.',
        'project' => 'Projeto',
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
