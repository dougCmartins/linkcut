# Revisão independente: 0012 T6 (venda avulsa e itens)

Data: 29/12, com o ciclo 1 de correção. Gates G5, G6 e G10, sem participação na implementação. Base: `03-tarefas.md` (T6), `02-spec.md`, ADR 0004, `.cursor/rules/`.

## Veredito: **APROVADA**

CRITICAL 0, IMPORTANTE 0, MENOR 4 em aberto (M3 a M6); nenhum bloqueia a T6. A primeira passada deu CORRIGIR por I1; I1, M1 e M2 estão resolvidos. M6 é exigência para a T7.

Não executei testes. Li os logs do ciclo 1: pint passou; testes da tarefa, 88 sem falha; suíte inteira, 1152 sem falha (1111 com aviso de `file_get_contents`); `composer audit` sem alerta. As contagens do G7 fora do `QueryBudgetTest` foram informadas, não conferidas.

`B/` = `backend/src/Domain/`. `WalkInTabTest`, `CompleteThroughTabTest` e `CloseTabConcurrencyTest` ficam em `B/Orchestrator/Tab/Tests/Feature/`.

## ACs

| AC | Teste | O que prova | |
|---|---|---|---|
| AC18 | `WalkInTabTest` › `test_walk_in_without_client_uses_a_generic_name` (:52) | Comanda `open` com cliente nulo; receita com "Avulso". | ✅ |
| AC19 | `WalkInTabTest` › `test_product_item_freezes_name_and_price` (:85) | Dois produtos; mudar nome e preço no catálogo não altera os itens. | ✅ |
| AC20 | `WalkInTabTest` › `test_inactive_or_foreign_product_is_refused` (:107) | Inativo e de outro tenant: 404 `PRODUCT_NOT_FOUND`, 0 itens. | ✅ |
| AC21 | `WalkInTabTest` › `test_closing_products_writes_revenue_without_commission` (:148), `test_walk_in_sale_shows_in_history_and_month_to_date` (:179) | 1 receita de 9000 sem agendamento, custo 0, 0 comissões; às 22:30 em São Paulo a data é a local; aparece no histórico e no mês. | ✅ |
| AC22 | `WalkInTabTest` › `test_commission_uses_only_service_items` (:202) | Receita 12000, base 5000, comissão 2500. | ✅ |
| AC23 | `CompleteThroughTabTest` › `test_completion_reuses_the_open_tab_with_products` (:161) | Mesma comanda; receita 8500, base 5000. | ✅ |
| AC27 | `WalkInTabTest` › `test_empty_tab_cannot_close` (:225) | 422 `TAB_EMPTY`; comanda segue aberta, 0 receitas. | ✅ |
| ACN4 | `CompleteThroughTabTest` › `test_reassigned_booking_pays_the_current_barber` (:187) | Antes, `staff_id` da dona; depois, comissão e comanda no barbeiro atual. | ✅ |
| ACN5 | `WalkInTabTest` › `test_walk_in_service_needs_a_barber_who_does_it` (:246), `test_foreign_staff_is_refused` (:275) | Sem profissional, sem o serviço e inativo: 409 `STAFF_SERVICE_UNAVAILABLE`, 0 itens; de outro tenant: 404, 0 comandas. O 409 no lugar do 422 é desvio aceito. | ✅ |
| ACN6 | `WalkInTabTest` › `test_walk_in_commission_shows_in_report_and_csv` (:290) | Dona e barbeiro nas visões completa e final com `tab_id`; CSV com a coluna do agendamento vazia. | ✅ |
| D10 | `WalkInTabTest` › `test_team_barber_cannot_open_a_walk_in` (:321) | 403 `OWNER_REQUIRED`, 0 comandas. | ✅ |

**Total: 11 ✅ / 0 ❌.**

## Desvios autorizados

- **`SealTab` com `staffId` no lugar de `UpdateTabStaff`: adequado.** Um só UPDATE (`B/Sales/Actions/SealTab.php:76-82`), sem importar outro domínio, dentro do teto (`QueryBudgetTest` › `test_closing_the_tab_of_a_reassigned_appointment_stays_within_budget`).
- **409 no ACN5: adequado.** É o status da exceção existente (`B/Team/Exceptions/StaffServiceUnavailableException.php:24`), que o front já conhece (`frontend/src/types/apiErrorCode.ts:53`). O plano se contradiz ao pedir 422 e "mesma exceção".

## Pontos pedidos

