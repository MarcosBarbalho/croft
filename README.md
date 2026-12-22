# Croft

Site institucional e blog de um escritório de arquitetura, com painel para o cliente editar o conteúdo e acompanhar os pedidos que chegam pelo site.

A estrutura (layout, seções, ordem, estilo) é definida no código. O cliente edita **só o conteúdo**: textos, fotos, cores, posts, projetos e formulários.

## Stack

- **PHP 8.3** e **Laravel 13**, banco **MariaDB/MySQL**
- **Site público**: Blade, CSS próprio com variáveis (tokens de cor, fonte e espaçamento) e Alpine.js; Vite só no build
- **Painel**: Filament 5 em `/admin`
- **Conteúdo e mídia**: `spatie/laravel-settings`, `spatie/laravel-medialibrary`; auditoria com `spatie/laravel-activitylog`
- **Filas**: driver `database`, sem Redis nem processos persistentes (hospedagem compartilhada)
- **Testes**: Pest (unitários, feature, arquitetura, browser com Playwright), Vitest + jsdom, Larastan e Pint

## Ambiente de desenvolvimento

Tudo roda em Docker; não precisa de PHP nem de Node no computador.

| Serviço | Para que serve | Endereço |
|---|---|---|
| `app` | PHP 8.3 + Apache (com Node e Playwright para os testes de navegador) | http://localhost:8000 |
| `mysql` | MariaDB 11.4, a mesma versão da hospedagem | `localhost:3306` |
| `node` | Vite em modo desenvolvimento | http://localhost:5173 |
| `mailpit` | Caixa de entrada falsa para os emails | http://localhost:8025 |
| `s3` + `s3-setup` | SeaweedFS, simula o Cloudflare R2 dos backups | `localhost:8333` |

### Primeira vez

```bash
cp .env.example .env
make build          # imagens
make up             # sobe os containers
make install        # dependências PHP e JS
make artisan c="key:generate"
make fresh          # cria o banco com os dados de exemplo
```

Painel: http://localhost:8000/admin, com `test@example.com` / `password`.

### Comandos do dia a dia

Rode `make help` para a lista completa. PHP, Composer e Artisan rodam **só dentro do container `app`**:

| Comando | O que faz |
|---|---|
| `make up` / `make down` | Sobe e derruba o ambiente |
| `make shell` | Abre um terminal no container `app` |
| `make artisan c="…"` | Artisan (ex.: `make artisan c="route:list"`) |
| `make composer c="…"` / `make npm c="…"` | Composer e npm |
| `make migrate` | Roda as migrations |
| `make fresh` | Recria o banco do zero com os dados de exemplo (**apaga os dados locais**) |
| `make test c="…"` | Testes Pest (ex.: `make test c="--filter=Contact"`) |
| `make vitest` | Testes JavaScript |
| `make browser` | Testes de navegador (usam o build: rode `make npm c="run build"` depois de mudar CSS ou JS) |
| `make coverage` / `make vitest-coverage` | Testes com cobertura mínima de 90% |
| `make mutate c="…"` | Mutation testing |
| `make pint` / `make stan` | Formatação e análise estática |

### Usuários do painel

Não há cadastro público. Usuários são criados por comando (a senha é sempre perguntada):

```bash
make artisan c="app:create-user --name='Nome' --email=email@exemplo.com --role=owner"
```

São dois papéis: **Dono** (`owner`), o cliente, e **Suporte** (`support`), o desenvolvedor. Só o Suporte gerencia usuários e vê o log de auditoria. Para o Suporte, a autenticação em dois fatores é obrigatória.

## Dados de exemplo

`make fresh` monta um site completo para testar:

- **Conteúdo**: projetos com galerias, posts (publicados, rascunho e agendado) com galerias, antes e depois e citações, e todas as páginas preenchidas. As fotos vêm de `database/seeders/images` e são sorteadas por tipo a cada seed.
- **Formulários em várias situações**: com várias versões e respostas em cada uma, um antigo fora de uso, um sem uso e sem respostas, alguns na lixeira, uma categoria oculta e outra renomeada (`FormScenarioSeeder`).
- **Um ano de uso** (`TrafficSeeder`):
  - visitas com origem, aparelho, cidade e horário;
  - crescimento ao longo do ano, sazonalidade, horários de pico, picos depois de posts e campanhas;
  - cerca de 250 respostas coerentes com as visitas, com status e anotações;
  - envios barrados pela proteção.

