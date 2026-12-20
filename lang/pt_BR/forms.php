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
        'request_type' => 'Tipo do pedido',
        'request_type_help' => 'Usada para agrupar as respostas no painel de triagem. Só uma pergunta por formulário.',
    ],
    'fields_count' => 'Perguntas',
    'submissions_count' => 'Respostas',
    'version' => 'Versão',
    'updated_at' => 'Atualizado em',
    'in_use' => 'No Contato',
    'field_types' => [
        'text' => 'Texto curto',
        'email' => 'Email',
        'tel' => 'Telefone',
        'textarea' => 'Texto longo',
        'select' => 'Lista de opções',
        'checkbox' => 'Caixa de marcar',
        'choice' => 'Escolha em botões',
    ],
    // Formulário de triagem criado na instalação (o cliente ajusta no painel).
    'default' => [
        'name' => 'Triagem de projetos',
        'groups' => [
            ['title' => 'Sobre você', 'fields' => [
                ['label' => 'Nome', 'type' => 'text', 'required' => true],
                ['label' => 'Email', 'type' => 'email', 'required' => true, 'half' => true, 'placeholder' => 'voce@email.com'],
                ['label' => 'Telefone ou WhatsApp', 'type' => 'tel', 'required' => true, 'half' => true, 'placeholder' => '(00) 00000-0000'],
            ]],
            ['title' => 'Sobre o projeto', 'fields' => [
                ['label' => 'Tipo de projeto', 'type' => 'choice', 'required' => true, 'request_type' => true, 'options' => ['Residencial', 'Comercial', 'Interiores']],
                ['label' => 'Em que etapa você está?', 'type' => 'choice', 'required' => true, 'options' => ['Tenho o terreno', 'Construção nova', 'Reforma']],
                ['label' => 'Cidade', 'type' => 'text', 'required' => true, 'half' => true, 'placeholder' => 'Onde fica o imóvel'],
                ['label' => 'Área aproximada', 'type' => 'text', 'required' => false, 'half' => true, 'placeholder' => 'Ex.: 250 m²'],
            ]],
            ['title' => 'Planejamento', 'fields' => [
                ['label' => 'Faixa de investimento', 'type' => 'select', 'required' => true, 'half' => true, 'options' => ['Até R$ 100 mil', 'De R$ 100 mil a R$ 300 mil', 'De R$ 300 mil a R$ 600 mil', 'Acima de R$ 600 mil']],
                ['label' => 'Quando quer começar?', 'type' => 'select', 'required' => true, 'half' => true, 'options' => ['Nos próximos 3 meses', 'Em 3 a 6 meses', 'Em 6 a 12 meses', 'Ainda não sei']],
            ]],
            ['title' => 'Conte mais', 'fields' => [
                ['label' => 'Descreva o projeto', 'type' => 'textarea', 'required' => true, 'placeholder' => 'O que você imagina, quem vai usar o espaço, referências…'],
                ['label' => 'Como nos conheceu?', 'type' => 'select', 'required' => false, 'options' => ['Instagram', 'Indicação', 'Google', 'Outro']],
            ]],
        ],
    ],
];
