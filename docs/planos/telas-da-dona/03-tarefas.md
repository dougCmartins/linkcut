# telas-da-dona — tarefas
Decisão: `docs/decisoes/0008-telas-da-dona-so-para-a-dona.md` (Decidido, 2026-12-07; seções 1-6 do dono, não alterar). Não há `02-spec.md`: a decisão faz o papel de spec. Executor: linkcut-implementador.
Gates: `.claude/skills/linkcut-orquestrador/references/gates.md`. Padrão: Action (sem Form Request, JsonResource ou Repository), controller fino, PHPUnit AAA, código em inglês, textos de UI em `frontend/src/i18n/pt-BR.ts`.
Ordem: T1 → T2 → T3 → T4. Cada tarefa termina e para ("pare ao terminar"); não adiantar a seguinte. P1 da decisão foi dividido em T1 e T2; P2 = T3; P3 = T4.

Comandos (Docker: prefixar com `docker compose exec backend`; sem Docker, dentro de `backend/`):
- estilo: `vendor/bin/pint --test`
- testes: `php artisan test` (alvo: `php artisan test <caminho do arquivo>` ou `--filter=<Classe>`)
- arquitetura: `php artisan test --filter=ArchitectureTest`
- front (dentro de `frontend/`): `npm run typecheck`, `npx vitest run <arquivo>`, `npx vitest run`, `VITE_API_URL=/api npm run build` (equivalentes `make typecheck`, `make test-web`, `make build`)

## Fatos verificados no código (07-08/12, `arquivo:linha`)
- Rotas da seção 3 da decisão, todas ainda nas linhas citadas: `Settings/Routes/api.php:13-17`, `Orchestrator/Catalog/Routes/api.php:10-15`, `Orchestrator/Review/Routes/api.php:10-11`, `Finance/Routes/api.php:14-24`, `Tenant/Routes/api.php:10` (caminhos relativos a `backend/src/Domain/`).
- Papel padrão da `UserFactory` é `Owner` (`backend/database/factories/UserFactory.php:22`). Por isso os helpers `actingAsBarber()` dos testes existentes (`SettingsEditorTest.php:20`, `FinanceFixtures.php:16`) já logam a DONA: os testes existentes continuam verdes. O barbeiro da equipe vem de `ScheduleFixtures::barberStaff(User $owner)` (`Schedule/Tests/Concerns/ScheduleFixtures.php:73`; devolve `[User, staffId]`), com a dona de `barbershop()` (`:49`) e `actingAsOwner()` (`:101`, faz `forgetGuards`). Molde de uso fora do Schedule: `Catalog/Tests/Feature/CatalogTest.php:9,22-36,39`.
- Erro do dono: `OwnerRequiredException` existe em duas cópias, ambas com `getErrorCode() = 'OWNER_REQUIRED'` e `getHttpStatus() = 403`: `Finance/Exceptions/OwnerRequiredException.php:16-24` e `Team/Exceptions/OwnerRequiredException.php:16-24`. O envelope de erro vem de `backend/bootstrap/app.php:103-110` (qualquer `DomainException` com `getErrorCode`/`getHttpStatus`). O front já mapeia o código (`frontend/src/types/apiErrorCode.ts:45`, `composables/useApiErrors.ts:43`).
- Fronteiras (`backend/tests/Feature/ArchitectureTest.php`): domínio só importa a si mesmo e o núcleo `Tenant`/`Shared` (`:20,29`); o núcleo não importa domínio de negócio (`:39-53`); `Orchestrator` pode importar qualquer um (`:29`). Testes (`/Tests/`) ficam fora da checagem (`:68`).
- Onde cada padrão existe:
  - Finance: `Finance/Support/AssertOwner.php:13-21` (confere o papel pela string `owner`, sem importar Identity) e uso em `Finance/Actions/CloseCommissionPeriod.php:19` (primeira instrução do `handle`; mesmo uso nas demais actions de comissão, ex.: `CreateCommissionRule.php:18`).
  - Orchestrator (Catalog e Review são subpastas do Orchestrator): checagem inline com `Domain\Identity\Enums\UserRole` e `Domain\Team\Exceptions\OwnerRequiredException`: `Orchestrator/Organization/Actions/CreateUnit.php:44-48`, `Orchestrator/StaffInvite/Actions/UpdateTeamStaffActive.php:22-26`.
  - Settings e Tenant: NÃO têm nada (`grep OwnerRequired|AssertOwner` só acha Finance, Team e Orchestrator). Settings é domínio comum e Tenant é núcleo: nenhum dos dois pode importar Team, Finance ou Identity (`ArchitectureTest.php:29,39-53`).
