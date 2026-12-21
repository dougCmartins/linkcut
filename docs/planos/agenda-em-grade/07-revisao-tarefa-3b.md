# Revisão independente: T3b (`GET schedule/grid` para o barbeiro)

Data: 21/12/2026. Escopo: G5, G6, G10, com atenção a dado pessoal, permissão e falha fechada.
Base: `03-tarefas.md` (seção T3b e R1-R17), `02-spec.md` seção 5, `CLAUDE.md`, `.cursor/rules/`.
Siglas: `Show` = `backend/src/Domain/Orchestrator/AgendaGrid/Actions/ShowAgendaGrid.php`; `Test` = `backend/src/Domain/Orchestrator/AgendaGrid/Tests/Feature/AgendaGridTest.php`; `B/` = `backend/src/Domain/`.

Gates recebidos: G1 passou; G2 "OK (884 tests, 4390 assertions)"; G7 barbeiro 13 consultas, dona 7.
Rodado nesta revisão: `phpunit --filter='AgendaGridTest|test_agenda_grid|ArchitectureTest'` = OK (33 tests, 156 assertions). Não rodei a suíte completa, não fiz mutação e não medi de novo os números 13 e 7 (o teste prova que a contagem é constante, não o valor).

## ACs

| AC | Status | Prova |
|---|---|---|
| AC5: sem `see_unit_agenda`, só a própria coluna, mesmo sem atendimento | ✅ | `AgendaGridTest › test_barber_without_unit_agenda_permission_gets_only_own_column` (`Test:415`): com e sem atendimento próprio; nome de cliente e nota de colega ausentes do corpo; colega desativado com atendimento também fica fora |
| AC6: com a chave, todas as colunas e contato só nos próprios | ✅ | `AgendaGridTest › test_barber_with_unit_agenda_permission_sees_all_columns_but_not_colleagues_contacts` (`Test:443`): 3 colunas; telefones dos colegas ausentes do corpo inteiro |
| AC7 (barbeiro): nada de outra unidade | ✅ | `AgendaGridTest › test_barber_never_gets_another_tenant_data` (`Test:576`): outra barbearia e filial da mesma organização; barbeiro, atendimento e bloqueio |
| AC11 (barbeiro): consultas iguais com 1 e 5 barbeiros | ✅ | `QueryBudgetTest › test_agenda_grid_query_count_is_constant_for_a_barber` (`backend/tests/Feature/QueryBudgetTest.php:386`) |
| AC16b: `can_block` e `can_cancel` por papel, chave e status | ✅ | `AgendaGridTest › test_can_block_follows_owner_and_manage_own_blocks` (`Test:467`) e `› test_can_cancel_follows_role_and_status` (`Test:489`; 4 status em 2 colunas, dona e barbeiro). Ver M1 |
| AC16c: `client_whatsapp` onde o usuário pode ver | ✅ | `AgendaGridTest › test_whatsapp_only_where_the_user_may_see_it` (`Test:520`): dona, barbeiro com e sem a chave |
| AC-T3f: sem registro na unidade = `columns: []` e nenhuma leitura de agendamento | ✅ | `AgendaGridTest › test_barber_without_staff_in_the_unit_gets_nothing` (`Test:612`, 2 casos): corpo exato e `DB::listen` sem `booking_requests` |
| AC-T3g (parte do bloqueio): a flag bate com a rota | ✅ | `AgendaGridTest › test_flags_match_what_the_write_routes_accept` (`Test:645`): matriz 3 usuários x 3 colunas, 201 ou 403 na rota real. A parte do cancelar fica para a T4 (ver M2) |
| Herdado M1: desativado só com cancelado ganha coluna | ✅ | `AgendaGridTest › test_staff_not_working_but_booked_gets_a_column` (`Test:351`): 3ª coluna fechada, `can_block = false`, só o cancelado |
| Herdado M2: barbeiro sem escopo não lê `booking_requests` | ✅ | Mesmo teste do AC-T3f (`Test:612`) |

Total: 10 ✅ / 0 ❌. O AC-T3g conta só pela parte do bloqueio, como o próprio AC permite (`03-tarefas.md:186`).

## Pontos pedidos

**Cancelar pela equipe: a rota não existe, confirmado.** Em `schedule/requests/{id}` só há `accept`, `reject` (`B/Orchestrator/AnswerBookingRequest/Routes/api.php`), `complete`, `reopen` e `reassign` (`B/Orchestrator/CompleteAppointment/Routes/api.php`). Os `cancel` existentes são de série (`B/Orchestrator/AppointmentSeries/Routes/api.php:10`), da área do cliente (`B/Orchestrator/ClientAppointments/Routes/api.php:15`) e de transferência de dono. Não há pasta `CancelAppointment`.

