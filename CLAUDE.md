# CLAUDE.md — Site do cliente (blog de profissional de arquitetura)

## Contexto do projeto
- Site institucional + blog para um profissional de arquitetura, hospedado na conta Hostinger dele, no domínio próprio (já existente).
- Estrutura (layout, seções, ordem, estilo) é definida no código pelo desenvolvedor. O cliente edita **apenas conteúdo**, nunca estrutura.
- O site também serve para descobrir as dores do cliente (registro de pedidos de suporte + log de auditoria das edições). Isso alimentará um futuro construtor de sites — **fora do escopo deste repositório**.
- Um sistema separado de gestão de projetos poderá existir em `projetos.<dominio>` como outro site no mesmo plano. **Não implementar nada dele aqui**; o blog apenas terá um link "Área do cliente" editável.

## O que o cliente pode fazer no painel
1. **Posts**: editor rico limitado (títulos, negrito, listas, links, citações, imagens com legenda), capa, resumo, tags, rascunho/publicado, agendamento, preview, slug e meta descrição editáveis.
2. **Formulários e triagem**: construtor de campos em grupos numerados (texto, email, telefone, texto longo, número com unidade/limites/faixa, data completa ou mês e ano com período, lista, escolha em botões, escolha múltipla em botões ou caixas com limite, caixa de marcar; obrigatoriedade) e lógica condicional: perguntas e grupos aparecem conforme respostas anteriores (várias condições, "e"/"ou"); o que fica escondido não é validado nem guardado. O formulário pode coletar telefone do visitante (o site continua sem mostrar telefone). Exibidos só em pontos fixos definidos no código: a página Contato, e todas as chamadas do site levam a ela. **Categorias** (Residencial, Reforma…; o cliente cria, oculta e reordena) ligam cada tipo de pedido a um formulário; um formulário pode servir a várias categorias. No Contato, o visitante escolhe a categoria em botões e o formulário dela aparece sem recarregar (`/contato?tipo=slug` abre já escolhida). Há um formulário padrão (sem categoria visível, categorias sem formulário próprio e opção "Outro"). A categoria é o "tipo do pedido" das respostas. Cada envio notifica por **email e/ou Telegram** (bot do cliente: token + chat ID no painel, botão "Enviar teste"), via fila. Painel de triagem: dashboard (novos da semana, por status, por tipo, aguardando resposta), tabela de todas as respostas (filtros, busca, CSV, detalhe), status por resposta (Novo, Em contato, Qualificado, Descartado, Fechado), valor do projeto (pedido ao marcar Fechado, opcional) e anotações internas. Dashboard visível para Dono e Suporte (padrão 30 dias), com três abas; na Visão geral cada usuário filtra a tela, salva buscas, organiza os quadros e monta os seus (medida × divisão × filtros × formato), guardados por usuário em `DashboardPreference`; exportações em CSV/Excel (respostas, quadros, visitas sem IP, posts/projetos, envios barrados). Honeypot + rate limit + Turnstile.
3. **Dados de contato** (configuração global): o site público mostra **só email e redes sociais** (sem telefone, WhatsApp ou endereço, inclusive no Schema.org). Link "Área do cliente". Alimentam cabeçalho, rodapé, Contato e Schema.org. **Redes sociais** em lista editável (adicionar, remover, reordenar, ocultar): rede escolhida de uma lista com ícones prontos coloridos pelo tema, ou "Outro" com ícone de globo por padrão e envio opcional de ícone SVG próprio.
4. **Conteúdo do site inteiro**: **todas as páginas** (Home, Projetos, Blog, Sobre, Contato, Privacidade) são editáveis como a home: todos os textos, títulos, imagens e links de cada seção, além de cabeçalho, rodapé e blocos globais. O cliente pode **mostrar ou esconder** seções de qualquer página, sem reordenar nem criar. Listas dentro das seções (slides, números, trajetória, etapas, fotos) aceitam adicionar/remover/reordenar itens dentro de limites definidos no código. O cliente pode **desligar páginas inteiras** (Blog, Projetos, Sobre): somem do menu e do sitemap e respondem 404; Home, Contato e Privacidade ficam sempre ligadas. O texto da Política de privacidade é editável (com um modelo padrão).
5. **Fotos**: espaços de imagem fixos, com dimensões recomendadas, alt obrigatório, ponto focal, otimização automática (WebP, vários tamanhos).
6. **Cores**: o cliente pode trocar **qualquer cor** do tema. O painel mostra uma prévia aproximada do site com as cores escolhidas antes de salvar; a legibilidade é responsabilidade de quem aprova (o painel pode avisar sobre contraste baixo, sem bloquear).
- Fora do escopo do cliente: criar páginas, mover/adicionar/reordenar seções, trocar fontes ou layout.