- Os controllers só chamam a Action (`SettingsController.php:31-54`, `TenantController.php:18-21`, `ProductController.php:27-48`, `BarberReviewsController.php:24-33`, `ExpenseController.php:26-73`): a checagem mora na Action, não no controller.
- Os Data de entrada (Spatie) validam ANTES da Action (injeção no controller). Um barbeiro com corpo inválido receberia 422 antes do 403. Nos testes de barbeiro, enviar sempre corpo válido; AC de 422 para barbeiro não existe (fora do escopo).
- Nenhum outro chamador das Actions de escrita de Settings/Catalog/Review/Tenant além dos controllers (grep em `backend/src`, sem arquivos de teste): a checagem na Action não quebra fluxo interno (cadastro usa `CreateDefaultSettings`, `CreateUnit` marca `onboarded_at` direto, `CreateUnit.php:73`).

## Decisão técnica de projeto (não é decisão de produto)
Onde a checagem mora, sem violar o `ArchitectureTest` e reaproveitando o código `OWNER_REQUIRED`/403:
| Domínio | Onde | Como |
|---|---|---|
| Finance (despesas) | Actions de `Finance/Actions/*Expense*.php` | `AssertOwner::handle();` como primeira instrução, igual a `CloseCommissionPeriod.php:19`. Reusa a classe e a exceção existentes. |
| Orchestrator/Catalog e Orchestrator/Review | Actions `*CatalogProduct`, `HideBarberReview`, `FeatureBarberReviews` | Bloco inline de `UpdateTeamStaffActive.php:22-26`: `Auth::user()`, `role !== UserRole::Owner` → `throw new Team\Exceptions\OwnerRequiredException`. |
| Settings | Actions de escrita de `Settings/Actions` | Novo `Settings/Support/AssertOwner.php` + `Settings/Exceptions/OwnerRequiredException.php`, cópia do molde Finance (`AssertOwner.php:13-21`), mesmo código `OWNER_REQUIRED`, 403. |
| Tenant (núcleo) | `Tenant/Actions/CompleteOnboarding.php` | Idem Settings: `Tenant/Support/AssertOwner.php` + `Tenant/Exceptions/OwnerRequiredException.php`, sem importar nenhum domínio de negócio. |
Alternativa (mais simples, 1 arquivo, mas fora do padrão de Actions): middleware `owner` em `backend/app/Http/Middleware/` (precedente: `RedactMoneyForStaff.php:5-15`, que importa Identity e Team por morar em `App`) + alias em `backend/bootstrap/app.php:54-58` + `->middleware('owner')` nas 5 rotas. Está registrada como [PERGUNTA Q1] no `00-status.md`; as tarefas abaixo seguem a tabela acima.

---

