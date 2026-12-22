# Dashboard refeito e personalizável — plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** dashboard em largura total, com mais conteúdo, filtros, buscas salvas e quadros que cada usuário organiza e cria.

**Architecture:** todo quadro da visão geral é um `Block`. Os prontos têm uma view própria; os montados usam `Reports` e uma view genérica. `DashboardPreference` guarda, por usuário, a lista de quadros e as buscas em JSON. `Block` e `ReportFilters` são a única porta de entrada desse JSON e da URL: descartam o que não é válido.

**Tech Stack:** Laravel 13, Filament 5 (Livewire, Alpine, `x-sortable`), Blade + SVG, Pest.

**Spec:** `docs/superpowers/specs/2026-12-22-dashboard-rework-design.md`

## Global Constraints
- Sem dependência nova. PHP, Composer e Artisan só no container `app`.
- Código em inglês; textos em `lang/pt_BR/reports.php` e `lang/en/reports.php`.
- Preferência do projeto: código primeiro, testes enxutos depois (sem TDD).
- Antes de cada commit: `php artisan migrate`, Pest, Pint e Larastan sem erros.
- Limites: 20 quadros próprios e 10 buscas por usuário; nomes até 60 caracteres.
- Preferências sempre de `auth()->user()`; nenhum id de usuário vem do navegador.
- Respostas de nome, email, telefone e texto longo nunca viram divisão nem filtro.

## Review Focus
1. URL ou JSON adulterado (medida inexistente, filtro como texto, largura 99): abre com o que for válido, sem erro 500. (Tarefas 2 e 3)
2. Pergunta renomeada ou formulário excluído: o quadro mostra "Nenhuma resposta a esta pergunta no período". (Tarefa 3)
3. Filtro de tipo com quadro de visitas: o número não muda e o quadro avisa. (Tarefa 2)
4. Resposta de múltipla escolha, e com aspas ou acentos: o filtro encontra. (Tarefa 2)
5. Banco vazio ou período sem dados: nenhuma divisão por zero, cartões com estado vazio. (Tarefa 1)

---

### Tarefa 1: tela nova

**Files:**
- Create: `app/Support/Reports/Attention.php`, `app/Support/Reports/Block.php`, `resources/views/filament/dashboard/blocks/{timeline,funnel,categories,sources,devices,statuses,projects,posts,latest,report}.blade.php`, `resources/views/components/dashboard/{sparkline,columns}.blade.php`
- Modify: `app/Filament/Pages/Dashboard.php`, `app/Support/Reports/{DashboardData,Reports}.php`, `resources/views/filament/dashboard/{overview,styles}.blade.php`, `resources/views/components/dashboard/kpi.blade.php`, `app/Filament/Resources/FormSubmissions/Tables/FormSubmissionsTable.php`, `lang/{pt_BR,en}/reports.php`
- Test: `tests/Feature/ReportsTest.php`, `tests/Feature/Filament/DashboardTest.php`, `tests/Feature/Filament/FormSubmissionResourceTest.php`

**Interfaces (Produces):**
- `Attention::items(Period $period): list<array{key: string, value: string, label: string, help: string, url: string}>`, só itens acima de zero. Chaves: `unanswered`, `stalled_contacted`, `stalled_qualified`, `abandoned`.
- `final readonly class Block`: `string $id`, `?string $view` (quadro pronto) ou `?ReportMetric $metric`, `?ReportDimension $dimension`, `?string $answerKey`, `array $filters`, `string $format` (`bars|columns|table|number`), `?string $title`, `int $size` (3, 4, 6, 8, 12), `bool $hidden`.
- `Block::defaults(): list<Block>`, na ordem e nas larguras do spec.
- `DashboardData::block(Block $block): array<string, mixed>`, com os dados que a view do quadro usa.

