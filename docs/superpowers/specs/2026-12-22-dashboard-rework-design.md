# Dashboard refeito e personalizável — desenho

Aprovado em 22/12/2026. Prévia no canvas "Prévia das direções visuais do site": telas `AdminDashV2` (visão geral) e `AdminDashV2Edit` (personalizar, clicável).

## Para quê
O dashboard deixa faixas vazias em telas largas e mostra pouco do que o sistema já sabe. O cliente precisa ver o que pede ação, entender de onde vêm os bons pedidos e montar as próprias consultas sem depender do suporte.

## Metas
1. A página usa a largura toda e não deixa vazios nos cartões.
2. O que pede ação vem primeiro.
3. Cada usuário filtra a tela, salva buscas, organiza os quadros e cria os seus.

## Fora do escopo
- Exportações em CSV/Excel (próxima entrega).
- Personalizar as abas "Origem e uso do site" e "Pedidos e atendimento".
- Compartilhar quadros entre usuários; período próprio por quadro; consultas livres.

## Abordagens
- **Escolhida: quadros sobre o motor `Reports`, guardados por usuário em JSON.** Quadros prontos e próprios vivem na mesma lista. Uma leitura por página; a validação fica em uma classe.
- Uma tabela com uma linha por quadro: só compensaria com quadros compartilhados.
- Widgets do Filament: trariam ordenação e filtros próprios, mas o painel já tem gráficos SVG e CSS seus, e os widgets não oferecem montagem pelo usuário.

## Visão geral
Largura total só nesta página. Ordem: período e "Personalizar"; abas; filtros; faixa de atenção; 6 indicadores; quadros em uma grade de 12 colunas.

**Faixa de atenção** (fixa, não segue os filtros):
| Item | Regra | Leva a |
|---|---|---|
| Pedidos sem resposta | status Novo, em qualquer data; mostra o mais antigo | Respostas, status Novo |
| Em contato, parados | status Em contato, sem mudança há mais de 30 dias | Respostas filtradas |
| Qualificados, parados | status Qualificado, sem mudança há mais de 30 dias | Respostas filtradas |
| Abrem o Contato e não enviam | visitantes do Contato menos pedidos, no período | Formulários |

Item zerado não aparece; sem nenhum, a faixa some.

**Indicadores:** visitantes, pedidos, conversão, qualificados, fechados (com minigráfico) e primeira resposta (sem). "Valor fechado" sai do topo e pode ser montado como quadro.

**Quadros padrão** (cada linha soma 12 colunas):
1. Visitantes e pedidos (6), Do clique ao contrato (3), O que pedem e o que fecha (3)
2. De onde vêm os pedidos (6), Faixa de investimento (3), Como nos conheceram (3)
3. Celular ou computador (4), Em que dia pedem (4), Em que pé estão (4)
4. Projetos mais vistos (4), Posts mais lidos (4), Cidade do projeto (4)
5. Pedidos em aberto mais recentes (12)

A prévia empilha dois quadros em algumas colunas. Numa grade que o usuário reordena isso não se sustenta, por isso as linhas acima.

## Filtros e buscas salvas
- Tipo, Origem, Cidade da visita e Aparelho, com várias escolhas em cada. Ficam na URL.
- "Cidade da visita" é aproximada. A cidade do projeto é uma resposta do formulário.
- Filtro por resposta: uma pergunta de escolha e um ou mais valores (ex.: investimento acima de R$ 1 milhão).
- Visitas não têm tipo nem respostas. Quadros de visitas ignoram esses filtros e dizem isso no próprio quadro.
- Busca salva = nome + filtros, sem o período. Até 10 por usuário.

## Personalizar
- Vale só para o usuário logado. "Restaurar padrão" pede confirmação, pois apaga os quadros próprios; as buscas salvas ficam.
- Mover arrastando ou por botões (teclado e celular), mudar a largura (1/4, 1/3, 1/2, 2/3, inteira), esconder e mostrar.
- Cada mudança é salva na hora; "Concluir" só sai do modo de edição.
- Quadro próprio: medida, divisão, filtros, formato (barras, colunas, tabela, número) e nome opcional, com prévia. Até 20 por usuário.
- Só aparecem combinações que o motor aceita. Perguntas oferecidas: as de escolha e a de cidade. Nome, email, telefone e textos longos nunca.
- Filtro do quadro vence o da tela na mesma chave; os demais se somam. A descrição do quadro mostra os filtros dele.
- "Faixa de investimento", "Como nos conheceram" e "Cidade do projeto" são quadros comuns já montados, portanto editáveis: se o cliente renomear a pergunta, ele aponta o quadro para a nova.
- "Faixa de investimento" mostra um tipo por vez, porque cada tipo tem faixas próprias. Sem escolha, vale o tipo com mais respostas no período.
- Um quadro pronto criado no futuro aparece no fim da tela de quem já personalizou.

## Restrições
Sem dependência nova; sem JS novo além do que o Filament já carrega; tema claro e escuro; celular em uma coluna; Dono e Suporte veem e personalizam; preferências pessoais não entram na auditoria.
