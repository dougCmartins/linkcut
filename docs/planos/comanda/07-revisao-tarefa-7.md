# Revisão independente: 0012 T7 (API, permissões e lista)

Data: 29/12, com o ciclo 1 de correção. Gates G5, G6 e G10, sem participação na implementação. Base: `03-tarefas.md` (T7), `02-spec.md`, ADR 0004, ADR 0001, `.cursor/rules/`, mudança não commitada na árvore de trabalho.

## Veredito: **APROVADA**

CRITICAL 0, IMPORTANTE 0, MENOR 5 em aberto (M1, M3, M4, M6 e M7); nenhum bloqueia a T7. A primeira passada deu CORRIGIR por I1. I1, M2 e M5 estão resolvidos. M7 é novo e deve ser corrigido antes de o dono rodar o roteiro.

| Gate | Resultado | Motivo |
|---|---|---|
| G5 | ✅ | 6 de 6 ACs e as notas obrigatórias têm teste que prova o comportamento |
| G6 | ✅ | O teste de isolamento do `itemId` agora existe (I1) |
| G10 | ✅ | Escopo e padrão respeitados; só achados MENOR |

Não executei testes. Usei as saídas recebidas: no ciclo 1, pint passou e `OK (1185 tests, 6155 assertions)`; no ciclo 0, `composer audit` sem avisos e `08-performance-tarefa-7.md`. As afirmações sobre o que cada teste pegaria vêm da leitura. Nada foi conferido em MySQL.

`B/` = `backend/src/Domain/`. `TabPermissionTest`, `TabApiIsolationTest`, `ReopenThroughTabTest`, `CompleteThroughTabTest` e `CloseTabConcurrencyTest` ficam em `B/Orchestrator/Tab/Tests/Feature/`. As linhas são as do ciclo 1.

## Ciclo 1

| # | Resultado | Conferência |
|---|---|---|
| I1 | ✅ Resolvido | `TabPermissionTest.php:80`: o barbeiro pede `DELETE /{própria}/items/{item do colega}`, recebe 404 `TAB_ITEM_NOT_FOUND` (:94) e os dois itens ficam (:95). `TabApiIsolationTest.php:70`: o mesmo com item de outro tenant (:82), intacto (:83). |
| M2 | ✅ Resolvido | `TabPermissionTest.php:98`: 11 campos de valor da comanda, do item e do pagamento saem nulos para o barbeiro (:115-122), e a dona vê 5000 (:113). Cobre só `GET {id}`; as outras rotas passam pelo mesmo middleware. |
| M5 | ✅ Resolvido | `TabController.php:43-50` devolve 201 ao criar e 200 quando a comanda já existia, com teste (`TabPermissionTest.php:221-222`) e o mesmo corpo nas duas vezes (:223). |

**O que os testes do I1 pegam.** Sem o filtro `where('tab_id', ...)` de `B/Sales/Actions/DeleteTabItem.php:25`, o teste do colega falha: o item seria achado e apagado. O de outro tenant continuaria passando, porque o `TenantScope` ainda barra. Ele só falha se as duas proteções caírem, e isso é esperado.

**M5, padrão e regressão.** `OpenedTabData` segue o desenho de `ClosedTabData`, e o corpo da resposta continua sendo o `TabData`, sem envelope. A busca da comanda ocorre depois da trava do agendamento (`OpenTabFromAgenda.php:35,41`), então dois toques não criam duas. Ao criar, a busca se repete dentro do `OpenTabForBooking`: uma consulta a mais, sem importância. A mudança de retorno quebrou o roteiro (M7).

## ACs

