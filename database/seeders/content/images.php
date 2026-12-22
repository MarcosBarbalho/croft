<?php

/*
 * Catálogo das fotos de exemplo (database/seeders/images/{nome}.jpg).
 * kinds: tipos usados no sorteio dos espaços de foto.
 *   building     edifício ou fachada pronta
 *   construction obra em andamento
 *   drawing      desenhos, plantas, croquis e ferramentas de desenho
 *   model        maquete
 *   team         pessoas trabalhando (nunca apresentadas como o arquiteto)
 *   portrait     retrato do arquiteto responsável
 *   landscape    paisagem e entorno (cabe em galeria de projeto)
 *   nature       natureza em geral, inclusive bichos (referências do blog)
 * Fotos: Unsplash e Pixabay (licenças livres).
 */
return [
    'fachada-ripada-cobre' => ['alt' => 'Edifício de esquina com fachada curva de réguas metálicas na cor cobre', 'caption' => 'Fachada ripada que filtra o sol da tarde.', 'kinds' => ['building'], 'focus' => 'top'],
    'fachada-metalica-curva' => ['alt' => 'Fachada de painéis metálicos curvos refletindo o céu', 'caption' => 'Painéis metálicos curvos: a fachada muda com a luz do dia.', 'kinds' => ['building']],
    'maos-desenhando-planta' => ['alt' => 'Mãos desenhando uma planta com régua sobre a prancheta', 'caption' => 'Desenho à mão ainda faz parte do processo.', 'kinds' => ['drawing', 'team']],
    'peixe-amarelo-pintas-azuis' => ['alt' => 'Peixe amarelo com pintas azuis sobre fundo escuro', 'caption' => 'Cor e padrão na natureza.', 'kinds' => ['nature']],
    'obra-armacao-laje-vista-aerea' => ['alt' => 'Vista aérea de operários montando armaduras sobre uma laje', 'caption' => 'Armação da laje, vista do alto.', 'kinds' => ['construction']],
    'casa-branca-volumes-cubicos' => ['alt' => 'Casa branca formada por volumes cúbicos encaixados, contra o céu azul', 'caption' => 'Volumes encaixados criam sombra e varandas.', 'kinds' => ['building']],
    'equipe-montando-maquete' => ['alt' => 'Integrante da equipe trabalhando em uma maquete de madeira no estúdio', 'caption' => 'Maquetes ajudam a testar ideias antes da obra.', 'kinds' => ['team'], 'focus' => 'top'],
    'maquete-branca-e-plantas' => ['alt' => 'Maquete branca e plantas impressas sobre a mesa do escritório', 'caption' => 'Maquete e plantas na reunião de aprovação.', 'kinds' => ['model', 'drawing']],
    'obra-estrutura-de-madeira' => ['alt' => 'Carpinteiro montando a estrutura de madeira de uma parede', 'caption' => 'Montagem da estrutura em madeira.', 'kinds' => ['construction']],
    'obra-armacao-de-pilares' => ['alt' => 'Operários de capacete sobre as armaduras de aço dos pilares', 'caption' => 'Armação dos pilares.', 'kinds' => ['construction']],
    'plantas-desenhadas-a-mao' => ['alt' => 'Folhas de plantas baixas desenhadas à mão sobre uma mesa de madeira', 'caption' => 'Primeiros estudos, ainda à mão.', 'kinds' => ['drawing']],
    'pagode-e-cachoeira-japao' => ['alt' => 'Pagode vermelho de vários andares na mata, com uma cachoeira ao fundo', 'caption' => 'Templo de madeira e cachoeira no Japão.', 'kinds' => ['nature']],
    'torres-vistas-de-baixo-pb' => ['alt' => 'Edifícios altos vistos de baixo, em preto e branco', 'caption' => 'Torres vistas da calçada.', 'kinds' => ['building']],
    'catedral-gotica-pb' => ['alt' => 'Torres pontiagudas de uma catedral gótica, em preto e branco', 'caption' => 'A verticalidade gótica.', 'kinds' => ['building']],
    'planta-tecnica-e-canetas' => ['alt' => 'Planta técnica sobre a mesa com canetas, régua e fita adesiva', 'caption' => 'Planta técnica em revisão.', 'kinds' => ['drawing']],
    'pilha-de-plantas' => ['alt' => 'Pilha de folhas com plantas e cortes de arquitetura', 'caption' => 'Plantas e cortes do projeto executivo.', 'kinds' => ['drawing']],
    'visita-tecnica-na-obra' => ['alt' => 'Dois profissionais de capacete conversando em uma obra com andaimes', 'caption' => 'Visita técnica durante a obra.', 'kinds' => ['construction', 'team']],
    'cobertura-trelica-de-madeira' => ['alt' => 'Cobertura ondulada em treliça de madeira vista de baixo, contra o céu', 'caption' => 'Treliça de madeira que sombreia a praça.', 'kinds' => ['building']],
    'obra-fachada-com-andaimes' => ['alt' => 'Fachada de edifício coberta por andaimes de madeira', 'caption' => 'Fachada em execução.', 'kinds' => ['construction']],
    'obra-concretagem' => ['alt' => 'Operário de capacete guiando a concretagem de uma laje', 'caption' => 'Concretagem da laje.', 'kinds' => ['construction']],
    'retrato-arquiteto' => ['alt' => 'Retrato do arquiteto, de barba e blazer escuro, no escritório', 'caption' => null, 'kinds' => ['portrait'], 'focus' => 'top'],
    'caderno-de-croquis' => ['alt' => 'Caderno com croquis de arquitetura sobre a mesa, ao lado de canetas coloridas', 'caption' => 'Cadernos de croqui: onde todo projeto começa.', 'kinds' => ['drawing']],
    'obra-malha-de-aco-vista-aerea' => ['alt' => 'Vista aérea de uma grande malha de aço com operários espalhados', 'caption' => 'Malha de aço da laje, vista de drone.', 'kinds' => ['construction']],
    'casa-sobre-pilares-entre-arvores' => ['alt' => 'Casa elevada sobre pilares de madeira, com varanda iluminada entre árvores ao entardecer', 'caption' => 'A casa pousada entre as copas.', 'kinds' => ['building']],
    'obra-equipe-sobre-a-laje' => ['alt' => 'Equipe de obra com coletes reflexivos em pé sobre uma laje', 'caption' => 'Conferência da estrutura com a equipe.', 'kinds' => ['construction', 'team']],
    'costa-com-farol' => ['alt' => 'Costa rochosa com mar agitado e um farol ao fundo, sob céu nublado', 'caption' => 'O terreno à beira-mar, em dia de vento.', 'kinds' => ['landscape', 'nature']],
    'obra-grua-ao-por-do-sol' => ['alt' => 'Silhueta de uma grua e de operários contra o céu alaranjado do fim de tarde', 'caption' => 'Fim de expediente no canteiro.', 'kinds' => ['construction'], 'focus' => 'top'],
    'pavao-cauda-aberta' => ['alt' => 'Pavão azul com a cauda aberta em leque', 'caption' => 'Repetição com variação, à moda da natureza.', 'kinds' => ['nature']],
    'lapis-sobre-desenho-tecnico' => ['alt' => 'Lápis apoiado sobre um desenho técnico com cotas', 'caption' => 'Detalhamento do projeto executivo.', 'kinds' => ['drawing']],
    'torre-blocos-empilhados' => ['alt' => 'Torre residencial de blocos de vidro empilhados e deslocados contra o céu azul', 'caption' => 'Blocos empilhados criam terraços.', 'kinds' => ['building']],
    'obra-estrutura-de-concreto' => ['alt' => 'Estrutura de concreto de um edifício de vários andares em construção', 'caption' => 'Estrutura de concreto concluída.', 'kinds' => ['construction']],
    'fachada-de-vidro-limpeza' => ['alt' => 'Fachada de vidro azulada com dois profissionais de limpeza suspensos por cordas', 'caption' => 'Manutenção da fachada de vidro.', 'kinds' => ['building']],
    'torre-torcida-de-vidro' => ['alt' => 'Torre de vidro com forma torcida, vista de baixo contra o céu', 'caption' => 'Uma torre que gira sobre si mesma.', 'kinds' => ['building']],
    'torre-de-vidro-blocos-deslocados' => ['alt' => 'Torre envidraçada escura formada por blocos deslocados contra o céu azul', 'caption' => 'Blocos deslocados liberam terraços.', 'kinds' => ['building']],
    'predio-tijolo-modulos-escuros' => ['alt' => 'Edifício de tijolo aparente com volumes metálicos escuros que se projetam da fachada', 'caption' => 'Tijolo aparente e volumes metálicos.', 'kinds' => ['building']],
    'trena-e-reguas' => ['alt' => 'Trena amarela e réguas metálicas sobre fundo branco', 'caption' => 'Medir duas vezes, construir uma.', 'kinds' => ['drawing']],
    'lago-com-arvores-no-outono' => ['alt' => 'Lago cercado por árvores de folhas amarelas no outono, com uma casa ao fundo', 'caption' => 'O entorno no outono.', 'kinds' => ['landscape', 'nature']],
    'capim-ornamental' => ['alt' => 'Capim ornamental de plumas douradas balançando ao vento', 'caption' => 'Gramíneas que pedem pouca água.', 'kinds' => ['landscape', 'nature']],
    'maquete-de-madeira' => ['alt' => 'Maquete em madeira clara de um edifício de vários pavimentos com varandas', 'caption' => 'Maquete de estudo em madeira.', 'kinds' => ['model']],
];