## T1 — Settings (página, horários, tema, imagens, portfólio) e onboarding só da dona · ✅ (08/12, `dcbab5e`) · 0,5 dia
**ACs literais que entrega**
- AC1: Dado um barbeiro da equipe (`UserRole::Barber`) com corpo válido, quando chama `PUT /api/settings/profile`, `PUT /api/settings/portfolio`, `PUT /api/settings/schedule`, `PUT /api/settings/theme` ou `POST /api/settings/images`, então 403 com `code = OWNER_REQUIRED` no envelope de erro e nada muda no banco (perfil, portfólio, serviços/horários, tema e imagens iguais; nenhuma linha em `images`).
- AC2: Dado a dona (`UserRole::Owner`), quando chama as mesmas cinco rotas com corpo válido, então segue 200 (201 na imagem, conforme hoje) e grava.
- AC3: Dado um barbeiro da equipe, quando chama `GET /api/settings`, então segue 200 (leitura intacta; o app do barbeiro usa).
- AC4: Dado um barbeiro da equipe, quando chama `POST /api/tenant/onboarding/complete`, então 403 `OWNER_REQUIRED` e `tenants.onboarded_at` continua `null`.
- AC5: Dado a dona, quando chama `POST /api/tenant/onboarding/complete`, então 201 (resposta atual da rota; redação corrigida em 08/12 pela revisão) e `onboarded: true`.
- AC6: Dado o código novo, quando o `ArchitectureTest` roda, então passa (Settings e Tenant não importam Team, Finance nem Identity).
- AC7: Dado sem sessão, quando chama as rotas de escrita acima, então 401 (comportamento atual, provado por `SettingsOwnerOnlyTest::test_write_routes_require_a_session` e `OnboardingOwnerOnlyTest::test_onboarding_requires_a_session`; `SettingsEditorTest.php:202` só cobre o GET).

**O que fazer**
1. Settings: criar `Settings/Exceptions/OwnerRequiredException.php` (mensagem em inglês neutra, ex.: "Only the account owner can change this."; `getErrorCode()` = `OWNER_REQUIRED`, `getHttpStatus()` = 403) e `Settings/Support/AssertOwner.php` (molde `Finance/Support/AssertOwner.php:13-21`).
2. Settings: `AssertOwner::handle();` como PRIMEIRA instrução de `handle` em `UpdateProfileSettings.php:39` (antes do geocoding e do cache), `UpdatePortfolioSettings.php:30`, `UpdateScheduleSettings.php:34`, `UpdateThemeSettings.php:22` e `UploadImage.php:22` (antes de gravar arquivo). Controller (`SettingsController.php:31-54`) e rotas (`Settings/Routes/api.php:13-17`) não mudam.
3. Tenant: criar `Tenant/Exceptions/OwnerRequiredException.php` e `Tenant/Support/AssertOwner.php` iguais, e chamar na primeira instrução de `CompleteOnboarding::handle` (`Tenant/Actions/CompleteOnboarding.php:17`). Controller (`TenantController.php:18-21`) e rota (`Tenant/Routes/api.php:10`) não mudam.
4. Testes novos (abaixo). Se algum teste existente falhar por role, parar e relatar (não editar teste existente).

**Arquivos que pode tocar** (caminhos sob `/home/user/linkcut/backend/src/Domain/`)
- `Settings/Exceptions/OwnerRequiredException.php` (novo), `Settings/Support/AssertOwner.php` (novo)
- `Settings/Actions/UpdateProfileSettings.php`, `UpdatePortfolioSettings.php`, `UpdateScheduleSettings.php`, `UpdateThemeSettings.php`, `UploadImage.php`
- `Tenant/Exceptions/OwnerRequiredException.php` (novo), `Tenant/Support/AssertOwner.php` (novo), `Tenant/Actions/CompleteOnboarding.php`
- `Settings/Tests/Feature/SettingsOwnerOnlyTest.php` (novo), `Tenant/Tests/Feature/OnboardingOwnerOnlyTest.php` (novo)

**Não tocar**
- `backend/tests/Feature/ArchitectureTest.php` (nunca desligar); controllers e `Routes/api.php` de Settings e Tenant; `Finance/**`; `Team/**`; `Orchestrator/**`; `Settings/Actions/Show*.php` e leituras públicas (`PublicPageController`, `ShareCardController`); testes existentes; `frontend/**`; migrations; `backend/bootstrap/app.php`; qualquer `.env*`.
- `Settings` e `Tenant` não ganham `use Domain\Team`, `Domain\Finance`, `Domain\Identity` nem `Domain\Orchestrator`.