## Papéis
- **Dono** (cliente) e **Suporte** (desenvolvedor). Primeiro usuário criado por comando; sem cadastro público. Policies desde o início.
- Log de auditoria de todas as edições.
- Decisões (passo 2): papéis como enum `Role` (`Owner`, `Support`) em coluna `role` no `users` (sem spatie/laravel-permission); só o Suporte gerencia usuários, o Dono edita o próprio perfil; auditoria com `spatie/laravel-activitylog`, visível só para o Suporte; MFA obrigatório para o Suporte e opcional para o Dono; registro de pedidos de suporte fica para depois do passo 7.

## Stack
- PHP 8.3 + **Laravel 13** (mesma versão de PHP local e no hPanel).
- **MySQL** (incluso na Hostinger).
- Site público: **Blade** + CSS próprio com variáveis (tokens de cor/fonte/espaçamento) + **Alpine.js**. JS mínimo.
- Assets: **Vite apenas no build** (sem Node em produção).
- Admin: **Filament 5** (confirmado), tema padrão (sem Tailwind no projeto), painel em `/admin`.
- Conteúdo editável: `spatie/laravel-settings`. Mídia: `spatie/laravel-medialibrary` (GD/Imagick, sem sharp).
- Filas: driver `database`. Cache/sessão: `file` ou `database`. Sem Redis, sem processos persistentes.
- Email: SMTP externo (Brevo ou Resend).
- Analytics: estatística própria sem cookies nem IP (tabela `page_views`, visitante = hash diário de IP + navegador; país/cidade pelos cabeçalhos da Cloudflare; robôs, prévias e usuários do painel ficam de fora), com o Cloudflare Web Analytics como complemento.

## Modelo de dados inicial
- `Post` (título, slug, resumo, conteúdo, capa, status, published_at), `Tag` (N:N com posts).
- `Form` (nome, definição dos campos em JSON, versão).
- `FormSubmission` (form, versão do form, respostas JSON, IP, data).
- Settings (contato, landing, avisos) e mídia via pacotes spatie.
- `SubmissionNotice` (resposta, canal, destino, situação, erro): um por destino. Os avisos vão para uma lista única de emails e/ou um chat do Telegram (`NotificationSettings`, na tela Contato), não por formulário.
- Decisões (passo 3): `PublicationStatus` só com `Draft`/`Published` (agendado = publicado com `published_at` futuro, sem job para mudar status); `content` em HTML do RichEditor, sanitizado na exibição; lixeira (soft delete) em posts e formulários, exclusão definitiva só pelo Suporte; formulário com respostas não pode ser excluído de vez; cada resposta guarda cópia dos campos (`key`, `label`, `value`) em vez de tabela de versões; capa e galerias via medialibrary (sem coluna); `laravel-settings` e `laravel-medialibrary` instalados só nas iterações do passo 7; `Project` (portfólio) confirmado.

## Páginas
Home, Blog (listagem), Post, Projetos (portfólio: listagem e detalhe), Sobre, Contato, Política de privacidade (LGPD).
SEO: meta tags, Open Graph, sitemap.xml, RSS, Schema.org.

## Hospedagem e deploy
- **Hostinger Premium** (compartilhada, servidor LiteSpeed, compatível com `.htaccess`). Datacenter Brasil. SSH habilitado.
- Um dos sites do plano é **staging** (`staging.<dominio>`); produção no domínio principal.
- Projeto fora de `public_html`; document root apontando para `/public`.
- Cron do hPanel a cada minuto: `php artisan schedule:run` (filas com `queue:work --stop-when-empty`, backup, publicação agendada).
- Deploy: GitHub Actions → testes → `composer install --no-dev` + `npm run build` → rsync via SSH → `php artisan migrate --force` + caches. Produção só a partir da `main`, com aprovação manual.
- DNS na Cloudflare (plano gratuito).

## Backup
- `spatie/laravel-backup` com dump diário do MySQL para **Cloudflare R2** (disco S3), com rotação (ex.: 7 diários, 4 semanais, 6 mensais).
- Mídias: sincronização **incremental** para o R2 (nunca zip completo diário). Ficar dentro dos 10 GB gratuitos, classe Standard.
- Bucket na conta Cloudflare do cliente; token restrito ao bucket. Teste de restauração periódico.

