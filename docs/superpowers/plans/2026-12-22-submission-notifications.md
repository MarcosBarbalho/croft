# Avisos de novos pedidos (T3) — plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** avisar o cliente por email e/ou Telegram quando chega um pedido pelo Contato.

**Architecture:** o envio do Contato cria um `SubmissionNotice` por destino e um job `SendSubmissionNotice` para cada um. O job envia pelo canal e grava o resultado no registro, que o painel mostra e permite reenviar. A configuração fica em `NotificationSettings`, editada na tela Contato.

**Tech Stack:** Laravel 13 (Notifications, Queue `database`, Http, Schedule), Filament 5, spatie/laravel-settings, Pest.

**Spec:** `docs/superpowers/specs/2026-12-22-submission-notifications-design.md`

## Global Constraints
- Sem dependência nova. PHP, Composer e Artisan só no container `app`.
- Código em inglês; textos em `lang/pt_BR` e `lang/en`.
- Preferência do projeto: código primeiro, testes enxutos depois (sem TDD).
- Antes de cada commit: `php artisan migrate`, Pest, Pint e Larastan sem erros.
- Telegram recebe só nome, tipo do pedido, cidade e link.
- O token nunca aparece no estado da página, na auditoria, em `failed_jobs`, no log ou em mensagens de erro.
- 5 tentativas, com intervalos de 60, 300, 900 e 2400 segundos.

## Review Focus
1. Resposta com HTML ou Markdown (`<b>`, `[clique](http://x)`): chega como texto no email e no Telegram. (Tarefas 1 e 2)
2. Falha de conexão com o Telegram, cuja mensagem traz a URL com o token: o token não é guardado. (Tarefa 1)
3. Pedido sem email ou sem cidade: o aviso sai sem Reply-To ou sem a linha da cidade. (Tarefa 2)
4. Salvar a tela Contato com o token em branco: mantém o token atual. (Tarefa 3)
5. Pedido excluído antes de o job rodar: o job termina sem erro. (Tarefa 2)

---

### Tarefa 1: configuração e cliente do Telegram

**Files:**
- Create: `app/Settings/NotificationSettings.php`, `database/settings/2026_12_22_160000_create_notification_settings.php`, `app/Support/Notifications/Telegram.php`, `app/Enums/NoticeError.php`, `app/Exceptions/NoticeFailed.php`, `lang/{pt_BR,en}/notices.php`
- Modify: `app/Listeners/LogSettingsChanges.php`
- Test: `tests/Feature/TelegramTest.php`, `tests/Feature/AuditLogTest.php`

**Interfaces (Produces):**
- `NotificationSettings` (grupo `notifications`): `array $emails` (`@phpstan-var list<string>`, padrão `[]`), `bool $telegram_enabled` (`false`), `?string $telegram_token`, `?string $telegram_chat_id`; `encrypted(): ['telegram_token']`; `usesTelegram(): bool` (ligado, com token e chat ID).
- `enum NoticeError: string`: `InvalidToken`, `ChatNotFound`, `BotBlocked`, `NotConfigured`, `Unavailable`; `getLabel(): string`; `isPermanent(): bool` (todos menos `Unavailable`).
- `NoticeFailed extends RuntimeException`: `__construct(public readonly NoticeError $error)`; mensagem = `$error->value`, sem `previous`.
- `Telegram::send(string $token, string $chatId, string $text): void`, lança `NoticeFailed`.

- [ ] **1. Settings e migration.** Token e chat ID começam `null`; na migration, o token usa `addEncrypted`.
- [ ] **2. `Telegram::send`.** POST em `https://api.telegram.org/bot{token}/sendMessage`, timeout de 10 s, sem `parse_mode`, com `link_preview_options.is_disabled = true`. 401 e 404 → `InvalidToken`; 400 → `ChatNotFound`; 403 → `BotBlocked`; o resto e `ConnectionException` → `Unavailable`.
- [ ] **3. Auditoria.** Em `LogSettingsChanges`, toda chave de `$event->settings::encrypted()` que mudou é gravada como `••••` (antes e depois), ou `null` se estava vazia.
- [ ] **4. Textos dos erros:**
  - `InvalidToken`: "O token do bot não é válido. Copie de novo no BotFather."
  - `ChatNotFound`: "Conversa não encontrada. Confira o chat ID e envie uma mensagem ao bot antes de testar."
  - `BotBlocked`: "O bot não pode escrever nessa conversa. Desbloqueie o bot ou adicione-o ao grupo."
  - `NotConfigured`: "O canal foi desligado ou está incompleto."
  - `Unavailable`: "O serviço não respondeu. Vamos tentar de novo."