| AC | Teste | O que prova | |
|---|---|---|---|
| AC28 | `TabPermissionTest` › `test_team_barber_sees_only_own_booking_tabs` (:35), `test_walk_in_is_owner_only` (:125) | A dona vê as três comandas; o barbeiro vê, soma, remove e fecha só a própria. Na do colega, 404 `TAB_NOT_FOUND` em quatro rotas, sem mudança. Venda avulsa: 403 `OWNER_REQUIRED` em cinco rotas. | ✅ |
| AC29 | `backend/tests/Feature/QueryBudgetTest.php` › `test_open_tabs_list_takes_the_same_queries_whatever_the_count` (:543) | Mesma contagem com 1 e 30 comandas, como dona e como barbeiro, com item e pagamento em cada uma. | ✅ |
| AC30 | `ReopenThroughTabTest` › `test_walk_in_tab_reopens` (:236), `test_walk_in_in_closed_period_is_refused` (:273) | A receita some e a comanda volta a `open` com os itens; com período fechado, 409 `COMMISSION_PERIOD_CLOSED` e nada muda. | ✅ |
| AC13 (API) | `TabApiIsolationTest` › `test_other_tenant_tab_is_not_found_on_every_endpoint` (:31), `test_other_tenant_item_is_not_removed_through_an_own_tab` (:70) | 404 `TAB_NOT_FOUND` em `show`, `items`, `DELETE items`, `close` e `reopen`, com venda avulsa e comanda de agendamento; linhas do outro tenant intactas. `payments` entra na T7b. | ✅ |
| ACN7 | `TabPermissionTest` › `test_reassigned_booking_tab_follows_the_current_barber` (:154) | Reatribuição pela rota: o antigo recebe lista vazia e 404; o novo vê a comanda, que ainda guarda o `staff_id` antigo. | ✅ |
| ACN8 | `TabPermissionTest` › `test_from_booking_opens_only_confirmed_appointments_of_today` (:178), `test_from_booking_twice_returns_the_same_tab` (:209) | Pendente, concluído, de ontem e de amanhã: 409; alheio: 403 `BOOKING_FORBIDDEN`; 0 comandas criadas. Duas chamadas devolvem a mesma comanda. | ✅ |

**Total: 6 ✅ / 0 ❌.**

## Notas obrigatórias e testes exigidos

| Nota | Teste | |
|---|---|---|
| M6 da T6, travas | `CloseTabConcurrencyTest` › `test_writes_lock_the_tab_first_and_only_closing_locks_the_lines` (:100). Travar os itens no `AddTabItem`, ou ler algo antes da trava, quebra o teste. | ✅ |
| M1 da T4, agendamento antes da comanda | `CloseTabConcurrencyTest` › `test_close_and_reopen_routes_lock_the_appointment_before_the_tab` (:137) | ✅ |
| M3 da T6, serviço extra | `CompleteThroughTabTest` › `test_added_service_needs_the_current_barber_of_the_appointment_to_do_it` (:213) | ✅ |
| Data do fechamento | `TabPermissionTest` › `test_closed_list_uses_the_day_the_sale_was_closed` (:249); `ReopenThroughTabTest` › `test_period_of_a_walk_in_is_checked_on_the_day_it_was_closed` (:291). Os dois usam 22:30 em São Paulo, já o dia seguinte em UTC. | ✅ |
| Fechar duas vezes pela rota | `TabPermissionTest` › `test_closing_twice_by_route_is_idempotent` (:227) | ✅ |
| Barbeiro não reabre pela rota | `ReopenThroughTabTest` › `test_team_barber_cannot_reopen_a_tab_by_route` (:314) | ✅ |
| 401 sem login | `TabApiIsolationTest` › `test_every_route_needs_a_login` (:106), nas oito rotas | ✅ |
| Roteiro MySQL | `08-roteiro-mysql-travas.md` cobre os quatro casos pedidos; ainda não executado, e com uma linha a corrigir (M7) | ✅ |

**Exceção trocada em `CompleteThroughTabTest.php:264`: coerente.** O AC28 pede 404 `TAB_NOT_FOUND` na comanda de outro. O teste continua exigindo duas recusas e itens intactos.

## Achados em aberto

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| M7 | MENOR | `docs/planos/comanda/08-roteiro-mysql-travas.md:76` | Novo no ciclo 1. O comando lê `->id` do retorno de `OpenTabFromAgenda`, que agora é `OpenedTabData` e não tem `id`. O caso 2 do roteiro falha ao preparar as comandas. | Trocar por `->tab->id`, antes de o dono rodar. |
| M1 | MENOR | `B/Orchestrator/Tab/Actions/ListTabs.php:13,38`; `CloseTab.php:15,46`; `ReopenTab.php:19,55` | O orquestrador consulta o model `Tab` direto. `B/Sales/Actions/ListTabs.php:13` e `ShowTab.php:10` ficam sem nenhum chamador. | Ler por Action de `Sales` (`02-backend.md:12`; `arquiteto-software`, seção 1, item 4) e não deixar código sem uso (`08-pitfalls.md:14`). Na T7b, que já abre exceção para `Sales`: levar o filtro por `closed_at` para `Sales\ListTabs` e apagar o que sobrar. |
| M3 | MENOR | `B/Orchestrator/CompleteAppointment/Actions/ReassignAppointment.php:53` | A reatribuição confere só os serviços do agendamento. Um serviço extra já somado à comanda pode ir para um barbeiro que não o faz, e ele recebe a comissão. O arranjo de `CompleteThroughTabTest.php:222-226` chega a esse estado. | Decisão do dono (pergunta 1). Fora do escopo da T7. |
| M4 | MENOR | `B/Orchestrator/Tab/Actions/OpenTabFromAgenda.php:35`; `CloseTab.php:51`; `ReopenTab.php:60` | As rotas novas travam o agendamento e depois gravam. Ao gravar linha com chave estrangeira para `tenants` (`from-booking` e `close`), o MySQL pede trava na unidade; a reatribuição trava a unidade e depois o agendamento (`ReassignBookingRequest.php:32-33`). As duas podem se cruzar, com a transação desfeita e erro para quem perdeu. O `reopen` só apaga e atualiza: risco não verificado. | É o B-0028, já aberto, agora com mais entradas. Citar as rotas no bug e somar o caso "reatribuir com `from-booking` ou `close`" ao roteiro. Por leitura, não reproduzido. |
| M6 | MENOR | `backend/tests/Feature/QueryBudgetTest.php:499` | O teto de 15 é medido só em `CloseTab::handle`. A rota usa `handleForUser`, com 18 consultas (dona) e 23 (barbeiro), sem teste que segure esse número. | Caso novo com o teto da rota, conforme a resposta à pergunta 2. |