- [ ] **1. Largura.** `Dashboard::getMaxContentWidth()` devolve `Width::Full`; as outras páginas ficam como estão.
- [ ] **2. Faixa de atenção.** Parado = `COALESCE(status_changed_at, created_at)` anterior a `now()->subDays(30)`. Em `FormSubmissionsTable`, novo filtro `stalled` com a mesma regra; os links abrem a lista já com status e `stalled`.
- [ ] **3. Indicadores.** Os seis do spec; `x-dashboard.sparkline` recebe `Reports::breakdown` na granularidade do período.
- [ ] **4. Respostas no motor.** `Reports::breakdown` por `Answer`: agrupa sem diferenciar maiúsculas nem espaços nas pontas (rótulo = grafia mais comum) e ordena as perguntas de escolha pela ordem das opções no formulário; as demais, por valor.
- [ ] **5. Quadros.** Extrair os da visão geral atual para `blocks/`, criar os novos e desenhar a grade a partir de `Block::defaults()`. "Faixa de investimento", "Como nos conheceram", "Cidade do projeto" e "Em que dia pedem" usam `report` com as chaves `faixa_de_investimento`, `como_nos_conheceu`, `cidade` e a divisão `Weekday`. Projetos e posts mostram o título, não o endereço.
- [ ] **6. Estilos.** Grade de 12 colunas; abaixo de 1100 px, largura 3 e 4 viram metade; abaixo de 700 px, uma coluna. Conferir tema claro.
- [ ] **7. Testes.**
  - `it('lists what needs attention and hides what is at zero')`: um Novo antigo, um Em contato parado há 31 dias e outro há 29 → `unanswered` = 1, `stalled_contacted` = 1, sem `stalled_qualified`.
  - `it('merges answers that differ only in case or spaces')`: "Campinas", "campinas " → uma linha com 2.
  - `it('keeps the order of the options of a choice question')`.
  - `it('renders the overview with an empty database')`.
  - `it('filters the stalled submissions')` em `FormSubmissionResourceTest`.
- [ ] **8.** Checagens, conferência no navegador (1920 px, 1366 px e celular; claro e escuro) e commit: `feat(dashboard): fill the overview with what needs attention and more blocks`.

### Tarefa 2: filtros e buscas salvas

**Files:**
- Create: `app/Support/Reports/ReportFilters.php`, `app/Models/DashboardPreference.php` + factory, migration `create_dashboard_preferences_table`, `resources/views/filament/dashboard/filters.blade.php`
- Modify: `app/Support/Reports/{Reports,DashboardData}.php`, `app/Filament/Pages/Dashboard.php`, `app/Models/User.php`, `lang/{pt_BR,en}/reports.php`
- Test: `tests/Feature/ReportsTest.php`, `tests/Feature/Filament/DashboardTest.php`

**Interfaces (Produces):**
- Tabela: `user_id` (único, cascade), `blocks` JSON nulo (nulo = padrão), `searches` JSON nulo, timestamps.
- `User::dashboardPreference(): HasOne`; `DashboardPreference::for(User $user): self` (sem gravar se não existir).
- `ReportFilters::sanitize(mixed $input): array` → `array{source?, category?, city?, device?, answer?: array{key: string, values: list<string>}}`.
- `ReportFilters::options(): array` com as opções de cada filtro; `ReportFilters::questions(): array<string, string>` (chave → rótulo) com perguntas de escolha de todos os formulários e a de cidade.
- `ReportFilters::ignoredBy(ReportMetric $metric, array $filters): list<string>`, rótulos dos filtros que a medida não usa.

- [ ] **1. Filtro por resposta.** Em `Reports::base`, só para `form_submissions`: `JSON_CONTAINS(data, ?)` com `json_encode(['key' => $key, 'value' => $value], JSON_UNESCAPED_UNICODE)`, um `orWhere` por valor, sempre com parâmetros. O filtro entra na chave de cache.
- [ ] **2. Filtros na tela.** `#[Url] array $filters`, passado por `sanitize` antes de qualquer uso; `DashboardData` recebe os filtros e os aplica a indicadores e quadros. A faixa de atenção não os usa. As cores por tipo não mudam com o filtro.
- [ ] **3. Aviso.** Quadro com filtro ignorado mostra "Não usa o filtro: Tipo".
- [ ] **4. Buscas.** `saveSearch(string $name)`, `applySearch(int $index)`, `deleteSearch(int $index)`; nome obrigatório, repetido substitui; no limite, mensagem "Você já tem 10 buscas salvas. Apague uma para salvar outra."
- [ ] **5. Testes.**
  - `it('filters by an answer, including multiple choice and quotes')`.
  - `it('filters submissions by category without changing the visitors')`: visitantes iguais e aviso na tela.
  - `it('ignores invalid filters in the URL')`: dataset com texto, chave desconhecida e lista aninhada → `assertOk`.
  - `it('saves, applies and deletes a search only for the current user')`.