**Testes exigidos** (PHPUnit, AAA, `RefreshDatabase`, `ScheduleFixtures` + `SettingsPayloads` para corpos válidos, `Storage::fake(Image::DISK)` no de imagem; `Passport::actingAs`; ao alternar de usuário no mesmo teste, `actingAsOwner` para reaplicar `forgetGuards`)
- `SettingsOwnerOnlyTest::test_barber_cannot_write_any_settings_tab_and_nothing_changes` (AC1; data provider com as 5 chamadas: profile, portfolio, schedule, theme, images; antes e depois compara perfil/tema/serviços/`images` count e afirma `assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED')`)
- `SettingsOwnerOnlyTest::test_owner_still_writes_every_settings_tab` (AC2; mesma lista, dona, sucesso e dado gravado)
- `SettingsOwnerOnlyTest::test_barber_still_reads_the_settings` (AC3)
- `OnboardingOwnerOnlyTest::test_barber_cannot_complete_the_onboarding` (AC4; tenant com `onboarded_at = null`; barbeiro → 403 e continua `null`)
- `OnboardingOwnerOnlyTest::test_owner_completes_the_onboarding` (AC5)
- Existentes verdes sem edição: `SettingsEditorTest`, `ImageUploadTest`, `AddressTest`, `SignUpTest`, `ArchitectureTest` (AC6).

**Gates:** G1, G2, G5, G6, G9, G10. G3 n.a. (front intocado). G4 n.a. (sem dependência nova). G7 n.a. (sem endpoint novo; nenhuma consulta nova: a checagem usa o usuário já em sessão). G8 n.a. (sem tela; smoke na T4). G6: AC1 e AC4 provam o 403 com banco inalterado; nenhum dado novo por tenant (n.a. isolamento além do já coberto em `SettingsEditorTest.php:212`).

**Pronto quando**
- `vendor/bin/pint --test` limpo; `php artisan test src/Domain/Settings/Tests/Feature/SettingsOwnerOnlyTest.php` e `.../Tenant/Tests/Feature/OnboardingOwnerOnlyTest.php` verdes; `--filter=SettingsEditorTest`, `--filter=ImageUploadTest`, `--filter=ArchitectureTest` verdes; `php artisan test` completo verde.
- `git diff --stat` só com os arquivos acima.

---

## T2 — Produtos, avaliações e despesas só da dona · ✅ (08/12, `b64fa93`) · 1 dia · depois da T1
**ACs literais que entrega**
- AC8: Dado um barbeiro da equipe com corpo válido, quando chama `POST /api/products`, `PUT /api/products/{id}`, `PUT /api/products/order` ou `DELETE /api/products/{id}`, então 403 `OWNER_REQUIRED` e a lista de produtos (nomes, ordem, ativos, contagem) continua igual no banco.
- AC9: Dado a dona, quando chama as quatro rotas de produto, então segue 201/200/200/204 e grava (comportamento atual).
- AC10: Dado um barbeiro da equipe e `GET /api/products`, então segue 200 (leitura intacta; decisão só trava escrita).
- AC11: Dado um barbeiro da equipe, quando chama `POST /api/reviews/{review}/hide` ou `PUT /api/reviews/featured`, então 403 `OWNER_REQUIRED`; `hidden_at` e `featured_position` continuam como estavam.
- AC12: Dado a dona, quando chama `hide` e `featured`, então 200 e grava; e `GET /api/reviews` segue 200 para o barbeiro.
- AC13: Dado um barbeiro da equipe, quando chama `GET /api/finance/expenses`, então 403 `OWNER_REQUIRED` e o corpo é só o envelope de erro (nenhum valor de despesa).
- AC14: Dado um barbeiro da equipe, quando chama `POST /api/finance/fixed-expenses`, `PUT/DELETE /api/finance/fixed-expenses/{id}`, `POST /api/finance/fixed-expenses/{id}/restore` e as quatro rotas equivalentes de `one-off-expenses`, então 403 `OWNER_REQUIRED` e as tabelas `fixed_expenses` e `one_off_expenses` (linhas, valores e `deleted_at`) ficam inalteradas.
- AC15: Dado a dona, quando chama as nove rotas de despesa, então segue 200/201/204 como hoje (`ExpensesTest` existente verde sem edição).
- AC16: Dado o código novo, quando o `ArchitectureTest` roda, então passa.
- AC17: Dado um barbeiro da equipe, quando chama `GET /api/finance/history` ou `GET /api/finance/month-to-date`, então o comportamento atual continua (não mudam nesta tarefa; a redação de valores é do `RedactMoneyForStaff`).