## Ambiente de desenvolvimento (Docker)
Serviços: `app` (PHP 8.3 + Apache, extensões pdo_mysql, gd/imagick, intl, zip, exif, sockets, PCOV; inclui Node + Playwright/Chromium para os browser tests), `scheduler` (mesma imagem; roda `schedule:work`, que processa a fila a cada minuto como o cron do hPanel), `mysql` (mesma versão da Hostinger), `node` (Vite dev), `mailpit`, `s3` (SeaweedFS, simula o R2; MinIO descartado por ter parado de publicar imagens) + `s3-setup` (cria o bucket). Atalhos via Makefile (`make up`, `make test`, `make coverage`, `make browser`).
- Playwright roda **dentro do `app`**: o pest-plugin-browser inicia o Playwright localmente e serve o Laravel em `127.0.0.1` no próprio processo, então um container separado não funciona.
- Playwright fixado em **1.59.1** (versão do pest-plugin-browser 4.3.1) no `package.json` e no `Dockerfile` (`PLAYWRIGHT_VERSION`). Versões mais novas encerram o `run-server` quando o stdin fecha e quebram o Pest. Atualizar só junto com o plugin.

## Testes (cobertura ampla, front e back)
- **Pest**: unitários, feature (rotas públicas, formulários, autorização, Filament via helpers Livewire, backup contra o S3 local (SeaweedFS), agendamentos com time travel) e `arch()`.
- Larastan (nível alto), Pint, **mutation testing** (`pest --mutate`) nas partes críticas.
- **Vitest + jsdom** para componentes Alpine/JS.
- **Pest 4 browser tests** (Playwright): fluxos E2E (visitante e admin, desktop e mobile), `assertNoSmoke()` em todas as rotas, `assertScreenshotMatches()` para regressão visual, axe-core para acessibilidade.
- Lighthouse CI contra o staging (metas de performance).
- Cobertura mínima obrigatória na CI (backend `--min=90`; limite também no Vitest). CI usa as mesmas imagens Docker do dev.

## Ordem de implementação
1. Ambiente Docker + projeto Laravel (sem starter kit) + ferramentas de qualidade.
2. Admin e papéis.
3. Migrations do modelo de dados.
4. Esqueleto do site público (layout, tokens CSS, rotas vazias).
5. **Primeiro deploy no staging** (pipeline completo).
6. Backup no R2 + teste de restauração.
7. Funcionalidades em iterações: posts → mídia → settings do site inteiro (conteúdo e cores) → nova home → projetos → triagem (formulário, notificações email/Telegram, dashboard e tabela) → SEO.
- Decisão (2026-12-20): home com carrossel em tela cheia e layout orgânico (prévia no canvas); `is_featured` sai de `Project` (a home destaca o projeto mais recente).
- Decisão (2026-12-21): capa e galeria de `Project` ficam em JSON no próprio projeto (não no medialibrary), para ter alt, legenda e ponto focal por foto; galeria em ordem livre com fotos e vídeos (YouTube/Vimeo/Instagram), layout orgânico definido no código; `situation` com opções fixas (enum `ProjectSituation`). Capa de `Post` continua no medialibrary.
- Decisão (2026-12-21): dados para o dashboard: cada resposta guarda a origem da visita do mesmo dia (fonte, UTM, página de entrada, páginas vistas, minutos até o envio, aparelho, cidade); status (`SubmissionStatus`), primeira resposta e anotações internas já existem no banco (a interface fica para o T4); envios barrados (isca, limite, Turnstile) são registrados sem IP. O seed gera um ano de uso coerente (TrafficSeeder) e cenários de formulários (FormScenarioSeeder).
- Decisão (2026-12-20): passos 5 (deploy no staging) e 6 (backup no R2) **adiados**; seguir direto para o passo 7, desenvolvendo só localmente. Retomar deploy/backup quando o cliente estiver pronto para publicar.

## Convenções de trabalho
- Responder em português, de forma concisa e prática.
- **Código em inglês**: classes, métodos, variáveis, colunas, enums e mensagens de commit. Comentários podem ser em português. Português só em último caso e nos textos que o usuário vê ao usar o site/painel (via arquivos de tradução em `lang/pt_BR`).
- **Rotas**: painel admin e API em inglês (ex.: `/admin`); só as URLs do site público podem ser em português (ex.: `/contato`, `/sobre`). Nomes de rotas (`->name()`) sempre em inglês.
- Se um pedido não estiver claro, **confirmar antes de alterar código**.
- **PHP, Composer e Artisan rodam só dentro do container `app`** (não há PHP no host). Usar os atalhos do Makefile (`make artisan c="..."`, `make composer c="..."`, `make test`) ou `docker compose exec -u www-data app ...`. Isso prevalece sobre as instruções do Boost abaixo que sugerem rodar `php artisan` direto.
- **Pedir permissão ao usuário antes de executar comandos** (build, testes, migrations, instalações etc.).
- Sem Tailwind e sem Laravel Cloud: CSS próprio com variáveis; deploy na Hostinger.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