- [ ] **6.** Checagens, navegador e commit: `feat(dashboard): filter the overview and save searches`.

### Tarefa 3: personalizar e criar quadros

**Files:**
- Create: `resources/views/filament/dashboard/{customize,builder}.blade.php`
- Modify: `app/Support/Reports/Block.php`, `app/Models/DashboardPreference.php`, `app/Filament/Pages/Dashboard.php`, `resources/views/filament/dashboard/{overview,styles}.blade.php`, `lang/{pt_BR,en}/reports.php`, `CLAUDE.md`
- Test: `tests/Feature/Filament/DashboardTest.php`, `tests/Unit/BlockTest.php`, `tests/Browser/SmokeTest.php`

**Interfaces:**
- Consumes: `Block`, `ReportFilters::sanitize`, `ReportFilters::questions`, `DashboardPreference::for`.
- Produces: `Block::fromArray(mixed $data): ?Block` (null se inválido), `Block::toArray(): array`, `DashboardPreference::blocks(): list<Block>`, `DashboardPreference::saveBlocks(list<Block> $blocks): void`.

- [ ] **1. Leitura segura.** `fromArray` usa `tryFrom`, `ReportDimension::supports`, largura permitida e título até 60. `blocks()` descarta inválidos e repetidos e acrescenta no fim os prontos que faltam. Prontos só podem ser movidos, redimensionados e escondidos.
- [ ] **2. Organizar.** Ações `reorder(array $ids)`, `moveBlock(string $id, int $step)`, `resizeBlock(string $id, int $size)`, `toggleBlock(string $id)`, `resetBlocks()` (com confirmação). `reorder` ignora ids desconhecidos e mantém os que faltarem. Arrastar com `x-sortable`; botões com `aria-label`.
- [ ] **3. Montar.** Painel lateral com medida, divisão (só as aceitas), filtros, formato e nome; prévia pela mesma view `report`. Formato Número dispensa a divisão. `saveBlock()` cria no começo, com largura 6, ou atualiza; `deleteBlock(string $id)` só para quadros próprios. Nome vazio vira automático: "Pedidos por origem (Reforma)".
- [ ] **4. Filtros somados.** Filtros da tela mais os do quadro; na mesma chave vale o do quadro, que aparece na descrição.
- [ ] **5. Faixa de investimento.** Sem tipo no quadro nem na tela, usa o tipo com mais respostas no período e mostra qual é.
- [ ] **6. Documentar.** Em `CLAUDE.md`: a personalização da visão geral substitui a aba "Meus relatórios"; quadros e buscas são por usuário (`DashboardPreference`); exportações seguem pendentes.
- [ ] **7. Testes.**
  - Em `BlockTest`, `it('rejects blocks the engine cannot compute')`: dataset com medida inexistente, visitantes por status, largura 99, pergunta fora da lista.
  - `it('reorders, resizes and hides blocks only for the current user')`.
  - `it('adds a new standard block to an already customized dashboard')`.
  - `it('creates, edits and deletes a block')` e `it('stops at 20 custom blocks')`.
  - `it('lets the filter of the block win over the one of the page')`.
  - `it('restores the default layout and keeps the searches')`.
  - Navegador: entrar em Personalizar, criar um quadro e concluir, no computador e no celular, sem erro de JS.
- [ ] **8.** Checagens, navegador (claro, escuro, celular, teclado) e commit: `feat(dashboard): let each user arrange and build blocks`.

## Depois das tarefas
Revisão independente de `67d69ca..HEAD` com o spec e o Review Focus; corrigir o que for crítico ou importante, com teste.