**O que fazer**
1. Finance: `AssertOwner::handle();` (já importado de `Domain\Finance\Support\AssertOwner`) como primeira instrução de `handle` em: `ListExpenses.php:19`, `CreateFixedExpense.php:14`, `UpdateFixedExpense.php:17`, `DeleteFixedExpense.php:15`, `RestoreFixedExpense.php:16`, `CreateOneOffExpense.php:16`, `UpdateOneOffExpense.php:18`, `DeleteOneOffExpense.php:15`, `RestoreOneOffExpense.php:16`. Nenhum arquivo novo em Finance; a mensagem da exceção ("manage commissions", `Finance/Exceptions/OwnerRequiredException.php:13`) não muda (o front usa o `code`).
2. Orchestrator/Catalog: bloco inline (molde `UpdateTeamStaffActive.php:22-26`) como primeira instrução em `CreateCatalogProduct.php:28`, `UpdateCatalogProduct.php:29`, `DeleteCatalogProduct.php:19`, `ReorderCatalogProducts.php:23`.
3. Orchestrator/Review: o mesmo bloco em `HideBarberReview.php:20` e `FeatureBarberReviews.php:24`.
4. Testes novos (abaixo). Não mover rotas nem controllers.

**Arquivos que pode tocar** (sob `/home/user/linkcut/backend/src/Domain/`)
- `Finance/Actions/{ListExpenses,CreateFixedExpense,UpdateFixedExpense,DeleteFixedExpense,RestoreFixedExpense,CreateOneOffExpense,UpdateOneOffExpense,DeleteOneOffExpense,RestoreOneOffExpense}.php`
- `Orchestrator/Catalog/Actions/{CreateCatalogProduct,UpdateCatalogProduct,DeleteCatalogProduct,ReorderCatalogProducts}.php`
- `Orchestrator/Review/Actions/{HideBarberReview,FeatureBarberReviews}.php`
- `Orchestrator/Catalog/Tests/Feature/ProductsOwnerOnlyTest.php` (novo), `Orchestrator/Review/Tests/Feature/ReviewsOwnerOnlyTest.php` (novo), `Finance/Tests/Feature/ExpensesOwnerOnlyTest.php` (novo)

**Não tocar**
- `ArchitectureTest.php`; `Finance/Support/AssertOwner.php`, `Finance/Exceptions/**`; as Actions de comissão (já travadas); `Domain/Catalog/**` e `Domain/Review/**` de produção (domínios; a checagem fica no Orchestrator); controllers e rotas; `RedactMoneyForStaff.php`; `Settings/**`; `Tenant/**`; testes existentes; `frontend/**`; migrations; `.env*`.
- `Finance` não ganha `use Domain\Identity`/`Team`; `Catalog` e `Review` (domínios) não mudam.

