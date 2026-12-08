# Revisão independente: T2 (telas-da-dona)

Decisão: `docs/decisoes/0008-telas-da-dona-so-para-a-dona.md` · Tarefa: `docs/planos/telas-da-dona/03-tarefas.md:79-122`
Revisor: linkcut-revisor (contexto novo, sem o relatório do executor) · Data: 2026-12-08
Diff revisado: `git diff` (15 Actions, 78 inserções) e 3 arquivos de teste novos não rastreados (`git status --short`). Os caminhos abaixo são relativos a `backend/src/Domain/`, salvo indicação.
Saídas recebidas do orquestrador (não reexecutadas por mim, porque meu Bash não roda testes): G1 `pint --test` exit 0; G2 suíte completa exit 0, 0 failures, 0 errors, 2349 assertions, com `ArchitectureTest` e `QueryBudgetTest` verdes.

## Gates

| Gate | Resultado | Evidência |
|---|---|---|
| G5 ACs cobertos | ✅ | AC8-AC17 provados por teste ou pela suíte recebida (tabela abaixo). |
| G6 Isolamento e segurança | ✅ | A checagem é a 1ª instrução de `handle` nas 15 Actions: `Finance/Actions/ListExpenses.php:22`, `CreateFixedExpense.php:17`, `UpdateFixedExpense.php:20`, `DeleteFixedExpense.php:18`, `RestoreFixedExpense.php:19`, `CreateOneOffExpense.php:19` (antes de `ensureDate`), `UpdateOneOffExpense.php:21` (antes do `find`), `DeleteOneOffExpense.php:18`, `RestoreOneOffExpense.php:19`; `Orchestrator/Catalog/Actions/CreateCatalogProduct.php:34-38`, `UpdateCatalogProduct.php:35-39`, `DeleteCatalogProduct.php:25-29`, `ReorderCatalogProducts.php:29-33`; `Orchestrator/Review/Actions/HideBarberReview.php:26-30`, `FeatureBarberReviews.php:30-34`. Os controllers não têm efeito antes da Action (`Orchestrator/Catalog/Controllers/ProductController.php:27-47`, `Orchestrator/Review/Controllers/BarberReviewsController.php:24-32`, `Finance/Controllers/ExpenseController.php:26-70`). O 403 sai no envelope padrão (`backend/bootstrap/app.php:103-110`). Não há outro caminho de escrita: as Actions de domínio `CreateProduct`/`UpdateProduct`/`DeleteProduct`/`ReorderProducts`/`HideReview`/`UpdateFeaturedReviews` e as 8 Actions de despesa só são chamadas pelas Actions/controllers travados (grep por chamadores fora de `/Tests/`). As leituras `GET /api/products` e `GET /api/reviews` não mudaram (`ProductController.php:22`, `BarberReviewsController.php:19`). O cache público continua invalidado depois da escrita, como antes. Não há rota nova, migração ou texto de UI. |
| G10 Revisão independente | ✅ APROVADA | Não há CRITICAL nem IMPORTANTE. Há 2 achados MENOR, que não bloqueiam. |

## Fronteiras
- Finance não importa Identity nem Team: `Finance/Support/AssertOwner.php:7-8` usa só `Auth` e a própria exceção, e compara o valor do enum com `'owner'` (`:15-19`). `user === null` também dá 403, mas a rota responde 401 antes disso.
- O Orchestrator pode importar qualquer domínio (`backend/tests/Feature/ArchitectureTest.php:29`). As Actions do Orchestrator importam `Identity\Enums\UserRole`, `Identity\Models\User` e `Team\Exceptions\OwnerRequiredException`, no mesmo molde de `Orchestrator/StaffInvite/Actions/UpdateTeamStaffActive.php:7-26`.
- `Domain/Catalog/**` e `Domain/Review/**` de produção não foram tocados (`git status --short`).
- `UserRole` tem só `Owner` e `Barber` (`Identity/Enums/UserRole.php:10,12`), então `!== Owner` cobre todo membro da equipe.

## ACs