## Pontos pedidos

- **Tenant e unidade:** a unidade é o próprio tenant. `ResolveTenant.php:42-46` recusa barbeiro em outra unidade. A lista e o `from-booking` com dado de outro tenant têm teste (`TabApiIsolationTest.php:87`). Não há teste da comanda com duas unidades da mesma marca; o mecanismo geral tem o `UnitIsolationTest`.
- **404 ou 403:** entre tenants é sempre 404. Dentro da unidade, o barbeiro recebe 403 na venda avulsa e 404 na comanda do colega, então consegue saber que uma venda avulsa existe. Segue o D10 e o texto da tarefa; não é achado.
- **Valores sem `see_prices`:** `RedactMoneyForStaff` está no grupo `api` (`backend/bootstrap/app.php:50`) e apaga toda chave terminada em `_in_cents`.
- **Validação:** `status` é obrigatório e a data tem formato fixo, com 422 testado (`TabPermissionTest.php:272`). O `status` obrigatório é coerente com as duas abas da T8.
- **Travas:** `AddTabItem` e `RemoveTabItem` travam só a comanda, como primeira leitura. `close` e `reopen` leem o id do agendamento fora da transação e travam agendamento e depois comanda, como o "Concluir". O vínculo não muda depois de criado, então a leitura antecipada é segura.
- **Fronteiras:** `ArchitectureTest.php:29` permite ao `Orchestrator` importar qualquer domínio, e já há precedente (`BuildBrandReport.php:8-9`). Não fere o teste; fere a preferência por contrato (M1). A tarefa proibia tocar `Sales/*` além de `FindTab`, o que explica a escolha.
- **Teto do ADR 0004:** o ADR (:198) limita o "fechamento de comanda de 20 itens" sem dizer se é a Action ou a requisição. Quem fixou "só a chamada de `CloseTab`" foi `03-tarefas.md:227`. Por essa leitura, 15 está no teto, sem folga para a T13.
- **"Concluir" atual:** `CloseTab::handle` manteve os mesmos passos e `CompleteAppointment.php` não mudou. `ReopenTab` ganhou a recusa de comanda não fechada, que o "Reabrir" da agenda já filtrava (`ReopenAppointment.php:51`).
- **Escopo:** nenhum arquivo de "Não tocar" foi alterado. Em `Sales`, só `FindTab.php`, autorizado pela nota. `CloseTabConcurrencyTest`, `CompleteThroughTabTest`, `TabFixtures`, `OpenedTabData` e o roteiro não estavam na lista de arquivos, mas as notas da tarefa ou esta revisão os justificam.
- **Rota pública, cache, i18n e migration:** a tarefa não tem. A comanda não aparece na página pública.
- **Índice em `closed_at`:** já registrado em `08-performance-tarefa-7.md`; pede migration, fora da T7.

## Perguntas para o dono

1. Se a comanda já tem um serviço extra e o atendimento passa para um barbeiro que não faz esse serviço, a reatribuição deve ser recusada, ou aceita com a comissão indo para o barbeiro novo? (M3)
2. O teto de 15 consultas vale só para o passo de fechar, como está medido, ou para a rota inteira, que hoje usa 18 e 23? (M6)
3. O barbeiro sem permissão de ver preços pode somar itens e fechar a própria comanda sem ver o total. É isso mesmo? A resposta afeta a T9.