**Testes exigidos** (PHPUnit, AAA, `RefreshDatabase`, `ScheduleFixtures`; `Storage::fake(Image::DISK)` quando preciso; molde `CatalogTest.php:22-36`)
- `ProductsOwnerOnlyTest::test_barber_cannot_write_products_and_nothing_changes` (AC8; provider: store, update, order, destroy sobre produto criado pela dona)
- `ProductsOwnerOnlyTest::test_owner_still_manages_products_and_barber_still_lists` (AC9, AC10)
- `ReviewsOwnerOnlyTest::test_barber_cannot_hide_or_feature_reviews` (AC11; cria avaliações como em `ReviewsTest.php:32-60`, confere `hidden_at`/`featured_position` no banco)
- `ReviewsOwnerOnlyTest::test_owner_hides_and_features_and_barber_still_lists` (AC12)
- `ExpensesOwnerOnlyTest::test_barber_cannot_list_the_expenses` (AC13; dona cadastra uma despesa antes; barbeiro → 403, `assertJsonMissingPath` dos valores)
- `ExpensesOwnerOnlyTest::test_barber_cannot_write_any_expense_and_nothing_changes` (AC14; provider com as 8 rotas de escrita; compara linhas, valores e `deleted_at` antes e depois, incluindo despesa removida para `restore`)
- `ExpensesOwnerOnlyTest::test_owner_keeps_full_access_to_the_expenses` (AC15; um ciclo curto; o completo já está em `ExpensesTest.php:22-60`)
- Existentes verdes sem edição: `CatalogTest`, `ReviewsTest`, `ExpensesTest`, `MonthToDateTest`, `CommissionRulesTest`, `ArchitectureTest` (AC16, AC17).

**Gates:** G1, G2, G5, G6, G9, G10. G3 n.a. (front intocado). G4 n.a. G7 n.a. (sem endpoint novo; zero consulta extra). G8 n.a. (smoke na T4). Esforço: 15 Actions com a mesma linha + 3 arquivos de teste; se passar de 1 dia, parar após os testes de despesas e abrir T2b com produtos e avaliações.

**Pronto quando**
- `vendor/bin/pint --test` limpo; os 3 arquivos novos de teste verdes (por caminho); `--filter=CatalogTest`, `--filter=ReviewsTest`, `--filter=ExpensesTest`, `--filter=ArchitectureTest` verdes; `php artisan test` completo verde.
- `git diff --stat` só com os arquivos acima.

---

## T3 — App: sem Despesas e só "Segurança" em Configurações para o barbeiro · ✅ (08/12, `6aa678b`) · 0,5 dia · depois da T2
**ACs literais que entrega**
- AC18: Dado um barbeiro da equipe (`role: 'barber'`), quando abre `/painel/despesas` (digitando o endereço), então o guarda de rota o leva a `/painel` (mesmo caminho de `/painel/unidades/nova`, `auth.guard.ts:47-48`).
- AC19: Dado a dona, quando abre `/painel/despesas`, então a tela abre.
- AC20: Dado um barbeiro da equipe com permissão `see_prices` no painel, então o cartão "Despesas" do painel aparece SEM link para `/painel/despesas` (só o valor); para a dona, o cartão continua um link para `/painel/despesas` (`DashboardView.test.ts:265-275` verde). [PERGUNTA Q2 no `00-status.md`]
- AC21: Dado um barbeiro da equipe, quando abre `/painel/configuracoes` (com ou sem `?aba=`), então só existe a aba "Segurança" e ela fica ativa; `?aba=link`, `?aba=produtos` e qualquer outro valor caem em "Segurança".
- AC22: Dado a dona, quando abre `/painel/configuracoes`, então as sete abas continuam e a ativa segue o `?aba=` (testes existentes de `SettingsView.test.ts` verdes sem edição).
- AC23: Dado um barbeiro da equipe sem endereço da barbearia cadastrado, então o aviso "endereço da barbearia" do painel (`DashboardView.vue:224-231`) não aparece para ele (o link levaria a uma aba que ele não vê); para a dona continua. [PERGUNTA Q2]
- AC24: Dado qualquer texto novo, então está em `pt-BR.ts` (previsto: nenhum texto novo; a aba "Segurança" e os rótulos já existem, `pt-BR.ts:484`).

