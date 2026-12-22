<?php

/*
 * Posts de exemplo do blog (textos escritos para o contexto do escritório).
 * cover: nome de uma foto (capa que o texto descreve) ou lista de tipos do catálogo
 * (database/seeders/content/images.php) para sortear.
 * Em "content":
 *   [[imagem:arquivo|texto alternativo|legenda|posição]] bloco com aquela foto;
 *   [[foto:tipo,tipo|posição]] bloco com uma foto sorteada (alt e legenda do catálogo);
 *   [[citacao:texto|autor]] citação em destaque.
 *   [[galeria:tipo,tipo|quantidade]] galeria com fotos sorteadas;
 *   [[antes-depois:arquivo|arquivo|legenda]] antes e depois;
 *   [[projeto:Título do projeto]] card do projeto no meio do texto.
 * posição (opcional): wide (padrão), column, left ou right. <mark> é o realce.
 * project (opcional): título do projeto relacionado (chamada no fim do post).
 * "days_ago" negativo = agendado para o futuro; null = rascunho.
 */
return [
    [
        'title' => 'Como funciona um projeto de arquitetura, do primeiro encontro à obra',
        'excerpt' => 'Um passo a passo das etapas de um projeto residencial: o que acontece em cada fase, quanto tempo leva e o que você precisa decidir.',
        'meta_description' => 'Entenda as etapas de um projeto de arquitetura: briefing, estudo preliminar, anteprojeto, projeto executivo e acompanhamento de obra.',
        'cover' => ['drawing'],
        'tags' => ['Processo de projeto', 'Planejamento'],
        'project' => 'Casa Mirante',
        'days_ago' => 3,
        'content' => <<<'HTML'
<p>Muita gente chega à primeira reunião sem saber o que esperar de um projeto de arquitetura. É natural: ninguém constrói uma casa todo ano. Por isso, organizamos aqui as etapas do jeito que trabalhamos, com o que acontece em cada uma e o que você precisa decidir.</p>
<h2>1. Conversa inicial e briefing</h2>
<p>Começamos ouvindo. Quem vai morar na casa? Como é a rotina da família? O que funciona e o que incomoda no lugar onde vocês vivem hoje? Visitamos o terreno ou o imóvel e reunimos documentos como matrícula, levantamento topográfico e as regras da prefeitura.</p>
<h2>2. Estudo preliminar</h2>
[[foto:drawing|right]]
<p>É a fase das ideias. Apresentamos duas ou três maneiras de ocupar o terreno, com croquis, plantas simples e maquetes de estudo. O objetivo não é decidir acabamentos, e sim acertar a distribuição dos ambientes, a luz e a relação com o entorno.</p>
[[galeria:model,drawing|3]]
<h2>3. Anteprojeto</h2>
<p>Com a ideia escolhida, o projeto ganha medidas, imagens em 3D e a definição dos principais materiais. Nesta etapa já é possível pedir uma <mark>estimativa de custo de obra mais confiável</mark>.</p>
<h2>4. Projeto legal e executivo</h2>
<p>O projeto legal é o conjunto de desenhos aprovado na prefeitura. O executivo é o que vai para a obra: detalhes de esquadrias, paginação de pisos, marcenaria e a compatibilização com os projetos de estrutura, elétrica e hidráulica.</p>
<ul>
<li>Estudo preliminar: 3 a 5 semanas.</li>
<li>Anteprojeto: 4 a 6 semanas.</li>
<li>Executivo e complementares: 8 a 12 semanas.</li>
</ul>
<h2>5. Acompanhamento de obra</h2>
<p>Durante a construção, visitamos a obra periodicamente para garantir que o que foi desenhado vire, de fato, a casa que vocês imaginaram. Falamos mais disso em outro texto do blog.</p>
[[citacao:Um bom projeto não é o que fica pronto mais rápido, e sim o que evita surpresas depois que a obra começa.|Rafael Moreira]]
HTML,
    ],
    [
        'title' => 'Reforma ou construção nova: como decidir',
        'excerpt' => 'Reformar costuma parecer mais barato, mas nem sempre é. Veja os critérios que usamos para ajudar clientes a escolher.',
        'meta_description' => 'Reformar ou construir do zero? Critérios práticos para comparar custo, prazo, estrutura e legislação antes de decidir.',
        'cover' => ['construction'],
        'tags' => ['Reforma', 'Obra', 'Planejamento'],
        'days_ago' => 9,
        'content' => <<<'HTML'
<p>“Vale mais a pena reformar ou demolir e construir de novo?” É uma das perguntas que mais ouvimos. A resposta depende de alguns fatores que dá para avaliar logo no começo, antes de gastar com projeto.</p>
<h2>O estado da estrutura</h2>
<p>Se a estrutura está saudável, reformar costuma compensar. Trincas inclinadas, ferragens expostas ou umidade persistente indicam que será preciso reforço, e isso encarece muito a obra. Um laudo de um engenheiro estrutural é o primeiro passo.</p>
<h2>O quanto você quer mudar</h2>
<p>Trocar acabamentos e redistribuir alguns ambientes é uma reforma. Mudar todas as paredes, refazer instalações e ampliar a área construída já se aproxima do custo de uma construção nova, com a desvantagem de trabalhar dentro das limitações do imóvel existente.</p>
[[foto:construction]]
<h2>Legislação</h2>
<p>Imóveis antigos às vezes ocupam mais do terreno do que a lei permite hoje. Numa reforma, isso pode ser mantido; numa demolição, a casa nova terá de seguir as regras atuais e pode acabar menor.</p>
<ul>
<li>Reforma: geralmente mais rápida e com menos burocracia.</li>
<li>Construção nova: mais liberdade e desempenho melhor, com prazo maior.</li>
<li>Nos dois casos: o orçamento deve prever de 10% a 15% para imprevistos.</li>
</ul>
<p>Na dúvida, um estudo de viabilidade de poucas semanas compara os dois cenários com números, e evita decidir no escuro.</p>
[[projeto:Casa Cubo]]
HTML,
    ],
    [
        'title' => 'Fachadas ventiladas e ripados: beleza que também protege',
        'excerpt' => 'Réguas metálicas, painéis e ripados não são só estética: bem projetados, reduzem o calor e o consumo de energia.',
        'meta_description' => 'Como fachadas ventiladas e ripados reduzem o calor, protegem o edifício e diminuem o consumo de energia.',
        'cover' => 'fachada-metalica-curva',
        'tags' => ['Materiais', 'Sustentabilidade'],
        'project' => 'Edifício Ripado',
        'days_ago' => 16,
        'content' => <<<'HTML'
<p>Quando se fala em fachada, a primeira coisa que vem à cabeça é a aparência. Mas a pele de um edifício é também a sua principal defesa contra o sol, a chuva e o ruído.</p>
<h2>O que é uma fachada ventilada</h2>
<p>É uma segunda camada, de metal, cerâmica ou madeira, instalada a alguns centímetros da parede. O ar circula nesse espaço e leva embora boa parte do calor antes que ele chegue ao interior.</p>
[[imagem:fachada-ripada-cobre|Edifício com fachada curva de réguas metálicas na cor cobre|No Edifício Ripado, as réguas ficam a 60 cm do vidro.|left]]
<h2>Ripados: quando usar</h2>
<p>Ripados funcionam melhor nas fachadas que recebem sol da tarde, a oeste e a noroeste aqui no hemisfério sul. O espaçamento entre as réguas define quanto de luz e de vista passa: mais fechado onde o sol é mais forte, mais aberto onde ele é mais suave.</p>
<h2>Cuidados</h2>
<ul>
<li>Madeira exige manutenção periódica; o alumínio com pintura eletrostática dispensa quase toda.</li>
<li>A fixação precisa ser detalhada no projeto executivo, nunca resolvida na obra.</li>
<li>Pense na limpeza: como as réguas serão alcançadas daqui a cinco anos?</li>
</ul>
HTML,
    ],
    [
        'title' => 'O que aprendemos com a luz nas igrejas góticas',
        'excerpt' => 'Séculos antes da engenharia moderna, os construtores góticos já usavam a estrutura para desenhar com a luz.',
        'meta_description' => 'O que a arquitetura gótica ensina sobre luz natural, estrutura e verticalidade para projetos contemporâneos.',
        'cover' => 'catedral-gotica-pb',
        'tags' => ['Referências'],
        'days_ago' => 24,
        'content' => <<<'HTML'
<p>Entrar em uma catedral gótica é uma aula de arquitetura que nenhum livro substitui. Tudo ali parece querer subir: pilares finos, arcos apontados, torres que se afinam até virar agulha.</p>
<h2>A estrutura a serviço da luz</h2>
<p>O grande salto dos construtores góticos foi tirar das paredes a função de sustentar o teto. Arcobotantes do lado de fora recebem o peso das abóbadas, e as paredes podem se abrir em vitrais enormes.</p>
<blockquote><p>A pergunta continua atual: como fazer a estrutura trabalhar para que o espaço receba mais luz, e não menos?</p></blockquote>
[[foto:building]]
<h2>O que levamos para os nossos projetos</h2>
<ul>
<li>Pensar estrutura e iluminação juntas, desde o primeiro croqui.</li>
<li>Usar a altura para levar luz natural ao fundo dos ambientes.</li>
<li>Deixar que a luz mude ao longo do dia e dê ritmo ao espaço.</li>
</ul>
<p>Não precisamos de pedra nem de vitrais coloridos para isso. Uma claraboia bem posicionada ou um pé-direito duplo na direção certa já transformam uma casa.</p>
HTML,
    ],
    [
        'title' => 'Quanto custa um projeto de arquitetura? Entenda os honorários',
        'excerpt' => 'Por metro quadrado, percentual da obra ou valor fechado: como os honorários são calculados e o que está incluído.',
        'meta_description' => 'Como são calculados os honorários de arquitetura e o que um projeto completo inclui, etapa por etapa.',
        'cover' => ['drawing'],
        'tags' => ['Planejamento', 'Processo de projeto'],
        'days_ago' => 33,
        'content' => <<<'HTML'
<p>Falar de dinheiro logo na primeira conversa evita frustração dos dois lados. Os honorários variam conforme o tamanho e a complexidade do projeto, e também conforme o que está incluído.</p>
<h2>Formas de cobrança</h2>
<ul>
<li><strong>Por metro quadrado:</strong> simples de entender, comum em residências.</li>
<li><strong>Percentual do custo da obra:</strong> acompanha a complexidade, usado em projetos maiores.</li>
<li><strong>Valor fechado por etapa:</strong> o que preferimos, porque deixa claro o que é entregue em cada fase.</li>
</ul>
<h2>O que normalmente está incluído</h2>
<p>Estudo preliminar, anteprojeto, projeto legal para a prefeitura e projeto executivo. Projetos complementares, como estrutura e instalações, são feitos por engenheiros parceiros e orçados à parte, mas coordenados por nós.</p>
[[foto:drawing]]
<h2>E o acompanhamento de obra?</h2>
<p>É contratado separadamente, por visita ou por mês. É o serviço que mais protege o investimento: um detalhe executado errado custa muito mais do que as visitas.</p>
<p>Para ter uma estimativa do seu caso, responda o formulário da página de contato. Com essas informações já conseguimos indicar uma faixa de valores na primeira conversa.</p>
HTML,
    ],
    [
        'title' => 'Cinco perguntas para fazer antes de comprar um terreno',
        'excerpt' => 'Orientação solar, topografia, legislação e entorno: o que verificar antes de assinar a compra.',
        'meta_description' => 'Cinco perguntas essenciais para avaliar um terreno antes da compra: sol, topografia, legislação, solo e entorno.',
        'cover' => ['landscape'],
        'tags' => ['Planejamento'],
        'days_ago' => 45,
        'content' => <<<'HTML'
<p>O terreno define boa parte da casa que você vai ter. Uma visita com o arquiteto antes da compra custa pouco e pode evitar um projeto caro e cheio de concessões.</p>
<h2>1. Para onde bate o sol?</h2>
<p>Terrenos com a frente voltada para o norte facilitam salas e quartos ensolarados no inverno. Não é eliminatório, mas muda a implantação.</p>
<h2>2. Qual é a inclinação?</h2>
<p>Declives podem render casas lindas, mas exigem contenções e fundações mais caras. Peça um levantamento topográfico.</p>
<h2>3. O que a prefeitura permite construir?</h2>
<p>Taxa de ocupação, recuos, altura máxima e coeficiente de aproveitamento definem o tamanho possível da casa. Consulte a lei de zoneamento ou peça uma consulta prévia.</p>
[[foto:landscape]]
<h2>4. Como é o solo?</h2>
<p>Uma sondagem simples indica se haverá necessidade de fundações profundas. Terrenos aterrados ou próximos de córregos merecem atenção.</p>
<h2>5. O que existe ao redor?</h2>
<p>Visite em horários diferentes. Ruído, vizinhos altos que podem roubar o sol e a vista e o acesso a serviços contam tanto quanto o lote em si.</p>
HTML,
    ],
    [
        'title' => 'A natureza como projetista: padrões que inspiram a arquitetura',
        'excerpt' => 'Das penas do pavão às escamas de um peixe, a natureza resolve problemas de estrutura, cor e ventilação há milhões de anos.',
        'meta_description' => 'Como padrões da natureza inspiram estruturas, fachadas e paisagismo na arquitetura contemporânea.',
        'cover' => 'pavao-cauda-aberta',
        'tags' => ['Referências', 'Sustentabilidade'],
        'days_ago' => 58,
        'content' => <<<'HTML'
<p>Repetição, ritmo, variação: os padrões que encontramos na natureza raramente são só decorativos. Quase sempre resolvem um problema, seja proteger, atrair, resfriar ou sustentar.</p>
<h2>Repetição com variação</h2>
<p>A cauda do pavão repete o mesmo desenho dezenas de vezes, mas nenhum “olho” é idêntico ao outro. É exatamente o que buscamos numa fachada de módulos: <mark>um sistema simples de produzir, que não pareça monótono</mark>.</p>
<h2>Cor como informação</h2>
[[imagem:peixe-amarelo-pintas-azuis|Peixe amarelo com pintas azuis sobre fundo escuro|A pele de muitos peixes combina proteção e cor em uma única camada.|left]]
<p>Na natureza, a cor comunica: avisa, camufla, atrai. Na arquitetura, ela pode orientar, destacar a entrada de um edifício ou indicar a passagem de uma área pública para uma privada.</p>
<h2>Paisagismo que se mantém sozinho</h2>
<p>Gramíneas nativas, como o capim de plumas da foto abaixo, pedem pouca água, resistem ao sol forte e mudam de cor ao longo do ano. Um jardim vivo, que não depende de irrigação constante.</p>
[[imagem:capim-ornamental|Capim ornamental de plumas douradas balançando ao vento|Gramíneas no paisagismo da Casa Mirante.|column]]
HTML,
    ],
    [
        'title' => 'Diário de viagem: templos de madeira no Japão',
        'excerpt' => 'Notas de uma viagem de estudo: pagodes de madeira que resistem a terremotos há séculos e a relação delicada com a paisagem.',
        'meta_description' => 'Notas de viagem sobre os templos de madeira japoneses: estrutura flexível, encaixes e relação com a paisagem.',
        'cover' => 'pagode-e-cachoeira-japao',
        'tags' => ['Referências', 'Viagens'],
        'days_ago' => 80,
        'content' => <<<'HTML'
<p>Em outubro passamos duas semanas visitando templos e santuários no Japão. Voltamos com cadernos cheios e algumas ideias que já estão aparecendo nos nossos projetos.</p>
<h2>Estruturas que balançam</h2>
[[foto:landscape|right]]
<p>Os pagodes de cinco andares sobrevivem a terremotos há séculos. O segredo é um pilar central que não sustenta os pavimentos, mas funciona como um pêndulo, e encaixes de madeira que permitem pequenos movimentos sem quebrar.</p>
<h2>A paisagem como parte do edifício</h2>
<p>Nenhum templo é pensado sozinho. O caminho até ele, a mata, a cachoeira ao fundo: tudo faz parte da experiência. A arquitetura é só uma pausa no percurso.</p>
<blockquote><p>Lá, construir bem significa também saber onde não construir.</p></blockquote>
[[foto:model]]
<h2>O que trouxemos na bagagem</h2>
<ul>
<li>Encaixes aparentes, que mostram como a estrutura funciona.</li>
<li>Beirais generosos, que protegem a madeira e criam sombra.</li>
<li>Percursos de chegada pensados com o mesmo cuidado da casa.</li>
</ul>
HTML,
    ],
    [
        'title' => 'Acompanhamento de obra: por que o arquiteto precisa estar lá',
        'excerpt' => 'Um projeto bem desenhado ainda pode dar errado na execução. Veja o que fazemos nas visitas e por que elas valem o investimento.',
        'meta_description' => 'O que o arquiteto faz no acompanhamento de obra e por que isso protege o orçamento e a qualidade da construção.',
        'cover' => ['construction'],
        'tags' => ['Obra', 'Processo de projeto'],
        'project' => 'Residencial Vila Tijolo',
        'days_ago' => 95,
        'content' => <<<'HTML'
<p>Entre o desenho e a casa pronta existem centenas de decisões tomadas no canteiro, muitas delas sob pressão de prazo. É aí que o acompanhamento do arquiteto faz diferença.</p>
<h2>O que fazemos nas visitas</h2>
<ul>
<li>Conferimos se a execução segue o projeto: medidas, níveis, alinhamentos.</li>
<li>Respondemos dúvidas da equipe antes que virem improviso.</li>
<li>Aprovamos amostras de materiais e acabamentos.</li>
<li>Registramos tudo em um relatório com fotos para o cliente.</li>
</ul>
[[galeria:construction|4]]
<h2>Momentos críticos</h2>
<p>Algumas etapas não admitem erro porque ficam escondidas depois: <mark>armaduras antes da concretagem, impermeabilizações, tubulações embutidas</mark>. Programamos as visitas para coincidir com elas.</p>
[[citacao:O desenho termina no papel. A arquitetura termina no canteiro.|Rafael Moreira]]
[[antes-depois:obra-estrutura-de-concreto|predio-tijolo-modulos-escuros|Da estrutura ao edifício pronto: o acompanhamento garante que o desenho vire obra.]]
<p>O custo das visitas costuma representar uma fração pequena do valor da obra. Um único erro de nível no piso ou uma esquadria fora de medida já pagam o serviço.</p>
HTML,
    ],
    [
        'title' => 'Vidro na fachada: conforto térmico e manutenção',
        'excerpt' => 'Grandes panos de vidro trazem luz e vista, mas também calor. Como escolher o vidro certo e pensar na limpeza desde o projeto.',
        'meta_description' => 'Como escolher vidros para fachadas: controle solar, conforto térmico e planejamento da manutenção.',
        'cover' => 'fachada-de-vidro-limpeza',
        'tags' => ['Materiais', 'Sustentabilidade'],
        'days_ago' => 120,
        'content' => <<<'HTML'
<p>Janelas grandes estão entre os pedidos mais comuns dos nossos clientes. Com razão: luz natural e vista melhoram qualquer ambiente. Mas o vidro errado transforma a sala em estufa.</p>
<h2>Nem todo vidro é igual</h2>
<p>Vidros de controle solar e de baixa emissividade deixam passar a luz e barram boa parte do calor. Vidros duplos, com uma câmara de ar, ainda melhoram o isolamento acústico.</p>
[[foto:building]]
<h2>Sombra vem antes do vidro</h2>
<p>A forma mais eficiente de evitar o calor é impedir que o sol chegue ao vidro: beirais, brises, varandas e árvores. O vidro especial complementa, não substitui.</p>
<h2>Quem vai limpar?</h2>
<p>Parece detalhe, mas não é. Em casas, prever acesso seguro pelo lado de fora; em edifícios, pontos de ancoragem para equipes de alpinismo industrial, como na foto de capa.</p>
HTML,
    ],
    [
        'title' => 'Torres que desafiam a gravidade',
        'excerpt' => 'Rascunho: notas sobre edifícios torcidos e em balanço e o que eles exigem da estrutura.',
        'meta_description' => 'Notas sobre torres torcidas e em balanço e os desafios estruturais desses edifícios.',
        'cover' => 'torre-torcida-de-vidro',
        'tags' => ['Referências'],
        'days_ago' => null,
        'content' => <<<'HTML'
<p>Rascunho. Ideias para o texto: torres torcidas, balanços e a conversa entre arquiteto e engenheiro estrutural. Incluir exemplos e explicar por que a forma mais ousada nem sempre é a mais cara.</p>
HTML,
    ],
    [
        'title' => 'Verticalizar com gentileza: edifícios que conversam com a rua',
        'excerpt' => 'Prédios altos não precisam virar as costas para a cidade. Térreos abertos, fachadas ativas e transições mais suaves.',
        'meta_description' => 'Como edifícios altos podem melhorar a rua: térreo aberto, fachada ativa e escala humana na base.',
        'cover' => ['building'],
        'tags' => ['Referências', 'Planejamento'],
        'days_ago' => -7,
        'content' => <<<'HTML'
<p>A cidade cresce para cima, e isso não é necessariamente ruim. O problema aparece quando o edifício alto se fecha atrás de muros e grades e a calçada vira um corredor sem vida.</p>
<h2>O térreo é da cidade</h2>
<p>Lojas, cafés, portarias recuadas com bancos e árvores: um térreo ativo traz movimento e segurança para a rua. É o trecho do prédio que mais gente usa, mesmo quem nunca vai subir.</p>
[[foto:building]]
<h2>Escala humana na base</h2>
<p>Marquises, materiais com textura e janelas na altura dos olhos fazem um edifício de vinte andares parecer acolhedor para quem passa na calçada.</p>
<ul>
<li>Fachada ativa em pelo menos metade da testada.</li>
<li>Recuo frontal tratado como praça, não como estacionamento.</li>
<li>Muros substituídos por vegetação e transparência.</li>
</ul>
HTML,
    ],
];
