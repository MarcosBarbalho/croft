<?php

return [
    'navigation_group' => 'Páginas',
    'preview_banner' => 'Pré-visualização do rascunho: o site no ar ainda não mudou.',
    'carousel_label' => 'Destaques',
    'see_project' => 'Ver projeto',
    'section_unavailable' => 'A página ligada a esta seção está desligada (Site → Layout), então ela não aparece no site.',

    'names' => [
        'home' => 'Home',
    ],

    'status' => [
        'unpublished_changes' => 'Há alterações salvas que ainda não foram publicadas.',
        'published_at' => 'Publicada em :date. Salvar guarda um rascunho; o site só muda ao publicar.',
        'defaults' => 'Ainda com o conteúdo padrão. Salvar guarda um rascunho; o site só muda ao publicar.',
    ],

    'actions' => [
        'save' => 'Salvar rascunho',
        'preview' => 'Pré-visualizar',
        'preview_help' => 'Mostra o último rascunho salvo.',
        'publish' => 'Publicar',
        'publish_confirm' => 'Salva o rascunho e coloca no ar. Continuar?',
        'discard' => 'Descartar rascunho',
        'discard_confirm' => 'As alterações não publicadas serão perdidas e o formulário volta ao conteúdo no ar.',
    ],

    'notifications' => [
        'saved' => 'Rascunho salvo.',
        'published' => 'Página publicada.',
        'discarded' => 'Rascunho descartado.',
    ],

    'sections' => [
        'home' => [
            'hero' => 'Carrossel do topo',
            'architect' => 'Arquiteto',
            'projects_cta' => 'Chamada antes dos projetos',
            'projects' => 'Projetos',
            'about_cta' => 'Chamada antes do Sobre',
            'about' => 'Sobre o escritório',
            'blog_cta' => 'Chamada antes do blog',
            'blog' => 'Blog',
        ],
    ],

    'fields' => [
        'visible' => 'Mostrar esta seção no site',
        'eyebrow' => 'Texto pequeno acima do título',
        'title' => 'Título',
        'text' => 'Texto',
        'intro' => 'Introdução',
        'link_label' => 'Texto do link',
        'name' => 'Nome',
        'registration' => 'Registro profissional',
        'registration_help' => 'Ex.: CAU A123456-7.',
        'quote' => 'Citação',
        'show_social_links' => 'Mostrar redes sociais',
        'show_social_links_help' => 'As redes cadastradas em Site → Contato.',
        'photo' => 'Foto',
        'background_image' => 'Foto de fundo',
        'image_help' => 'Tamanho recomendado: :size. JPG, PNG ou WebP até 12 MB; o site gera versões otimizadas.',
        'alt' => 'Descrição da foto',
        'alt_help' => 'Para leitores de tela e buscadores. Ex.: "Sala com pé-direito duplo e painel de madeira".',
        'focus' => 'Ponto que não pode ser cortado',
        'focus_help' => 'Em telas de outro formato a foto é recortada; esta parte fica sempre à vista.',
        'slides' => 'Fotos',
        'slides_help' => 'Até :max fotos. Arraste para mudar a ordem.',
        'add_slide' => 'Adicionar foto',
        'caption' => 'Legenda',
        'project_link' => 'Link para projeto',
        'project_link_help' => 'Opcional. Só projetos publicados.',
    ],

    'focal_points' => [
        'center' => 'Centro',
        'top' => 'Topo',
        'bottom' => 'Base',
        'left' => 'Esquerda',
        'right' => 'Direita',
        'top-left' => 'Topo à esquerda',
        'top-right' => 'Topo à direita',
        'bottom-left' => 'Base à esquerda',
        'bottom-right' => 'Base à direita',
    ],

    // Conteúdo inicial das seções, até o cliente editar.
    'defaults' => [
        'home' => [
            'architect' => [
                'eyebrow' => 'Arquiteto responsável',
                'name' => 'Nome do arquiteto',
                'registration' => 'CAU A000000-0',
                'quote' => 'Cada projeto começa ouvindo quem vai viver o espaço. O desenho vem depois, para durar.',
            ],
            'projects_cta' => [
                'eyebrow' => 'Novo projeto',
                'title' => 'Tem um terreno, uma reforma ou uma ideia?',
                'text' => 'Conte o que você imagina e vamos conversar.',
            ],
            'projects' => [
                'eyebrow' => 'Portfólio',
                'title' => 'Projetos recentes',
                'intro' => 'Residências, espaços comerciais e interiores, do primeiro croqui à obra entregue.',
                'link_label' => 'Ver todos os projetos',
            ],
            'about_cta' => [
                'eyebrow' => 'Interiores',
                'title' => 'Quer transformar um ambiente da sua casa?',
            ],
            'about' => [
                'eyebrow' => 'O escritório',
                'title' => 'Espaços pensados para durar e para serem vividos.',
                'text' => 'Um escritório pequeno, com atenção a cada detalhe: do estudo do terreno à escolha dos materiais.',
                'link_label' => 'Conheça o escritório',
            ],
            'blog_cta' => [
                'eyebrow' => 'Conversa',
                'title' => 'Ficou com alguma dúvida?',
                'text' => 'Escreva para nós.',
            ],
            'blog' => [
                'eyebrow' => 'Blog',
                'title' => 'Ideias e bastidores',
                'link_label' => 'Ver todos os posts',
            ],
        ],
    ],
];