- [ ] **5. Testes.** Com `Http::fake`:
  - `it('sends plain text to the chat')`: corpo com `chat_id` e `text` exatos (`<b>Ana</b> [x](http://y)`) e sem `parse_mode`.
  - `it('explains why Telegram refused')`: dataset 401, 404, 400, 403, 500 → erro esperado.
  - `it('never exposes the token when the connection fails')`: `(string) $exception` não contém o token e `getPrevious()` é `null`.
  - Em `AuditLogTest`, `it('hides secrets in the settings log')`: `properties` não contém o token e contém `••••`.
- [ ] **6.** Rodar `pest tests/Feature/TelegramTest.php tests/Feature/AuditLogTest.php` (PASS) e commit: `feat(notifications): add notification settings and the Telegram client`.

### Tarefa 2: registro, fila e envio

**Files:**
- Create: `database/migrations/2026_12_22_160000_create_submission_notices_table.php`, `database/migrations/2026_12_22_160100_drop_notification_email_from_forms.php`, `app/Models/SubmissionNotice.php`, `app/Policies/SubmissionNoticePolicy.php`, `app/Enums/NoticeChannel.php`, `app/Enums/NoticeStatus.php`, `app/Support/Notifications/SubmissionNotices.php`, `app/Jobs/SendSubmissionNotice.php`, `app/Notifications/NewSubmission.php`, `resources/views/mail/new-submission.blade.php`
- Modify: `app/Http/Controllers/ContactSubmissionController.php`, `app/Models/FormSubmission.php`, `app/Models/Form.php`, `database/factories/FormFactory.php`, `database/seeders/FormScenarioSeeder.php`, `config/mail.php`, `routes/console.php`, `docker-compose.yml`
- Test: `tests/Feature/SubmissionNoticesTest.php`

**Interfaces:**
- Consumes: tudo da Tarefa 1.
- Produces:
  - Tabela `submission_notices`: `form_submission_id` (cascade), `channel`, `recipient` nullable (email; `null` no Telegram, que usa o chat atual), `status` (padrão `pending`), `error` nullable, `sent_at` nullable, timestamps.
  - `NoticeChannel`: `Email`, `Telegram`. `NoticeStatus`: `Pending`, `Sent`, `Failed`, com rótulo e cor do Filament.
  - `FormSubmission::notices(): HasMany`; `FormSubmission::projectCity(): ?string` (resposta cuja chave começa com `cidade`; senão, `city` da visita).
  - `SubmissionNotices::dispatch(FormSubmission $submission): void`; `SubmissionNotices::resendFailed(FormSubmission $submission): int` (volta para `pending`, limpa `error`, enfileira e devolve quantos).
  - `SubmissionNotices::telegramText(FormSubmission $submission): string`.
  - `NewSubmission(FormSubmission $submission)`: canal `mail`.