- **Outro tenant:** produto, serviço (`WalkInTabTest:127`) e profissional são recusados sem gravar, com teste.
- **Trava:** `AddTabItem.php:49`, `RemoveTabItem.php:31` e `CloseTab.php:38` leem comanda, itens e pagamentos com trava em transação, com teste. `OpenWalkInTab` só insere.
- **Permissão:** barbeiro barrado em venda avulsa (`WalkInTabTest:336`) e em agendamento alheio (`CompleteThroughTabTest` › `test_team_barber_changes_items_only_on_own_appointment`). Vale o `staff_id` atual do agendamento (`AssertCanActOnBooking.php:39`).
- **Paridade:** os casos de `CompleteParityTest` passam no log e o arquivo não mudou. O ramo com agendamento grava os mesmos campos de antes.
- **Troca indevida de `staff_id`:** não achei. Comanda fechada retorna antes do `SealTab` (`CloseTab.php:39-41`); venda avulsa passa nulo e mantém o da comanda (`SealTab.php:35`). `CloseTab` é o único chamador em produção.
- **Dinheiro:** base só com `service_lines` (`RecordTabLedger.php`, `recordCommission`); receita = subtotal menos desconto (`SealTab.php:58`); data e hora do `TenantClock`.
- **Fronteiras e idioma:** `Sales` e `Catalog` não importam outro domínio; `ArchitectureTest` verde no log. Código e exceções em inglês; "Avulso" vem de `backend/lang/pt_BR/sales.php`.
- **Rota pública, cache e migration:** a tarefa não tem.

## Resolvidos no ciclo 1

| # | Sev. | O que era | Conferência |
|---|---|---|---|
| I1 | IMPORTANTE | O "Concluir" lê a comanda sem trava antes do `CloseTab`; em MySQL os itens lidos depois podiam ser os antigos, e a receita divergir deles. | `B/Sales/Actions/FindTab.php:22-30`: com `lock: true`, as três leituras usam `lockForUpdate()`, que devolve o último dado confirmado. Mesma contagem de consultas; `QueryBudgetTest` verde. |
| M1 | MENOR | Nenhum teste provava a trava ao adicionar e remover item. | `CloseTabConcurrencyTest.php:98`: fechar, adicionar e remover leem as três tabelas primeiro, com trava e dentro da transação da Action. Tirar a trava quebra o teste. O teste antigo (:71) manteve os asserts. Prova o pedido da trava, não a espera entre conexões. |
| M2 | MENOR | O teste do ACN5 não conferia o status. | `WalkInTabTest.php:270` afirma o código e o 409. |

## Achados em aberto

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| M3 | MENOR | `B/Orchestrator/Tab/Actions/AddTabItem.php:97-99` | Serviço somado à comanda de agendamento não confere se o barbeiro o faz; só a venda avulsa confere. O teste da trava soma um serviço assim, mas não trata dessa regra. | Decidir antes da T7 se a regra da 0006 vale aqui e cobrir com teste. |
| M4 | MENOR | `frontend/src/Domain/Finance/Commission/commission.api.ts:59`, `CommissionReportPanel.vue:110` | O front tipa `booking_request_id` como número e mostra "Atendimento #{id}"; na venda avulsa ele vem nulo e a linha fica sem número válido. | Aceitar nulo e usar um texto próprio de venda. Registrar na T8 ou T9. |
| M5 | MENOR | `docs/planos/comanda/03-tarefas.md:252`, `:254`, `:257` | O plano ainda cita 422 no ACN5 e `UpdateTabStaff.php`. | Errata no plano. |
| M6 | MENOR | `B/Sales/Actions/FindTab.php:25-30`; `B/Orchestrator/Tab/Actions/AddTabItem.php:49-52` | Risco de deadlock em MySQL, detalhado abaixo. | Exigência da T7, antes de expor as rotas. |

## M6: deadlock em MySQL

**Não bloqueia a T6.** O risco apontado procede pela leitura; não foi reproduzido. `for update` numa comanda sem itens trava o intervalo do índice, essas travas convivem entre si, e a inserção seguinte de cada transação espera a trava da outra. O MySQL desfaz uma delas: erro para quem perdeu, sem dado errado. `AddTabItem` ainda não tem rota.

O "Concluir", que já está em produção, também passa a usar essas travas. Ele insere os itens antes de travar e não insere itens depois, então não vejo o mesmo ciclo se o MySQL usar o índice de `tab_id` (`2026_12_07_100000_create_sales_tables.php:50`, `:63`). Se escolher o de `tenant_id`, dois "Concluir" simultâneos na mesma barbearia poderiam se cruzar, também com transação desfeita. Qual índice ele usa: não verificado.

Exigências para a T7:
1. **Preferir travar itens e pagamentos só no `CloseTab`.** Isso remove a causa em `AddTabItem`. Repetir a transação só reduz o efeito, e só funciona na transação mais externa. O teste `CloseTabConcurrencyTest.php:98` muda junto.
2. **Manter a trava como primeira leitura em `AddTabItem` e `RemoveTabItem`.** `StoreTabItem.php:20` e `DeleteTabItem.php:20` conferem o status sem trava; uma leitura simples antes dela, na mesma transação, permitiria mexer em comanda já fechada. Alternativa: conferir o status na comanda devolvida pelo `FindTab`.
3. **Testar em MySQL com duas conexões:** dois `AddTabItem` em comandas novas; "Concluir" com `AddTabItem`; dois "Concluir" na mesma barbearia. Conferir com `EXPLAIN` o índice das leituras com trava.

A permissão repetida em `AddTabItem.php:61-73` e `RemoveTabItem.php:39-51` é provisória e a T7 já prevê trocá-la por `AssertCanManageTab`. O fechamento de agendamento está no teto de 15 consultas; a T13, que acrescenta a checagem de período, precisa de folga (M1 da revisão da T5).