**O que fazer**
1. `frontend/src/router.ts:69-73`: acrescentar `requiresOwner: true` ao `meta` da rota `expenses` (o guarda já trata, `auth.guard.ts:47-48`).
2. `DashboardView.vue:256-262`: trocar o `RouterLink` do cartão de despesas por link só quando `isOwner` (`:47`); para barbeiro, só o `MetricCard`. `DashboardView.vue:224-231`: `v-if="isMissingAddress && isOwner"` (a computed é `:65`).
3. `frontend/src/Domain/Settings/SettingsView.vue`: calcular as abas permitidas (`role === 'owner'` ⇒ todas; senão `[SettingsTab.Security]`) usando `useAuthStore` (padrão `CommissionView.vue:24`); `tabs` (`:49-55`) lista só as permitidas; `activeTab` (`:43-46`) devolve `Security` quando o valor da URL não está nas permitidas (e o setter respeita a lista). Manter `store.ensureLoaded()` (`:103`): `GET settings` segue permitido.
4. Testes vitest (abaixo). O guarda do onboarding (`auth.guard.ts:41-45`) não muda [PERGUNTA Q3].

**Arquivos que pode tocar** (sob `/home/user/linkcut/frontend/src/`)
- `router.ts`
- `Dashboard/DashboardView.vue`
- `Domain/Settings/SettingsView.vue`
- `Domain/Identity/__tests__/auth.guard.test.ts`, `Dashboard/__tests__/DashboardView.test.ts`, `Domain/Settings/__tests__/SettingsView.test.ts` (só acrescentar testes novos; não alterar os existentes)
- `i18n/pt-BR.ts` (só se o implementador achar texto novo indispensável; previsto: nenhum)

**Não tocar**
- `backend/**`; `Domain/Identity/auth.guard.ts` (já cobre `requiresOwner`); `components/ui/**` (reaproveitar `BaseTabs`); `SecuritySettingsTab.vue`; as outras abas; `Domain/Finance/Expenses/**`; testes existentes (nenhuma asserção alterada); `package.json`; `.env*`.

**Testes exigidos** (vitest + Testing Library, AAA; molde `auth.guard.test.ts:97-120` e `SettingsView.test.ts:12-37`, com `role: 'barber'`)
- `auth.guard.test.ts › sends a barber away from the expenses screen and lets the owner in` (AC18, AC19)
- `DashboardView.test.ts › the expenses card links to the expenses screen only for the owner` (AC20; barbeiro com `see_prices`: sem `href`; dona: `href="/painel/despesas"`; conferir como `DashboardTeam.test.ts:54` monta o papel)
- `DashboardView.test.ts › the missing-address notice is for the owner only` (AC23)
- `SettingsView.test.ts › a team barber sees only the Segurança tab, whatever ?aba= says` (AC21; `?aba=link` e `?aba=produtos`)
- `SettingsView.test.ts › the owner keeps the seven tabs` (AC22)
- Existentes verdes sem edição: todo `SettingsView.test.ts`, `DashboardView.test.ts`, `auth.guard.test.ts`, `ExpensesView.test.ts`.

**Gates:** G1 n.a. (sem PHP). G2 n.a. (backend intocado; rodar `php artisan test` só como sanidade). G3 (typecheck, vitest completo, build), G5, G6 (grep por string solta nos `.vue` do diff: nenhuma), G9, G10. G4 n.a. G7 n.a. G8: n.a. na rotina, com roteiro de smoke na T4 (dono).

**Pronto quando**
- `npm run typecheck`, `npx vitest run` completo e `VITE_API_URL=/api npm run build` verdes.
- `git diff --stat` só com os arquivos acima.

---