- [ ] **1. Banco e models.** A segunda migration remove `forms.notification_email` (o `down` recria nullable); tirar o campo do model, da auditoria, da factory e do seeder. Na policy, `viewAny` e `view` liberados; o resto negado.
- [ ] **2. Email.** View própria em HTML com `{{ }}` (não usar `->line()`, que interpreta Markdown). Assunto "Novo pedido: {tipo} — {nome}", sem o travessão quando não há nome. Corpo: respostas (rótulo e valor por `FormSubmissionInfolist::answer`) e botão "Abrir no painel". Reply-To só se `contactEmail()` existir.
- [ ] **3. Texto do Telegram.** Linhas "Novo pedido: {tipo}", "Nome: …", "Cidade: …" e o link; linhas vazias somem; nome e cidade limitados a 100 caracteres e sem quebras.
- [ ] **4. Job.** `tries = 5`, `backoff = [60, 300, 900, 2400]`, `timeout = 30`, `deleteWhenMissingModels = true`. Se já está `sent`, termina. Usa as configurações atuais; Telegram desligado → `NotConfigured`. Erro permanente chama `fail()` na hora. No email, qualquer exceção vira `NoticeFailed(Unavailable)`, com a original só em `report()`. `failed()` grava `Failed` e o erro.
- [ ] **5. Disparo.** No controller, depois do `create`, dentro de `rescue(…, report: true)`. Não usar evento do model: seeders e factories não devem avisar ninguém.
- [ ] **6. Fila.** Em `routes/console.php`: `Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping(5)`. Timeout do SMTP em 15 s. No Compose, serviço `scheduler`: imagem `croft-app:dev`, usuário `www-data`, `php artisan schedule:work`, depende do `mysql` saudável, `restart: unless-stopped`.
- [ ] **7. Testes:**
  - `it('creates one notice per destination when a request arrives')`: 2 emails e Telegram, `Queue::fake()` → 3 registros `pending` e 3 jobs.
  - `it('warns nobody when nothing is configured')`: 0 registros; o pedido é guardado.
  - `it('keeps the request when the notices cannot be queued')`: fila que lança exceção → redirect de sucesso e 1 `FormSubmission`.
  - `it('emails the answers and replies to the visitor')`: Reply-To `ana@example.com`; resposta `<b>x</b>` aparece escapada; sem email, sem Reply-To.
  - `it('sends only name, type, city and link to Telegram')`: texto exato; não contém email, telefone nem mensagem; sem cidade, sem a linha.
  - `it('stops at once on a permanent error and retries the others')`: 401 → `failed` com `InvalidToken`; 500 → continua `pending` até `failed()`.
  - `it('ignores a notice whose request was deleted')`: não lança e não envia.
  - `it('processes the queue every minute')`: o agendamento existe com `* * * * *`.
- [ ] **8.** Rodar a suíte completa (PASS) e commit: `feat(notifications): notify new requests by email and Telegram through the queue`.

### Tarefa 3: painel

**Files:**
- Modify: `app/Filament/Pages/ManageContact.php`, `app/Filament/Resources/FormSubmissions/Schemas/FormSubmissionInfolist.php`, `app/Filament/Resources/FormSubmissions/Pages/ViewFormSubmission.php`, `lang/{pt_BR,en}/{notices,settings}.php`, `CLAUDE.md`
- Test: `tests/Feature/Filament/SettingsPagesTest.php`, `tests/Feature/Filament/FormSubmissionResourceTest.php`

**Interfaces:** Consumes `NotificationSettings`, `Telegram::send`, `SubmissionNotices::resendFailed`, `FormSubmission::notices()`.

- [ ] **1. Seção "Avisos de novos pedidos"** na tela Contato, com estado em `notifications.*`, carregado e salvo pela própria página, já que a `SettingsPage` só cuida de `ContactSettings`. Emails: até 5, válidos e sem repetição. Token: campo de senha, sempre vazio ao abrir, com a dica "Token salvo. Preencha só para trocar."; em branco, mantém o atual. Token e chat ID são obrigatórios com o Telegram ligado (o token, só se não houver um salvo). Sem email e sem Telegram, a seção avisa: "Ninguém é avisado quando chega um pedido."
- [ ] **2. "Enviar teste"** por canal, com os valores digitados (token em branco usa o salvo). Envio imediato, sem fila e sem criar registro. O resultado aparece como notificação do painel; em erro, com o texto de `NoticeError`.
- [ ] **3. Detalhe da resposta.** Seção "Avisos" com canal, destino, situação, horário e erro. Ação "Reenviar avisos" no topo, visível só se houver falha.
- [ ] **4. Testes:**
  - `it('keeps the saved Telegram token when the field is left blank')`: o token continua, e o HTML e o estado do Livewire não o contêm.
  - `it('sends a test through each channel')`: `Notification::fake()` e `Http::fake()`; com 401, mostra o texto de `InvalidToken`.
  - `it('shows the notices and resends the failed ones')`: 1 falha e 1 enviado → só a falha volta para `pending`; sem falhas, a ação some.
- [ ] **5. CLAUDE.md.** Trocar "email de notificação" no modelo `Form` pela lista única em `NotificationSettings` e registrar o serviço `scheduler`.
- [ ] **6. Conferir no navegador.** Enviar um pedido pelo `/contato`, ver o email no Mailpit (`localhost:8025`) em até 1 minuto e o aviso no detalhe. Telegram real só com um bot do usuário, que ele mesmo digita no painel.
- [ ] **7.** Rodar a suíte completa (PASS) e commit: `feat(notifications): configure, test and resend notices from the panel`.
