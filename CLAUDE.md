# CLAUDE.md — Site do cliente (blog de profissional de arquitetura)

## Contexto do projeto
- Site institucional + blog para um profissional de arquitetura, hospedado na conta Hostinger dele, no domínio próprio (já existente).
- Estrutura (layout, seções, ordem, estilo) é definida no código pelo desenvolvedor. O cliente edita **apenas conteúdo**, nunca estrutura.
- O site também serve para descobrir as dores do cliente (registro de pedidos de suporte + log de auditoria das edições). Isso alimentará um futuro construtor de sites — **fora do escopo deste repositório**.
- Um sistema separado de gestão de projetos poderá existir em `projetos.<dominio>` como outro site no mesmo plano. **Não implementar nada dele aqui**; o blog apenas terá um link "Área do cliente" editável.

## O que o cliente pode fazer no painel
1. **Posts**: editor rico limitado (títulos, negrito, listas, links, citações, imagens com legenda), capa, resumo, tags, rascunho/publicado, agendamento, preview, slug e meta descrição editáveis.
2. **Formulários**: construtor de campos (text, email, tel, textarea, select, checkbox; obrigatoriedade). Exibidos só em pontos fixos definidos no código (ex.: página Contato, onde o cliente escolhe qual formulário mostrar). Respostas listadas, notificação por email, exportação CSV, honeypot + rate limit + Turnstile.
3. **Dados de contato** (configuração global): telefone, WhatsApp, email, endereço, horário, redes sociais, link "Área do cliente". Alimentam cabeçalho, rodapé, Contato e Schema.org.
4. **Fotos da landing**: espaços de imagem fixos, com dimensões recomendadas, alt obrigatório, ponto focal, otimização automática (WebP, vários tamanhos).
- Fora do escopo do cliente: criar páginas, mover/adicionar seções, trocar cores, fontes ou layout.

## Papéis
- **Dono** (cliente) e **Suporte** (desenvolvedor). Primeiro usuário criado por comando; sem cadastro público. Policies desde o início.
- Log de auditoria de todas as edições.

## Stack
- PHP 8.3 + **Laravel 13** (mesma versão de PHP local e no hPanel).
- **MySQL** (incluso na Hostinger).
- Site público: **Blade** + CSS próprio com variáveis (tokens de cor/fonte/espaçamento) + **Alpine.js**. JS mínimo.
- Assets: **Vite apenas no build** (sem Node em produção).
- Admin: **Filament 5** (decisão pendente de confirmação — perguntar antes de implementar o painel).
- Conteúdo editável: `spatie/laravel-settings`. Mídia: `spatie/laravel-medialibrary` (GD/Imagick, sem sharp).
- Filas: driver `database`. Cache/sessão: `file` ou `database`. Sem Redis, sem processos persistentes.
- Email: SMTP externo (Brevo ou Resend).
- Analytics: Cloudflare Web Analytics (sem cookies).

## Modelo de dados inicial
- `Post` (título, slug, resumo, conteúdo, capa, status, published_at), `Tag` (N:N com posts).
- `Form` (nome, definição dos campos em JSON, email de notificação, versão).
- `FormSubmission` (form, versão do form, respostas JSON, IP, data).
- Settings (contato, landing) e mídia via pacotes spatie.

## Páginas
Home, Blog (listagem), Post, Sobre, Contato, Política de privacidade (LGPD). Avaliar com o cliente: Projetos (portfólio).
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
Serviços: `app` (PHP 8.3 + Apache, extensões pdo_mysql, gd/imagick, intl, zip, exif, PCOV), `mysql` (mesma versão da Hostinger), `node` (Vite dev), `mailpit`, `s3` (SeaweedFS, simula o R2; MinIO descartado por ter parado de publicar imagens) + `s3-setup` (cria o bucket), `playwright`. Atalhos via Makefile (`make up`, `make test`, `make coverage`).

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
7. Funcionalidades em iterações: posts → mídia → settings/landing → formulários → SEO.

## Convenções de trabalho
- Responder em português, de forma concisa e prática.
- Se um pedido não estiver claro, **confirmar antes de alterar código**.