## T4 — Fechamento: regressão completa, registros e roteiro de smoke · ✅ (08/12, registros) · 0,25 dia · por último (só testes e registros)
**ACs literais que entrega**
- AC25: Dado T1-T3 na `main`, quando roda a suíte completa do backend e do front, então tudo verde (`php artisan test`, `vendor/bin/pint --test`, `ArchitectureTest`, `npm run typecheck`, `npx vitest run`, `npm run build`).
- AC26: Dado a decisão 0008, quando fecha, então a pergunta 1 da 0001 (execução 8) está anotada como respondida pela 0008 (seção 7 da 0008 e nota em `docs/decisoes/0001-filiais-e-equipe.md` só na seção 7 dela, sem tocar nas seções 1-6).
- AC27: Dado o módulo, quando fecha, então `09-relatorio.md`, `00-status.md`, painel `docs/planos/README.md`, `docs/decisoes/README.md`, `docs/proximos-passos.md` e `docs/planos/_registros/feitos.md` refletem 0008 aplicada, e o roteiro de smoke (G8) está anotado para o dono.
- AC28 (lacuna de teste, se faltar): Dado um barbeiro da equipe, quando o teste de contrato lista as rotas de escrita da seção 2 da decisão, então todas devolvem 403 `OWNER_REQUIRED` em um único teste de visão geral. Só se T1 e T2 não já cobrirem cada rota (provider); se cobrirem, AC28 = n.a. com a justificativa.

**O que fazer**
1. Rodar as suítes e registrar a saída em `06-gates-tarefa-4.md`.
2. Se AC28 for necessário, um teste de visão geral em `backend/src/Domain/Orchestrator/StaffAgenda/Tests/Feature/` não se aplica (é outro módulo): usar `backend/tests/Feature/OwnerOnlyRoutesTest.php` (novo, `tests/Feature` é suíte do phpunit, `phpunit.xml:12`), sem alterar produção.
3. Seção 7 da decisão 0008 e demais registros (quem escreve: o orquestrador, Fase 6; o implementador só o teste).
4. Smoke G8 fica anotado para o dono (roteiro no `00-status.md`).

**Arquivos que pode tocar**
- `/home/user/linkcut/backend/tests/Feature/OwnerOnlyRoutesTest.php` (novo, só se AC28)
- Registros (orquestrador): `docs/planos/telas-da-dona/*`, `docs/decisoes/0008-...md` (só seção 7), `docs/decisoes/0001-filiais-e-equipe.md` (só seção 7), `docs/decisoes/README.md`, `docs/planos/README.md`, `docs/proximos-passos.md`, `docs/planos/_registros/feitos.md`.

**Não tocar**
- Todo código de produção (se um teste da T4 falhar por bug de T1-T3, parar e abrir tarefa de correção); `ArchitectureTest.php`; seções 1-6 de qualquer decisão; `.env*`.

**Testes exigidos**
- Regressão completa (AC25). `OwnerOnlyRoutesTest::test_a_team_barber_gets_403_on_every_write_route_of_decision_0008` se AC28 aplicar (provider com as rotas das seções 3 e 2 da decisão: 5 de settings, 4 de produtos, 2 de avaliações, 8 de despesas + `GET finance/expenses`, 1 de onboarding).

**Gates:** G1, G2, G3, G5, G9, G10. G4 n.a. G7 n.a. G8: n.a. na rotina; roteiro anotado para o dono (abaixo e no `00-status.md`).

**Roteiro de smoke G8 (dono, navegador, celular 375 px e desktop; logins do `make seed`)**
1. `barbeiro@cortefino.app`: no painel, o cartão "Despesas" (se aparecer) não é link; digitar `/painel/despesas` volta para `/painel`.
2. Ainda como barbeiro: abrir "Configurações" (engrenagem): só a aba "Segurança"; `?aba=link` e `?aba=produtos` caem em "Segurança"; trocar senha/dados da conta segue funcionando; não aparece "Seus dados" (já é só da dona).
3. `dona@cortefino.app`: "Configurações" mostra as sete abas; salvar a página (Link), um horário, o tema e um produto funciona; destacar uma avaliação funciona; cadastrar, editar, excluir e restaurar uma despesa em `/painel/despesas` funciona.
4. Anotar o que a tela mostra se algum 403 aparecer (o tratamento do 403 na tela é Fora do MVP).

**Pronto quando**
- AC25-AC27 atendidos; `09-relatorio.md` escrito; decisão 0008 `Aplicado` (seção 7 preenchida); `00-status.md` com tudo ✅.
