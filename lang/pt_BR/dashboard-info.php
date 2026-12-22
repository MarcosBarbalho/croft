<?php

// Explicações dos cards do dashboard (ícone de informação). Ao mudar um cálculo em
// App\Support\Reports, atualize o texto daqui.
return [
    'open' => 'O que significa: :title',
    'close' => 'Fechar',
    'sections' => [
        'what' => 'O que mostra',
        'how' => 'Como é calculado',
        'split' => 'Como está separado',
        'read' => 'Como ler',
    ],
    'metrics' => [
        'visitors' => [
            'what' => 'Quantas pessoas diferentes abriram o site no período.',
            'how' => 'Cada pessoa conta uma vez por dia, mesmo que abra várias páginas. Se voltar em outro dia ou usar outro aparelho, conta de novo, porque o site não usa cookies para reconhecê-la. Robôs e quem está logado no painel ficam de fora.',
            'read' => 'Mostra o alcance do site. Se os visitantes sobem e os pedidos não, vale olhar a conversão.',
        ],
        'page_views' => [
            'what' => 'Quantas vezes as páginas do site foram abertas no período.',
            'how' => 'Cada página aberta conta uma vez, inclusive quando a mesma pessoa abre a mesma página de novo. Robôs e quem está logado no painel ficam de fora.',
            'read' => 'Costuma ser maior que o número de visitantes. Quanto maior a diferença, mais páginas cada pessoa vê.',
        ],
        'submissions' => [
            'what' => 'Quantos formulários do Contato foram enviados no período.',
            'how' => 'Conta todos os pedidos que chegaram, em qualquer status, inclusive os descartados depois. Envios barrados pela proteção contra spam não entram.',
            'read' => 'É o principal resultado do site: cada pedido é um possível cliente.',
        ],
        'conversion' => [
            'what' => 'A parte dos visitantes que enviou um pedido.',
            'how' => 'Pedidos recebidos ÷ visitantes do período. Exemplo: 5 pedidos em 200 visitantes dão 2,5%.',
            'read' => 'Mostra se o site convence quem chega. Com poucos visitantes, um único pedido já muda muito a porcentagem.',
        ],
        'qualified' => [
            'what' => 'Quantos pedidos do período têm chance real de virar projeto.',
            'how' => 'Conta os pedidos que chegaram no período e hoje estão como Qualificado ou Fechado. Quem muda o status é você, na tela de Respostas.',
            'read' => 'Mostra a qualidade dos pedidos, não só a quantidade. Pedidos recentes ainda podem ser qualificados, então o número pode crescer.',
        ],
        'closed' => [
            'what' => 'Quantos pedidos do período viraram projeto.',
            'how' => 'Conta os pedidos que chegaram no período e hoje estão como Fechado. Vale a data de chegada do pedido, não a do fechamento.',
            'read' => 'Como fechar pode levar semanas, os períodos recentes costumam mostrar menos do que vão render.',
        ],
        'closed_value' => [
            'what' => 'A soma do valor dos projetos fechados.',
            'how' => 'Soma o valor informado ao marcar cada pedido como Fechado. Vale a data de chegada do pedido. Pedidos fechados sem valor não somam nada.',
            'read' => 'Só fica completo se o valor for preenchido em todos os fechamentos.',
        ],
        'average_ticket' => [
            'what' => 'O valor médio de um projeto fechado.',
            'how' => 'Soma dos valores ÷ quantidade de pedidos fechados que têm valor informado. Os fechados sem valor ficam de fora da conta.',
            'read' => 'Com poucos projetos, um valor muito alto ou muito baixo puxa a média.',
        ],
        'close_rate' => [
            'what' => 'De cada 100 pedidos já encerrados, quantos viraram projeto.',
            'how' => 'Fechados ÷ (fechados + descartados), entre os pedidos que chegaram no período. Os que ainda estão em aberto não entram.',
            'read' => 'Mostra o quanto o atendimento converte. Para ser confiável, descarte os pedidos que não vão adiante em vez de deixá-los em aberto.',
        ],
        'first_response' => [
            'what' => 'Quanto tempo um pedido costuma esperar pela primeira resposta.',
            'how' => 'Mede da chegada do pedido até o status sair de Novo pela primeira vez, em horas corridas, com noites e fins de semana. O valor é a mediana: metade dos pedidos foi respondida em menos tempo e metade em mais. Pedidos ainda sem resposta não entram.',
            'read' => 'Quanto menor, melhor. Mude o status assim que falar com a pessoa; senão, o tempo parece maior do que foi.',
        ],
        'blocked' => [
            'what' => 'Quantos envios do formulário a proteção contra spam barrou.',
            'how' => 'Soma três proteções: o campo-isca que só robôs preenchem, o limite de envios em pouco tempo e a verificação do Turnstile.',
            'read' => 'Subir não é bom nem ruim: indica mais robôs tentando, e que foram barrados. Esses envios nunca aparecem nas Respostas.',
        ],
    ],
    'comparison' => 'A variação compara com o período anterior, com a mesma quantidade de dias.',
    'dimensions' => [
        'day' => 'Por dia.',
        'week' => 'Por semana, de segunda a domingo. A data é a da segunda-feira.',
        'month' => 'Por mês. O primeiro e o último podem estar incompletos.',
        'weekday' => 'Por dia da semana, somando todas as semanas do período.',
        'hour' => 'Por hora do dia, somando todos os dias do período.',
        'source' => 'Por origem da visita: busca, redes sociais, link de outro site, email, campanha ou acesso direto (sem origem conhecida).',
        'campaign' => 'Pela campanha indicada no link de divulgação (utm_campaign). Visitas sem campanha aparecem como "(nenhum)".',
        'page' => 'Por página do site.',
        'category' => 'Pelo tipo de projeto que a pessoa escolheu no Contato.',
        'form' => 'Pelo formulário que foi respondido.',
        'status' => 'Pelo status que cada pedido tem hoje.',
        'city' => 'Pela cidade aproximada de quem visitou, segundo a conexão. Pode ser diferente da cidade do projeto.',
        'device' => 'Por tipo de aparelho usado.',
        'reason' => 'Pela proteção que barrou o envio.',
        'answer' => 'Pela resposta à pergunta ":question". Quem marcou várias opções conta em cada uma, e quem não respondeu fica de fora. Se as opções mudam de um tipo de pedido para outro, aparece um tipo por vez, indicado no quadro.',
    ],
    'attention' => [
        'unanswered' => [
            'what' => 'Pedidos que chegaram e ainda não tiveram nenhum atendimento.',
            'how' => 'Conta todos os que estão com o status Novo, de qualquer data. O período e os filtros da tela não mudam este número.',
            'read' => 'Comece por eles. Ao mudar o status, o pedido sai daqui.',
        ],
        'stalled_contacted' => [
            'what' => 'Conversas que começaram e pararam.',
            'how' => 'Pedidos com o status Em contato sem mudança de status há mais de :days dias, de qualquer data. Anotações não contam como mudança.',
            'read' => 'Vale retomar o contato, ou marcar como Descartado se não for adiante.',
        ],
        'stalled_qualified' => [
            'what' => 'Bons pedidos que estão sem andamento.',
            'how' => 'Pedidos com o status Qualificado sem mudança de status há mais de :days dias, de qualquer data. Anotações não contam como mudança.',
            'read' => 'São os que têm mais chance de fechar. Retome a conversa, ou marque como Fechado ou Descartado.',
        ],
        'abandoned' => [
            'what' => 'A parte de quem abre a página Contato e sai sem enviar o formulário.',
            'how' => '(Visitantes do Contato − pedidos recebidos) ÷ visitantes do Contato, no período escolhido. Os filtros da tela não mudam este número.',
            'read' => 'É normal ser alto, porque muita gente só quer ver o email. Se subir de repente, confira se o formulário ficou longo ou difícil.',
        ],
    ],
    'blocks' => [
        'timeline' => [
            'what' => 'Como os visitantes e os pedidos evoluíram ao longo do período.',
            'how' => 'A linha mostra os visitantes e as barras, os pedidos recebidos. Cada ponto é um dia, uma semana ou um mês, conforme o tamanho do período. As marcas verticais são os posts publicados.',
            'read' => 'Compare os dois gráficos: um pico de visitas que não traz pedidos pode ser de um público que não procura um arquiteto.',
        ],
        'funnel' => [
            'what' => 'O caminho entre visitar o site e fechar um projeto, e quantos chegam a cada etapa.',
            'how' => 'Visitantes: abriram o site. Exploraram: viram Projetos, Blog ou Sobre. Chegaram ao Contato: abriram essa página. Enviaram: pedidos recebidos. Qualificados e Fechados: situação atual desses pedidos. A porcentagem compara com a etapa anterior.',
            'read' => 'A maior queda mostra onde melhorar primeiro. Quem vai direto ao Contato não passa por "Exploraram", então essa etapa pode ser menor que a seguinte.',
        ],
        'categories' => [
            'what' => 'Os tipos de projeto mais pedidos e quantos viraram projeto.',
            'how' => 'Pedidos: recebidos no período, por tipo. Viram projeto: os que hoje estão como Fechado, com a porcentagem sobre todos os pedidos do tipo, inclusive os em aberto. Os tipos menores são somados em "Demais".',
            'read' => 'Um tipo com poucos pedidos e muitos fechamentos pode merecer mais destaque no site.',
        ],
        'sources' => [
            'what' => 'Por onde as pessoas chegam ao site e o que cada origem rende.',
            'how' => 'A origem é a de quando a pessoa entrou no site: busca, redes sociais, link de outro site, email, campanha ou acesso direto (sem origem conhecida). Conversão: pedidos ÷ visitantes da origem. Fechados: pedidos da origem que viraram projeto.',
            'read' => 'Não olhe só o volume: uma origem com poucas visitas e boa conversão pode valer mais investimento.',
        ],
        'devices' => [
            'what' => 'Que aparelhos as pessoas usam para visitar o site e para enviar pedidos.',
            'how' => 'Visitantes e Pedidos mostram a parte de cada aparelho no total. Conversão: pedidos ÷ visitantes daquele aparelho.',
            'read' => 'Se o celular tem muitas visitas e conversão bem menor, o formulário pode estar difícil de preencher na tela pequena.',
        ],
        'statuses' => [
            'what' => 'Em que etapa do atendimento estão os pedidos do período.',
            'how' => 'Conta os pedidos que chegaram no período pelo status que têm hoje.',
            'read' => 'Muitos em Novo ou Em contato indicam atendimento acumulado.',
        ],
        'projects' => [
            'what' => 'Os projetos que mais despertam interesse.',
            'how' => 'Visitantes diferentes que abriram a página de cada projeto no período. Mostra os 5 primeiros.',
            'read' => 'Ajuda a escolher que tipo de projeto publicar e divulgar mais.',
        ],
        'posts' => [
            'what' => 'Os posts mais lidos do blog.',
            'how' => 'Visitantes diferentes que abriram cada post no período. Mostra os 5 primeiros.',
            'read' => 'Os assuntos no topo são bons candidatos para novos posts.',
        ],
        'latest' => [
            'what' => 'Os últimos pedidos que ainda precisam de atendimento.',
            'how' => 'Até 6 pedidos com status Novo ou Em contato, do mais recente para o mais antigo. O período não muda esta lista, mas os filtros da tela sim.',
            'read' => 'Clique no nome para abrir o pedido, responder e mudar o status.',
        ],
    ],
    'traffic' => [
        'heatmap' => [
            'what' => 'Em que dias da semana e horas o site recebe mais visitas ou pedidos.',
            'how' => 'Cada quadrado soma todas as semanas do período naquele dia e hora. Quanto mais forte a cor, maior o número. Use os botões para alternar entre visitas e pedidos.',
            'read' => 'Os horários mais fortes são bons para publicar e divulgar, e para estar disponível para responder.',
        ],
        'devices' => [
            'what' => 'Que aparelhos as pessoas usam para visitar o site.',
            'how' => 'Parte dos visitantes do período que usou cada tipo de aparelho.',
            'read' => 'Confira textos e fotos novos primeiro no aparelho mais usado.',
        ],
        'cities' => [
            'what' => 'De que cidades vêm os visitantes.',
            'how' => 'Visitantes por cidade aproximada, segundo a conexão. As 6 maiores aparecem e o resto é somado em "Demais". "(nenhum)" é quando a cidade não foi identificada.',
            'read' => 'É uma estimativa: no celular, a cidade pode ser a da operadora. Ela também pode ser diferente da cidade do projeto.',
        ],
        'pages' => [
            'what' => 'As páginas mais abertas e as que mais trazem pedidos.',
            'how' => 'Visitas: vezes em que a página foi aberta. Entradas: visitantes que começaram a visita por ela. Conversão: pedidos de quem entrou por ela ÷ entradas. O Contato não mostra conversão.',
            'read' => 'Uma página com muitas entradas e pouca conversão pode precisar de uma chamada mais clara para o Contato.',
        ],
        'posts' => [
            'what' => 'O que aconteceu no site depois de cada um dos últimos 5 posts.',
            'how' => 'Visitas: vezes em que o post foi aberto nos 7 dias a partir da publicação. Site: variação dos visitantes do site inteiro nesses 7 dias, em relação aos 7 anteriores; mostra "—" até a semana se completar ou quando não há com o que comparar. Pedidos: enviados desde a publicação por quem entrou pelo post.',
            'read' => 'A variação do site pode ter outras causas, como uma campanha na mesma semana. Trate como um indício.',
        ],
        'campaigns' => [
            'what' => 'O resultado dos links de divulgação que você marcou.',
            'how' => 'Agrupa as visitas pelos códigos UTM do link (utm_campaign, utm_source e utm_medium). Conversão: pedidos ÷ visitantes da campanha.',
            'read' => 'Só aparecem links criados com esses códigos. Use um nome de campanha para cada anúncio ou publicação que quiser comparar.',
        ],
    ],
    'pipeline' => [
        'open' => [
            'what' => 'Quantos pedidos ainda estão em andamento.',
            'how' => 'Conta os pedidos com status Novo, Em contato ou Qualificado, de qualquer data. O período escolhido não muda este número.',
            'read' => 'É o tamanho da sua fila de atendimento hoje.',
        ],
        'by_category' => [
            'what' => 'Como a procura por cada tipo de projeto mudou no período.',
            'how' => 'Cada barra soma os pedidos de um dia, uma semana ou um mês, conforme o período. Cada cor é um tipo. Os 5 maiores aparecem separados e o resto é somado em "Demais".',
            'read' => 'Ajuda a perceber épocas do ano em que um tipo de projeto é mais procurado.',
        ],
        'response_times' => [
            'what' => 'Como se distribui o tempo de espera pela primeira resposta.',
            'how' => 'Conta os pedidos do período por faixa de tempo, da chegada até o status sair de Novo pela primeira vez, em horas corridas. Pedidos ainda sem resposta não entram.',
            'read' => 'O ideal é a maioria nas primeiras faixas. Muitos acima de 2 dias indicam pessoas esperando demais.',
        ],
        'close_by_category' => [
            'what' => 'Que tipos de projeto você mais fecha.',
            'how' => 'Fechados ÷ (fechados + descartados) de cada tipo, entre os pedidos do período. Os que ainda estão em aberto não entram.',
            'read' => 'Com poucos pedidos encerrados, a taxa oscila muito: 1 de 1 já dá 100%.',
        ],
        'close_by_source' => [
            'what' => 'De que origens vêm os pedidos que mais fecham.',
            'how' => 'Fechados ÷ (fechados + descartados) de cada origem, entre os pedidos do período. Os que ainda estão em aberto não entram.',
            'read' => 'Ajuda a decidir onde divulgar: a origem que mais fecha pode não ser a que traz mais visitas.',
        ],
        'forms' => [
            'what' => 'Quantos pedidos vieram de cada formulário e de cada versão dele.',
            'how' => 'Conta os pedidos do período. A versão muda quando as perguntas do formulário são alteradas. O status mostra se o formulário é o padrão, está em uso em algum tipo de pedido, está fora de uso ou na lixeira.',
            'read' => 'Compare versões que ficaram no ar por tempo parecido; uma versão nova ainda teve menos tempo para receber pedidos.',
        ],
    ],
];
