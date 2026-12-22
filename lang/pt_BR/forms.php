<?php

return [
    'navigation_group' => 'Triagem',
    'model' => 'formulário',
    'plural' => 'formulários',
    'name' => 'Nome do formulário',
    'name_help' => 'Só para o painel; o visitante não vê.',
    'groups' => 'Grupos de perguntas',
    'groups_help' => 'Cada grupo aparece numerado no site (1, 2, 3…). Dentro dele, as perguntas na ordem desta lista.',
    'add_group' => 'Adicionar grupo',
    'group_title' => 'Título do grupo',
    'fields' => 'Perguntas',
    'add_field' => 'Adicionar pergunta',
    'field' => [
        'label' => 'Pergunta',
        'type' => 'Tipo de resposta',
        'required' => 'Obrigatória',
        'placeholder' => 'Texto de exemplo',
        'placeholder_help' => 'Aparece apagado dentro do campo, antes de o visitante escrever.',
        'options' => 'Opções',
        'options_help' => 'Digite cada opção e tecle Enter.',
        'new_option' => 'Nova opção',
        'half' => 'Meia largura',
        'half_help' => 'Duas perguntas de meia largura seguidas ficam lado a lado.',
    ],
    'fields_count' => 'Perguntas',
    'submissions_count' => 'Respostas',
    'version' => 'Versão',
    'updated_at' => 'Atualizado em',
    'in_use' => 'Uso no Contato',
    'not_in_use' => 'Fora do site',
    'default_form' => 'Padrão',
    'field_types' => [
        'text' => 'Texto curto',
        'email' => 'Email',
        'tel' => 'Telefone',
        'textarea' => 'Texto longo',
        'select' => 'Lista de opções',
        'checkbox' => 'Caixa de marcar',
        'choice' => 'Escolha em botões',
    ],
    'categories' => [
        'model' => 'categoria',
        'plural' => 'categorias',
        'help' => 'O visitante escolhe uma categoria na página Contato e responde o formulário dela. Arraste para mudar a ordem no site.',
        'name' => 'Nome',
        'name_help' => 'Aparece como botão no Contato. Ex.: Residencial, Reforma.',
        'slug' => 'Endereço (slug)',
        'slug_help' => 'Usado no link direto: /contato?tipo=slug. Em branco, é gerado do nome.',
        'form' => 'Formulário',
        'form_help' => 'Um mesmo formulário pode servir a várias categorias.',
        'default_form' => 'Formulário padrão',
        'visible' => 'Visível no site',
        'visible_help' => 'Categorias com respostas não podem ser excluídas; oculte-as.',
    ],
    // Textos do formulário no site.
    'public' => [
        'optional' => '(opcional)',
        'select_placeholder' => 'Selecione',
        'consent' => 'Concordo com o uso dos meus dados para retorno deste contato, conforme a :link.',
        'privacy_link' => 'Política de privacidade',
        'has_errors' => 'Confira os campos destacados.',
        'too_many' => 'Recebemos muitos envios em pouco tempo. Tente de novo mais tarde ou escreva para o nosso email.',
        'turnstile_failed' => 'Não conseguimos confirmar que você não é um robô. Tente de novo.',
        'honeypot_label' => 'Deixe este campo em branco',
        'validation' => [
            'required' => 'Campo obrigatório.',
            'accepted' => 'Marque para continuar.',
            'email' => 'Informe um email válido.',
            'in' => 'Escolha uma das opções.',
            'max' => 'Resposta longa demais.',
            'regex' => 'Informe um telefone válido, com DDD.',
            'string' => 'Resposta inválida.',
            'category' => 'Escolha uma das opções acima.',
            'consent' => 'Para enviar, aceite o uso dos dados para o retorno do contato.',
        ],
    ],
    // Formulários e categorias criados na instalação (o cliente ajusta no painel).
    // O padrão é curto: serve à opção "Outro" e às categorias sem formulário próprio.
    'default' => [
        'name' => 'Contato geral',
        'groups' => [
            ['title' => 'Sobre você', 'fields' => [
                ['label' => 'Nome', 'type' => 'text', 'required' => true],
                ['label' => 'Email', 'type' => 'email', 'required' => true, 'half' => true, 'placeholder' => 'voce@email.com'],
                ['label' => 'Telefone ou WhatsApp', 'type' => 'tel', 'required' => true, 'half' => true, 'placeholder' => '(00) 00000-0000'],
            ]],
            ['title' => 'Sobre o projeto', 'fields' => [
                ['label' => 'Cidade', 'type' => 'text', 'required' => false, 'half' => true, 'placeholder' => 'Onde fica o imóvel'],
                ['label' => 'Quando quer começar?', 'type' => 'select', 'required' => false, 'half' => true, 'options' => ['Nos próximos 3 meses', 'Em 3 a 6 meses', 'Em 6 a 12 meses', 'Ainda não sei']],
                ['label' => 'Conte sobre o seu projeto', 'type' => 'textarea', 'required' => true, 'placeholder' => 'O que você imagina, onde fica, quem vai usar o espaço…'],
            ]],
        ],
    ],
    'presets' => [
        'forms' => [
            'new_build' => [
                'name' => 'Projeto novo',
                'groups' => [
                    ['title' => 'Sobre você', 'fields' => [
                        ['label' => 'Nome', 'type' => 'text', 'required' => true],
                        ['label' => 'Email', 'type' => 'email', 'required' => true, 'half' => true, 'placeholder' => 'voce@email.com'],
                        ['label' => 'Telefone ou WhatsApp', 'type' => 'tel', 'required' => true, 'half' => true, 'placeholder' => '(00) 00000-0000'],
                    ]],
                    ['title' => 'O terreno', 'fields' => [
                        ['label' => 'Você já tem o terreno?', 'type' => 'choice', 'required' => true, 'options' => ['Sim', 'Estou procurando', 'Ainda não']],
                        ['label' => 'Cidade', 'type' => 'text', 'required' => true, 'half' => true, 'placeholder' => 'Onde fica (ou vai ficar) o terreno'],
                        ['label' => 'Área do terreno', 'type' => 'text', 'required' => false, 'half' => true, 'placeholder' => 'Ex.: 360 m²'],
                    ]],
                    ['title' => 'O projeto', 'fields' => [
                        ['label' => 'Área construída desejada', 'type' => 'text', 'required' => false, 'half' => true, 'placeholder' => 'Ex.: 250 m²'],
                        ['label' => 'Pavimentos', 'type' => 'select', 'required' => false, 'half' => true, 'options' => ['Térreo', '2 pavimentos', '3 ou mais', 'Ainda não sei']],
                        ['label' => 'O que não pode faltar?', 'type' => 'textarea', 'required' => true, 'placeholder' => 'Ambientes, número de quartos, como o espaço vai ser usado, referências…'],
                    ]],
                    ['title' => 'Planejamento', 'fields' => [
                        ['label' => 'Faixa de investimento', 'type' => 'select', 'required' => true, 'half' => true, 'options' => ['Até R$ 300 mil', 'De R$ 300 mil a R$ 600 mil', 'De R$ 600 mil a R$ 1 milhão', 'Acima de R$ 1 milhão']],
                        ['label' => 'Quando quer começar?', 'type' => 'select', 'required' => true, 'half' => true, 'options' => ['Nos próximos 3 meses', 'Em 3 a 6 meses', 'Em 6 a 12 meses', 'Ainda não sei']],
                        ['label' => 'Como nos conheceu?', 'type' => 'select', 'required' => false, 'options' => ['Instagram', 'Indicação', 'Google', 'Outro']],
                    ]],
                ],
            ],
            'renovation' => [
                'name' => 'Reforma',
                'groups' => [
                    ['title' => 'Sobre você', 'fields' => [
                        ['label' => 'Nome', 'type' => 'text', 'required' => true],
                        ['label' => 'Email', 'type' => 'email', 'required' => true, 'half' => true, 'placeholder' => 'voce@email.com'],
                        ['label' => 'Telefone ou WhatsApp', 'type' => 'tel', 'required' => true, 'half' => true, 'placeholder' => '(00) 00000-0000'],
                    ]],
                    ['title' => 'O imóvel', 'fields' => [
                        ['label' => 'Tipo de imóvel', 'type' => 'choice', 'required' => true, 'options' => ['Casa', 'Apartamento', 'Sala comercial', 'Loja']],
                        ['label' => 'Cidade', 'type' => 'text', 'required' => true, 'half' => true, 'placeholder' => 'Onde fica o imóvel'],
                        ['label' => 'Área aproximada', 'type' => 'text', 'required' => false, 'half' => true, 'placeholder' => 'Ex.: 90 m²'],
                        ['label' => 'O imóvel vai estar ocupado durante a obra?', 'type' => 'choice', 'required' => true, 'options' => ['Sim', 'Não, vai estar vazio', 'Ainda não sei']],
                    ]],
                    ['title' => 'A reforma', 'fields' => [
                        ['label' => 'Tamanho da reforma', 'type' => 'choice', 'required' => true, 'options' => ['Um ambiente', 'Alguns ambientes', 'O imóvel inteiro']],
                        ['label' => 'Quais ambientes?', 'type' => 'text', 'required' => false, 'half' => true, 'placeholder' => 'Ex.: cozinha e banheiro social'],
                        ['label' => 'Mexe em paredes ou instalações?', 'type' => 'select', 'required' => false, 'half' => true, 'options' => ['Sim', 'Não', 'Não sei']],
                        ['label' => 'Descreva a reforma', 'type' => 'textarea', 'required' => true, 'placeholder' => 'O que incomoda hoje, o que você quer mudar, referências…'],
                    ]],
                    ['title' => 'Planejamento', 'fields' => [
                        ['label' => 'Faixa de investimento', 'type' => 'select', 'required' => true, 'half' => true, 'options' => ['Até R$ 50 mil', 'De R$ 50 mil a R$ 150 mil', 'De R$ 150 mil a R$ 300 mil', 'Acima de R$ 300 mil']],
                        ['label' => 'Quando quer começar?', 'type' => 'select', 'required' => true, 'half' => true, 'options' => ['Nos próximos 3 meses', 'Em 3 a 6 meses', 'Em 6 a 12 meses', 'Ainda não sei']],
                        ['label' => 'Como nos conheceu?', 'type' => 'select', 'required' => false, 'options' => ['Instagram', 'Indicação', 'Google', 'Outro']],
                    ]],
                ],
            ],
            'interiors' => [
                'name' => 'Interiores',
                'groups' => [
                    ['title' => 'Sobre você', 'fields' => [
                        ['label' => 'Nome', 'type' => 'text', 'required' => true],
                        ['label' => 'Email', 'type' => 'email', 'required' => true, 'half' => true, 'placeholder' => 'voce@email.com'],
                        ['label' => 'Telefone ou WhatsApp', 'type' => 'tel', 'required' => true, 'half' => true, 'placeholder' => '(00) 00000-0000'],
                    ]],
                    ['title' => 'O espaço', 'fields' => [
                        ['label' => 'Tipo de espaço', 'type' => 'choice', 'required' => true, 'options' => ['Casa', 'Apartamento', 'Escritório', 'Loja ou restaurante']],
                        ['label' => 'Cidade', 'type' => 'text', 'required' => true, 'half' => true, 'placeholder' => 'Onde fica o espaço'],
                        ['label' => 'Situação do imóvel', 'type' => 'select', 'required' => true, 'half' => true, 'options' => ['Na planta', 'Recém-entregue', 'Já mobiliado']],
                    ]],
                    ['title' => 'O projeto', 'fields' => [
                        ['label' => 'Quais ambientes?', 'type' => 'text', 'required' => true, 'placeholder' => 'Ex.: sala, cozinha e suíte'],
                        ['label' => 'Estilo de que você gosta', 'type' => 'choice', 'required' => false, 'options' => ['Contemporâneo', 'Minimalista', 'Clássico', 'Rústico', 'Ainda não sei']],
                        ['label' => 'Inclui marcenaria sob medida?', 'type' => 'choice', 'required' => true, 'options' => ['Sim', 'Não', 'Quero orientação']],
                        ['label' => 'Conte mais', 'type' => 'textarea', 'required' => false, 'placeholder' => 'Referências, móveis que vão ficar, como vocês usam o espaço…'],
                    ]],
                    ['title' => 'Planejamento', 'fields' => [
                        ['label' => 'Faixa de investimento', 'type' => 'select', 'required' => true, 'half' => true, 'options' => ['Até R$ 50 mil', 'De R$ 50 mil a R$ 100 mil', 'De R$ 100 mil a R$ 200 mil', 'Acima de R$ 200 mil']],
                        ['label' => 'Quando quer começar?', 'type' => 'select', 'required' => true, 'half' => true, 'options' => ['Nos próximos 3 meses', 'Em 3 a 6 meses', 'Em 6 a 12 meses', 'Ainda não sei']],
                        ['label' => 'Como nos conheceu?', 'type' => 'select', 'required' => false, 'options' => ['Instagram', 'Indicação', 'Google', 'Outro']],
                    ]],
                ],
            ],
        ],
        // Tipos de projeto, na ordem do site, e o formulário de cada um (chave acima).
        'categories' => [
            ['name' => 'Residencial', 'form' => 'new_build'],
            ['name' => 'Comercial', 'form' => 'new_build'],
            ['name' => 'Reforma', 'form' => 'renovation'],
            ['name' => 'Interiores', 'form' => 'interiors'],
        ],
    ],
];
