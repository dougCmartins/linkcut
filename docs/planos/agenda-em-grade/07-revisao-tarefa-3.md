# Revisão independente: T3 (`GET schedule/grid` para a dona)

Data: 21/12/2026. Escopo: G5 (ACs provados), G6 (tenant, fronteiras, i18n, segurança, padrão), G10 (revisão geral).
Base: `03-tarefas.md` seção T3 (linhas 140-171) e R2, R4, R5; `02-spec.md` seção 5; `CLAUDE.md`; `.cursor/rules/`.
Arquivos (`git status --short`: 2 `M` e 1 pasta `??`, todos da tarefa):

- `backend/src/Domain/Orchestrator/AgendaGrid/Actions/ShowAgendaGrid.php`
- `backend/src/Domain/Orchestrator/AgendaGrid/Data/{AgendaGridQueryData,AgendaGridData,AgendaColumnData,AgendaAppointmentData,AgendaBlockData}.php`
- `backend/src/Domain/Orchestrator/AgendaGrid/Controllers/AgendaGridController.php`
- `backend/src/Domain/Orchestrator/AgendaGrid/Routes/api.php`
- `backend/src/Domain/Orchestrator/AgendaGrid/Tests/Feature/AgendaGridTest.php`
- `backend/routes/api.php` (+1 linha, `:17`)
- `backend/tests/Feature/QueryBudgetTest.php` (+1 caso, `:345-384`)

Gates recebidos: G1 pint passou; G2 phpunit completo OK (874 testes, 4328 asserções, com `ArchitectureTest` e `QueryBudgetTest`); filtro da tarefa 21 testes (confere: 16 métodos + 4 casos do provider de data inválida em `AgendaGridTest`, mais 1 em `QueryBudgetTest`); G7: 7 consultas constantes. Não rodei testes: esta revisão só tem permissão de leitura.

## ACs

| AC | Status | Prova |
|---|---|---|
| AC1: 2 colunas (ativos), campos da coluna, `date` | ✅ | `AgendaGridTest › test_owner_gets_one_column_per_active_staff` (`:47-69`; dona + Bruno, inativo fora, `assertJsonStructure` com os 10 campos, `date`) |
| AC2: sem `date` = hoje da unidade (`TenantClock`) | ✅ | `AgendaGridTest › test_missing_date_defaults_to_the_unit_today` (`:71-86`; 20:00 UTC de segunda = 09:00 de terça em Auckland; `date = 2026-10-20` e o atendimento de terça vem). `ShowAgendaGrid.php:43` usa `TenantClock::today()`, que lê o fuso da unidade atual (`Tenant/Context/TenantClock.php:28-33`) |
| AC3: todos os status menos rejeitado | ✅ | `AgendaGridTest › test_grid_lists_every_status_but_rejected` (`:88-108`) |
| AC4: data inválida = 422 e nada é lido | ✅ | `AgendaGridTest › test_invalid_date_is_rejected` + provider `invalidDates` (`:110-143`; `2026-13-40`, `2026-02-30`, texto, outro formato; `DB::listen` confere que nenhuma das 4 tabelas da grade foi lida). Regra: `AgendaGridQueryData.php:16` (`Date` + `DateFormat('Y-m-d')`). Pendência herdada (2026-02-30) resolvida |
| AC7: nada de outra unidade | ✅ | `AgendaGridTest › test_grid_never_returns_another_tenant_data` (`:145-170`; agendamento, bloqueio único, bloqueio semanal, exceção de jornada e barbeiro da outra unidade) |
| AC8: dia fechado; semanal expandido, único de outro dia fora | ✅ | `AgendaGridTest › test_closed_weekday_is_flagged` (`:172-185`), `› test_weekly_block_is_expanded_for_the_requested_day` (`:187-205`; `id`, `recurring = true`, único de 22/10 ausente) |
| AC9: intervalo 12:00-13:00 | ✅ | `AgendaGridTest › test_break_is_returned` (`:207-223`) |
| AC10: sem dinheiro no atendimento | ✅ | `AgendaGridTest › test_grid_appointments_have_no_money_fields` (`:225-245`; lista exata de chaves do atendimento com `price_in_cents = 5000` no banco, e varredura de todas as chaves da resposta com as mesmas palavras de `RedactMoneyForStaff.php:117-128`). Pendência herdada resolvida |
| AC11: consultas iguais com 1/5 barbeiros, 1/20 atendimentos, 0/5 exceções | ✅ | `QueryBudgetTest › test_agenda_grid_query_count_is_constant_by_staff` (`QueryBudgetTest.php:345-384`; contagem com aquecimento, 5 colunas confirmadas por `assertJsonCount`, exceção confirmada por `columns.4.opens_at = 10:00`) |
| AC16: sem login = 401 | ✅ | `AgendaGridTest › test_grid_requires_authentication` (`:247-257`) |
| AC16b (dona): `can_block` em todas; `can_cancel` em pendente/confirmado | ✅ | `AgendaGridTest › test_owner_can_block_every_column_and_cancel_pending_or_confirmed` (`:259-285`; quatro status em duas colunas) |
| AC16c (dona): todos os contatos | ✅ | `AgendaGridTest › test_owner_sees_every_contact` (`:287-303`; contato da própria coluna e da coluna do barbeiro) |
| AC-T3a: exceção abre ou fecha a coluna | ✅ | `AgendaGridTest › test_hour_override_opens_or_closes_the_column` (`:305-328`; domingo aberto com horário e intervalo da exceção; quarta fechada com horas nulas) |
| AC-T3b: fechada = horas nulas | ✅ | `AgendaGridTest › test_closed_column_has_no_hours` (`:330-345`; intervalo gravado na linha de domingo e mesmo assim nulo) |
| AC-T3c: desativado com atendimento vira coluna extra fechada | ✅ | `AgendaGridTest › test_staff_not_working_but_booked_gets_a_column` (`:347-369`; pendente e confirmado; horas nulas, `can_block = false`, bloqueio do dia não vem; desativado sem atendimento não vem) |
| AC-T3d: `is_fit_in`, `series_id`, `multi_day` | ✅ | `AgendaGridTest › test_grid_exposes_fit_in_series_and_multi_day` (`:371-403`) |
| AC-T3e: barbeiro = 200 com `columns: []` | ✅ | `AgendaGridTest › test_barber_gets_no_columns_yet` (`:405-420`; barbeiro com `see_unit_agenda = true` e atendimento próprio no dia) |

