# Gates da tarefa 0011 T3 — `POST schedule/appointments` (commit 577663f)

| Gate | Veredito | Evidência |
|---|---|---|
| G1 estilo PHP | ✅ | `vendor/bin/pint --test` passed (rodado de novo depois do ciclo 1) |
| G2 testes backend | ✅ | `vendor/bin/phpunit` (APP_KEY efêmera, APP_LOCALE=pt_BR por variável): OK (701 tests, 3589 assertions); `--filter=CreateAppointmentByStaffTest` OK (37 tests, 159 assertions); `--filter=PublicBooking` OK (49 tests, 212 assertions); `--filter=ArchitectureTest` OK (2 tests); `--filter=QueryBudgetTest` OK (14 tests, 61 assertions) |
| G3 frontend | n.a. | sem arquivo de frontend (`git diff --stat -- frontend` vazio) |
| G4 dependências | n.a. | `composer.json`/`composer.lock` sem mudança |
| G5 ACs | ✅ | AC1-AC20, AC26-AC31 e AC30b em `backend/src/Domain/Orchestrator/CreateAppointment/Tests/Feature/CreateAppointmentByStaffTest.php` (28 ACs ✅ no ciclo 1; AC11 e AC18 estavam ❌ no ciclo 0) |
| G6 isolamento | ✅ | staff e serviço de outro tenant → 404 e nada gravado (`CreateAppointmentByStaffTest.php:306-323`); barbeiro → colega 403; barbeiro sem registro na unidade 403 (falha fechada); recusa não grava `Client` (`:142`, `:183`, `:202`, `:217`); rota atrás de `auth:api` + `tenant` |
| G7 performance | n.a. | rota de escrita, sem lista nova (plano da T3); `QueryBudgetTest` verde; o k6 do público segue pendente desde a T2 |
| G8 smoke | n.a. | sem tela (a tela vem na T7; smoke do corte 1 na T8) |
| G9 escopo | ✅ | 7 arquivos da lista da tarefa + `Exceptions/ServiceNotFoundException.php` (novo no ciclo 1, para o 404 literal do AC11); nada de "Não tocar"; nenhum teste existente editado |
| G10 revisão | ✅ | `07-revisao-tarefa-3.md`: ciclo 0 CORRIGIR (3 IMPORTANTE, 5 MENOR) → ciclo 1 APROVADA (sonnet; 0 IMPORTANTE, 7 MENOR) |

## Ciclo de correção (1 de 2)
1. `Client` global era criado antes da checagem de horário: movido para dentro da transação, depois do lock e do `StaffSlotCheck` (`CreateAppointmentByStaff.php:86-93`). Desvio consciente da ordem da spec seção 5 (passo 5 antes do 6), para cumprir o "nada é gravado" dos AC2/AC3.
2. Serviço de outra unidade dava 422; agora 404 `SERVICE_NOT_FOUND` (`CreateAppointmentByStaff.php:72-77`), como o AC11 literal. Formato inválido de `service_ids` segue 422.
3. `client_id` na resposta (AC18): reclassificado para MENOR pela revisão do ciclo 1 (o AC19 inclui `client_id` no contrato e e-mail novo também devolve id, então o id não revela conta preexistente). Pergunta ao dono no painel.

## Conferências pedidas pela tarefa
- (a) R9: a criação usa a regra da 0006 (`StaffServiceCoverage::filter`, 409 `STAFF_SERVICE_UNAVAILABLE`), como o público (`RequestBooking.php:129-131`). Sem teste dedicado (nenhum AC pede).
- (b) Fila: o executor relatou `BookingEmailNotification` com `ShouldQueue` (`Notification/Notifications/BookingEmailNotification.php:18`) e push por job `afterCommit` (`Notification/Actions/NotifyUsers.php:14`); a revisão não conferiu (não verificado de forma independente).
- (c) Destinatários do push: consulta duplicada em `NotifyStaffOfPanelBooking.php:29-38`, sem editar `RequestBooking.php`.

## MENOR aberto
1. AC13: teste sequencial; o `lockForUpdate` só se prova por leitura (SQLite não emite `for update`).
2. `FindStaffByUser` com dois registros ativos pode recusar o barbeiro (falha fechada; não verificado se o caso existe após `StaffMove`).
3. `fit_in = true` é aceito e ignorado até a T4, sem teste que fixe.
4. E-mail/push depois do commit: falha no despacho daria 500 com o agendamento gravado, igual ao público.
5. Sem teste do 422 de formato de `service_ids`.
6. Serviço desativado também dá 404 (coerente com o AC11).
7. `ListPanelFreeTimes.php:38` segue sem `bookableOn` e sem a cobertura de serviço da 0006: a lista pode oferecer horário que a criação recusa (404/409). Fora da lista de arquivos da T3; pergunta ao dono no painel.