Nada do seed vai para o log de auditoria.

## O que o cliente faz no painel

- **Posts**: editor com títulos, listas, links, citações (sutil ou em destaque), realce, imagens em quatro posições, galerias, antes e depois e card de projeto.
  - Capa, resumo, tags, rascunho e agendamento, prévia, slug e meta descrição.
  - Vínculo com o projeto de que o post trata e sugestões de posts e projetos afins.
- **Projetos (portfólio)**: capa, galeria com fotos, vídeos e antes e depois, ficha, situação e sugestões.
- **Páginas**: todos os textos, imagens e links de cada página.
  - Seções podem ser mostradas ou escondidas, mas não reordenadas.
  - Blog, Projetos e Sobre podem ser desligados inteiros.
  - Há prévia antes de publicar.
- **Aparência**: qualquer cor do tema, com prévia e aviso de contraste baixo.
- **Contato e redes sociais**: o site mostra só email e redes; não mostra telefone nem endereço.
- **Formulários e triagem**:
  - Construtor de perguntas em grupos numerados.
  - Tipos de pergunta: texto, email, telefone, número com unidade e faixa, data ou mês e ano, lista, escolha em botões, escolha múltipla e caixas.
  - Lógica condicional: perguntas e grupos que só aparecem conforme respostas anteriores.
  - **Categorias** (Residencial, Reforma…) ligam cada tipo de pedido a um formulário.

## Arquitetura em poucas linhas

- **Páginas** (`app/Support/Pages`): cada página é uma lista fixa de seções com campos editáveis, guardada como rascunho ou publicada. O mesmo motor gera os formulários do painel e as views do site.
- **Formulários** (`app/Support/Forms`):
  - `FormFields` normaliza a definição (ids e chaves estáveis, ajustes por tipo, condições só para perguntas anteriores);
  - `FormConditions` decide o que aparece;
  - `FormAnswers` valida e formata as respostas.
  - O navegador repete a regra de exibição em `resources/js/components/form-logic.js`.
- **Respostas** guardam uma cópia das perguntas da época (chave, rótulo e valor), então mudar o formulário não altera o histórico.
- **Proteção do Contato**: campo-isca para robôs, limite de envios por hora e Turnstile. As tentativas barradas são registradas sem IP.
- **Estatísticas de visitas próprias, sem cookies nem IP** (`app/Http/Middleware/RecordPageView.php`):
  - o visitante é um hash de IP e navegador que muda todo dia;
  - país e cidade vêm dos cabeçalhos da Cloudflare;
  - robôs, prévias e usuários do painel ficam de fora.
  - Cada resposta guarda a origem da visita do mesmo dia: de onde veio, página de entrada, páginas vistas e minutos até o envio.

## Testes e qualidade

Antes de cada commit:

```bash
make migrate
make test c="tests/Feature tests/Unit"
make vitest
make pint
make stan
```

Convenções:

- Código, rotas do painel e commits em inglês; textos do site e do painel em `lang/pt_BR` (com `lang/en` espelhado).
- URLs do site público em português (`/contato`, `/sobre`, `/projetos`).
- Sem Tailwind: CSS próprio em `resources/css`.

## Hospedagem e deploy

- **Produção**: Hostinger (compartilhada, LiteSpeed), domínio do cliente, DNS na Cloudflare. O projeto fica fora de `public_html`, com o document root em `/public`.
- **Staging**: `staging.<domínio>`, no mesmo plano.
- **Deploy** (planejado): GitHub Actions → testes → `composer install --no-dev` e `npm run build` → rsync por SSH → `php artisan migrate --force` e caches. Produção só a partir da `main`, com aprovação manual.
- **Cron do hPanel** a cada minuto: `php artisan schedule:run`, que cuida da fila (`queue:work --stop-when-empty`) e dos backups.
- **Backup** (planejado): `spatie/laravel-backup`, com dump diário do banco e sincronização incremental das mídias para o Cloudflare R2.

O deploy e o backup estão adiados até o site estar pronto para publicar.

## Documentação para agentes

`CLAUDE.md` e `AGENTS.md` têm o contexto completo do projeto, as decisões tomadas e as regras de trabalho.