Total: 17 ✅ / 0 ❌.

## Pontos pedidos

### (a) `can_cancel` (`ShowAgendaGrid.php:116`)
Vem de `BookingStatus::isCancellableByClient()` (`Schedule/Enums/BookingStatus.php:21-24`), que é só `Pending || Confirmed`: nenhuma janela de antecedência, nenhuma data. A janela do cliente (`client.cancel_until_hours`) mora em `Orchestrator/ClientAppointments/Actions/CancelClientAppointment.php` e não é herdada. É o mesmo teste de status que `Schedule/Actions/CancelBookingRequest.php:19` aplica, e que a T4 vai chamar (`03-tarefas.md:214`); logo a flag da dona fica coerente com o que a rota de escrita aceita, inclusive para atendimento passado (AC12b). Também é o que a T3b manda usar (`03-tarefas.md:189`). Regra da dona do AC16b aplicada corretamente. Ressalva (sem achado): o docblock do método fala de "cutoff" (`BookingStatus.php:20`) que o método não aplica; se alguém um dia puser prazo ali, a grade e a T4 mudam juntas.

### (b) Barbeiro barrado antes do escopo (`ShowAgendaGrid.php:45-49`)
Falha fechada de verdade: a condição é `role !== UserRole::Owner`, e `UserRole` só tem `Owner` e `Barber` (`Identity/Enums/UserRole.php:10-12`); usuário nulo também cai no retorno vazio (e a rota exige `auth:api`). O retorno acontece antes de `ResolveAgendaScope` e de qualquer leitura (`:51-58`), então barbeiro com ou sem `see_unit_agenda`, sem registro de equipe ou com registro em outra unidade recebe `columns: []`. Ex-dona após transferência vira `Barber` e também é barrada. A dona de várias unidades só chega às unidades da própria organização (`Tenant/Middleware/ResolveTenant.php:208-215`). O teste cobre o caso mais permissivo (barbeiro com `see_unit_agenda`); ver M2.