| AC | Status | Prova |
|---|---|---|
| AC8 | ✅ | `Orchestrator/Catalog/Tests/Feature/ProductsOwnerOnlyTest.php › test_barber_cannot_write_products_and_nothing_changes` (:72-88; provider store/update/order/destroy :32-40; snapshot da tabela inteira :67-70, `assertSame` :87) |
| AC9 | ✅ | `ProductsOwnerOnlyTest.php › test_owner_still_manages_products_and_barber_still_lists` (:104-124; `assertStatus` 201/200/200/204 :121 e snapshot alterado :122) |
| AC10 | ✅ | O mesmo teste: o barbeiro chama `GET /api/products` e recebe `assertOk` (:117-123) |
| AC11 | ✅ | `Orchestrator/Review/Tests/Feature/ReviewsOwnerOnlyTest.php › test_barber_cannot_hide_or_feature_reviews` (:185-204; snapshot igual, `hidden_at` e `featured_position` null) |
| AC12 | ✅ | `ReviewsOwnerOnlyTest.php › test_owner_hides_and_features_and_barber_still_lists` (:220-240; dona recebe 200 e grava, barbeiro recebe `GET /api/reviews` 200) |
| AC13 | ✅ | `Finance/Tests/Feature/ExpensesOwnerOnlyTest.php › test_barber_cannot_list_the_expenses` (:81-96; 403 `OWNER_REQUIRED`; `assertJsonMissingPath('fixed'/'one_off')` :94 nas chaves reais de `Finance/Data/ExpenseListData.php:20-22`; valor `150000` ausente :95) |
| AC14 | ✅ | `ExpensesOwnerOnlyTest.php › test_barber_cannot_write_any_expense_and_nothing_changes` (:98-114; provider com as 8 rotas :31-44, que inclui restore sobre despesa removida; snapshot `withTrashed` das 2 tabelas :73-79) |
| AC15 | ✅ | `ExpensesOwnerOnlyTest.php › test_owner_keeps_full_access_to_the_expenses` (:130-147; status 201/200/204/201 por rota, lista 200). `ExpensesTest.php` não foi editado (`git status --short`) e está verde (G2 recebido). |
| AC16 | ✅ | Saída G2 recebida: `ArchitectureTest` verde. |
| AC17 | ✅ | O diff não toca as Actions de history nem de month-to-date. `MonthToDateTest`, `HistoryTest` e `Orchestrator/StaffInvite/Tests/Feature/TeamStaffTest.php › test_barber_without_see_prices_gets_null_money_on_finance_api` (:49-77) seguem verdes (G2 recebido). |
| Extra: 401 sem sessão | ✅ nas escritas | `test_write_routes_require_a_session` em `ProductsOwnerOnlyTest.php:90-102`, `ReviewsOwnerOnlyTest.php:206-218` e `ExpensesOwnerOnlyTest.php:116-128` (`UNAUTHENTICATED`). Para o GET de despesas, veja o achado 1. |

Os testes novos seguem AAA (comentários Arrange/Act/Assert em todos), usam `RefreshDatabase` + `ScheduleFixtures` e conferem o banco e a resposta HTTP, não estado interno.

## Achados

1. **MENOR**, `Finance/Tests/Feature/ExpensesOwnerOnlyTest.php:116-128`.
   O que está: o teste de 401 usa só o provider das 8 rotas de escrita, então `GET /api/finance/expenses` sem sessão não tem teste neste arquivo.
   O que deveria: acrescentar um caso `GET /api/finance/expenses` sem sessão → 401 `UNAUTHENTICATED`. O padrão da T1 cobre a sessão em toda rota travada (`07-revisao-tarefa-1.md`, achado 1). Não é AC literal da T2, por isso não bloqueia.

2. **MENOR**, `Team/Exceptions/OwnerRequiredException.php:13` e `Finance/Exceptions/OwnerRequiredException.php:13`.
   O que está: o `message` do envelope diz "manage the team" nas rotas de produto e avaliação e "manage commissions" nas de despesa.
   O que deveria: a tarefa aceita isso de forma explícita (`03-tarefas.md:93`: "o front usa o `code`"). Fica registrado para a T3/T4 confirmar que nenhuma tela mostra o `message` cru. Nenhuma ação na T2.

## Escopo
`git status --short`: só as 15 Actions listadas em "Arquivos que pode tocar" e os 3 testes novos. Nenhum teste existente, controller, rota, migração, `ArchitectureTest`, `AssertOwner` ou `Finance/Exceptions` foi tocado. O código está em inglês.

## Veredito
**APROVADA**
