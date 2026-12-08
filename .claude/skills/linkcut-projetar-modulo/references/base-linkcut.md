# Base do linkcut

Resumo usado por todos os subagentes `linkcut-*`. Só vale para o linkcut: nada de outros projetos aqui. Mantenha atualizado. [PREENCHER] = lacuna: não invente, pergunte.

## Produto
- O que é: SaaS de gestão para barbeiros (não é marketplace nem encurtador de links). Três partes: link da bio `/:slug` (serviços, portfólio, avaliações, agendar), painel do barbeiro `/painel` (agenda, finanças, configurações, avaliações) e área do cliente `/:slug/account`. Público hoje: o barbeiro sozinho; próximo: barbearia com equipe e filiais (`docs/decisoes/0001-filiais-e-equipe.md`). Planos: só ideias (`docs/ideias-cobranca.md`). Resumo geral: `docs/brief.md`.
- Fora do produto (decisão do dono): SMS desligado, sem app autenticador, sem API oficial do WhatsApp (só `wa.me`), o linkcut não recebe pagamentos.
- Domínios do backend (`backend/src/Domain/`): Tenant, Identity, Settings, Schedule, Finance, Client, Notification, Review, Catalog, Shared, Orchestrator. Em execução no branch `claude/charming-euler-dh3nfa`: organizações/unidades (no `Tenant`) e `Team`.
- Decisões: `docs/adr/` (0001 monólito modular, 0002 filiais: aceitos; 0003 visagismo: proposto) e `docs/decisoes/` (passagem para a rotina executora). Ler os índices antes de propor algo; contrariar ADR aceito exige ADR novo via `arquiteto-software`.

## Backend (Laravel 12, PHP 8.3)
- Padrão: DDD da skill `laravel-agent`. Controller fino (`return $action->handle($data)`), entrada como Data do Spatie, Action devolve Data/DataCollection. Sem Form Request, JsonResource, Repository, `response()->json` de sucesso. Exemplo real: `backend/src/Domain/Orchestrator/ClientAppointments/Controllers/ClientAppointmentsController.php`.
- Respostas: sucesso = o próprio Data, sem envelope. Erro = envelope `{data, message, code, status_code, errors, request_id}` montado só em `backend/bootstrap/app.php` (a partir da linha 24); exceção de domínio estende `\DomainException` com `getErrorCode`/`getHttpStatus` (ex.: `backend/src/Domain/Tenant/Exceptions/TenantMismatchException.php`). O front traduz `code` pelo i18n.
- Estrutura: `backend/src/Domain/<Domínio>/` com `Actions/`, `Data/`, `Models/`, `Controllers/`, `Routes/`, `Tests/`. Fluxo que cruza domínios vive em `Orchestrator/<Fluxo>`; domínio não importa domínio; núcleo compartilhado só `Tenant` e `Shared`.
- Multi-tenant: um tenant = uma barbearia; tabelas com `tenant_id` + `TenantScope` (falha fechado); `CurrentTenant`, `BelongsToTenant`, `TenantClock`; middleware `tenant` (usuário logado) e `tenant.slug` (URL). Cliente é global. Toda leitura por tenant exige teste de isolamento.
- Guardas automáticas: `backend/tests/Feature/ArchitectureTest.php` (fronteiras; nunca desligar) e `QueryBudgetTest` (N+1). Rotas públicas com `throttle`; cache da página pública invalidado ao mudar dados.
- Testes: PHPUnit 11 (não Pest), padrão AAA, dentro de `Domain/<X>/Tests/`.

## Frontend (Vue 3.5 + TS, Vite, Pinia, Tailwind 4)
- Estrutura: `frontend/src/` com `Domain/<Domínio>` (espelha o backend), `components/ui` (base), `composables`, `http`, `i18n` (`pt-BR.ts`), `styles`, `types`, `utils`, e telas em `BioLink`, `Dashboard`, `Home`, `Legal`, `Portfolio`.
- Textos da tela só via i18n; código em inglês. A store lê `response.data` (sem `.data.data`).
- Design system: ver `.claude/skills/linkcut-evoluir-design-system/references/base-ds.md`.
- Referência de fluxo e visual (decisão do dono, 2026-12-08): Figma "Barber app (Community) (Copy)" https://www.figma.com/design/hSoYi7zoSMQMkWGhP3nToJ/Barber-app--Community---Copy- — vale para entrada (splash, onboarding, entrar/cadastro, recuperação de senha), painel do cliente (início, agendamentos, agendar, favoritos, perfil) e escolha do barbeiro. Seções vistas: node 691-3999 e 1003-8056. Usar como referência adaptada ao DS do linkcut, sem trazer o que o produto não tem (ex.: nota por barbeiro).

## Comandos de validação (os do CI, `.github/workflows/ci.yml`)
- Backend (em `backend/`): `vendor/bin/pint --test`, `php artisan test`, `composer audit --no-dev`. Não há PHPStan/Larastan.
- Frontend (em `frontend/`): `npm run typecheck`, `npx vitest run`, `npm run build`, `npm audit --omit=dev --audit-level=high`.
- Local com Docker: `make up`, `make test`, `make test-web`.

## Pastas
- Planos: `docs/planos/` (versionado; a rotina agendada lê e executa). Material bruto de concorrência: `~/Documentos/linkcut-plans/concorrencias/` (só no PC do dev).