### (c) Coluna extra para qualquer status (`ShowAgendaGrid.php:52-53`)
`$bookedStaffIds` sai de todos os atendimentos listados (pendente, confirmado, concluído, cancelado), então um desativado com só um concluído ou só um cancelado no dia também ganha coluna. O AC-T3c (`03-tarefas.md:159`) só fixa o caso pendente/confirmado e "sem atendimento na data, não vem"; não proíbe os demais. É aceitável e coerente com o AC3 (o concluído e o cancelado aparecem na grade; sem a coluna, sumiriam em silêncio, porque o atendimento só é distribuído por coluna em `:61-65`). Falta só deixar escrito (M1).

### (d) Isolamento por unidade
Todas as leituras passam por modelos com `BelongsToTenant`: `BookingRequest` (`Schedule/Models/BookingRequest.php:16`), `Staff` (`Team/Models/Staff.php:18`), `StaffBusinessHour`, `StaffHourOverride`, `StaffTimeBlock` (`Team/Models/*.php`, `use BelongsToTenant`). A Action não faz consulta própria; os ids de `ListStaffDaySchedules` vêm de `ListAgendaStaff` (já filtrado pela unidade). AC7 provado no endpoint (`AgendaGridTest.php:145-170`) e camada por camada nas T2/T2b. AC2: `TenantClock` usa o fuso que o middleware gravou para a unidade atual (`ResolveTenant.php:227`), provado com fuso diferente do app e virada de dia.

### Fronteiras, padrão, segurança
- Fronteira: a leitura cruza `Schedule` e `Team` só no `Orchestrator` (`02-spec.md:113`); nenhum domínio importa outro; `ArchitectureTest` verde no G2.
- Controller fino (`AgendaGridController.php:13-16`); sucesso = o próprio Data, erro 422 pelo envelope de `bootstrap/app.php` (o teste usa `assertJsonValidationErrors`). Rota `auth:api` + `tenant` (`AgendaGrid/Routes/api.php:8-10`), mesmo padrão das rotas autenticadas de `schedule/` (`StaffAgenda/Routes/api.php:8-10`); throttle n.a. (rota não pública). Sem conflito de rota (`schedule/requests`, `schedule/today`, `schedule/grid`).
- Sem texto de UI, sem cache, sem migração, sem segredo. Código e nomes em inglês. Nenhum nome de campo casa com `RedactMoneyForStaff.php:117-128`.
- N+1: não há laço com consulta; contagem constante provada no `QueryBudgetTest`.

## Achados

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| M1 | MENOR | `backend/src/Domain/Orchestrator/AgendaGrid/Actions/ShowAgendaGrid.php:52-53` | A coluna extra nasce de atendimento em qualquer status (também só concluído ou só cancelado), mas a R2 (`03-tarefas.md:40`) e o AC-T3c só falam de pendente/confirmado e nenhum teste fixa os outros casos. | Manter o comportamento (evita sumir concluído/cancelado) e deixá-lo explícito: uma frase na R2 ("qualquer status listado no AC3") e um caso a mais em `test_staff_not_working_but_booked_gets_a_column` com desativado que só tem cancelado. Regra: AC escrito = comportamento testado (G5). |
| M2 | MENOR | `backend/src/Domain/Orchestrator/AgendaGrid/Tests/Feature/AgendaGridTest.php:405-420` | O teste da falha fechada confere `columns: []`, mas não prova a frase "nothing is read" do docblock (`ShowAgendaGrid.php:28-29`); e a rota fica na `main` com esse caminho até a T3b. | Acrescentar o mesmo `DB::listen` de `test_invalid_date_is_rejected` (`:128-135`) e afirmar que `booking_requests` não foi lida. Custo baixo; a T3b reaproveita para o AC-T3f. Regra: teste prova o comportamento afirmado (CLAUDE.md, item 4). |

Nenhum CRITICAL, nenhum IMPORTANTE.

## Veredito

**APROVADA.** Os 17 ACs estão provados por teste de comportamento observável. As duas pendências herdadas da T2/T2b foram resolvidas (`2026-02-30` dá 422; o atendimento não tem campo de dinheiro). M1 e M2 podem ir junto com a T3b, que mexe nos mesmos arquivos.