**Falha fechada.** `Show:52-58`: quem não é dona e não tem ficha na unidade atual sai antes de qualquer leitura de agendamento (`Show:60`). Cobre usuário nulo, escopo `none()` e ficha não encontrada. O escopo vem de `ResolveAgendaScope`, sem regra paralela. A ficha "própria" sai de `FindStaffByUserInCurrentUnit`, a mesma da rota de bloqueio (`ManageStaffSchedule.php`, `authorizeBlocks`). Quando o escopo não é `none()`, as duas buscas dão a mesma ficha: usam a mesma ordem (`active`, `id`) e `ResolveAgendaScope.php:38` exige a unidade atual.

**Dado pessoal.** Contato, nota, `can_cancel` e `can_block` dependem do mesmo `isTheirs` (`Show:73`, `:121`, `:131`, `:147`, `:152`), também na coluna extra. Nome do cliente e serviço do colega seguem visíveis com `see_unit_agenda`, como a T3b decide (`03-tarefas.md:192`).

**`can_cancel` e a futura T4.** O critério (dona, ou ficha própria na unidade, com status pendente ou confirmado) é o de `B/Orchestrator/StaffAgenda/Actions/AssertCanActOnBooking.php:34-41` somado ao de status. É coerente por leitura; a prova pela rota só existe com a T4.

**R16: coerente e cumprida.** `Show:131`; `AgendaGridTest › test_block_note_only_where_the_user_may_see_it` (`Test:551`). O bloqueio do colega continua aparecendo, sem a nota. O fato citado confere: `authorizeBlocks` responde 403 para colega, com ou sem a chave. Falta uma consequência no texto (M3).

**R17: coerente e cumprida.** `authorizeBlocks` não olha o dia de trabalho, e `Show:121` exige `works_on_day`. A diferença só esconde uma ação, nunca oferece uma que a rota recusaria.

**Consultas repetidas.** A segunda leitura da ficha (`Show:55`) é custo fixo, não N+1, e evitá-la exigiria mudar `ResolveAgendaScope`, que está em "Não tocar". Sem achado.

**Demais itens.** Fronteira: leitura cruzada só no Orchestrator, `ArchitectureTest` verde. Sem rota, contrato, migração, cache, texto de tela ou segredo novos. O diff só toca os três arquivos da tarefa e `03-tarefas.md`.

## Achados

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| M1 | MENOR | `backend/src/Domain/Orchestrator/AgendaGrid/Tests/Feature/AgendaGridTest.php:467` e `:645` | Todo teste com `manage_own_blocks` ligada usa também `seeUnitAgenda: true`. O barbeiro que bloqueia a própria coluna sem ver a unidade (escopo `ofStaff`) não tem teste de `can_block = true`. O código está certo por leitura (`Show:73-74`, `:121`). | Um caso com `barberStaff($owner)` + `grantOwnBlocks`, esperando uma coluna com `can_block = true` e 201 na rota. Regra: AC16b não condiciona `can_block` a `see_unit_agenda`; código crítico tem teste (`CLAUDE.md`, item 4). |
| M2 | MENOR | `docs/planos/agenda-em-grade/03-tarefas.md:199-222` | A metade "cancelar" do AC-T3g foi adiada para a T4, mas a seção da T4 não a cita entre os ACs nem entre os arquivos (`AgendaGridTest.php`). Só a T3b (`:186`) e um comentário no teste (`Test`, acima de `:645`) lembram dela. | Copiar o AC para a T4: `can_cancel = true` responde 200, `false` não responde 200, estendendo `test_flags_match_what_the_write_routes_accept`. Regra: AC-T3g, "cobrir na T4". |
| M3 | MENOR | `docs/planos/agenda-em-grade/03-tarefas.md:54` | A R16 usa como fato o 403 de `GET team/staff/{id}/blocks` para colega, mas essa rota também responde 403 ao barbeiro sem `manage_own_blocks` na própria ficha (`authorizeBlocks`, `ManageStaffSchedule.php:154-174`). Na grade ele passa a ler a própria nota, inclusive uma escrita pela dona (`Show:131`). | Registrar essa consequência na R16, para o dono confirmar ou restringir. O código cumpre a R16 como escrita; não é exposição a terceiros. Regra: decisão da rotina é revisável e precisa dizer o que muda (`03-tarefas.md:37`). |

CRITICAL 0, IMPORTANTE 0, MENOR 3.

## Veredito

**APROVADA.** Os ACs da tarefa estão provados por comportamento observável, e não encontrei vazamento de contato, nota ou dado de outra unidade. M2 deve entrar no plano antes de a T4 começar; M1 e M3 não bloqueiam.
