# Revisão independente: T2b (agendamentos do dia e colunas do dia)

Data: 21/12/2026. Escopo: G5 (ACs provados), G6 (tenant, fronteiras, padrão), G10 (revisão geral).
Base: `03-tarefas.md` seção T2b e R2/R3; `CLAUDE.md`; `.cursor/rules/`.
Arquivos (novos, não commitados; nenhum arquivo rastreado alterado, `git status --short` só lista os 5 `??`):

- `backend/src/Domain/Schedule/Actions/ListBookingRequestsForDate.php`
- `backend/src/Domain/Schedule/Tests/Feature/ListBookingRequestsForDateTest.php`
- `backend/src/Domain/Team/Actions/ListAgendaStaff.php`
- `backend/src/Domain/Team/Data/AgendaStaffData.php`
- `backend/src/Domain/Team/Tests/Feature/ListAgendaStaffTest.php`

Gates recebidos: G1 pint `--test` passou; G2 phpunit completo OK (853 testes, 4236 asserções, com ArchitectureTest e QueryBudgetTest). Não rodei testes: esta revisão só tem permissão de leitura.

## ACs

| AC | Status | Prova |
|---|---|---|
| AC3: todos os status menos rejeitado, com `status` | ✅ | `ListBookingRequestsForDateTest › test_lists_every_status_but_rejected` (`:31-50`, percorre `BookingStatus::cases()` e confere a contagem) |
| AC7: nada de outra unidade (agendamentos) | ✅ | `ListBookingRequestsForDateTest › test_never_returns_another_tenant_data` (`:89-102`) |
| AC7: nada de outra unidade (profissionais, inclusive id extra) | ✅ | `ListAgendaStaffTest › test_never_returns_another_tenant_staff` (`:94-106`, o id da outra unidade vai em `$alsoIds` e não volta) |
| AC-T2f: escopo `ofStaff` / `wholeUnit` / `none` | ✅ | `ListBookingRequestsForDateTest › test_follows_the_agenda_scope` (`:52-70`) |
| AC-T2g: só a data pedida, em ordem de horário | ✅ | `ListBookingRequestsForDateTest › test_only_the_requested_day_in_time_order` (`:72-87`, véspera e dia seguinte excluídos, 15:00 criado antes de 09:30) |
| AC1: ativos da unidade, inativo fora | ✅ | `ListAgendaStaffTest › test_lists_the_active_staff_of_the_unit` (`:32-47`; a dona também é staff, por isso 3 ids) |
| AC-T2h: quem trabalha no dia (6 casos) | ✅ | `ListAgendaStaffTest › test_follows_who_works_on_the_day` + provider `days` (`:50-76`, 7 casos: os 6 do AC mais o emprestado recebido ainda no prazo) |
| AC-T2i: ids extras vêm com `works_on_day = false` | ✅ | `ListAgendaStaffTest › test_extra_ids_come_flagged_as_not_working` (`:78-92`, desativado e removido = false, dona = true) |
| AC-T2j: 1 consulta com 1 e com 5 profissionais | ✅ | `ListBookingRequestsForDateTest › test_takes_one_query_whatever_the_staff_count` (`:104-121`) e `ListAgendaStaffTest › test_takes_one_query_whatever_the_staff_count` (`:108-125`) |

Total: 9 ✅ / 0 ❌.

## Pontos pedidos

### (a) `works_on_day` na mesma consulta (`ListAgendaStaff.php:24-35`)

- Como funciona: o critério fica num closure (`:24-26`), aplicado uma vez num builder sem escopos globais (`:29`); o SQL compilado é cortado depois do primeiro ` where ` (`:30`) e entra como expressão booleana no `select` (`:34`) com `getBindings()` do mesmo builder. O mesmo closure filtra as linhas (`:35`).
- Bindings: os valores (`true`, tipos e status do empréstimo, `$date`) vão como bindings do `select`, que o Laravel compila antes dos do `where`; a ordem é a do próprio builder que gerou o SQL. Sem interpolação de entrada: sem risco de SQL injection (`$date` nunca entra no texto).
- Escopos de tenant: o `withoutGlobalScopes()` de `:29` só afeta o texto do flag (que não lê linhas, é uma expressão sobre a linha corrente); a consulta real (`:32`, `Staff::query()`) mantém o `TenantScope` (`Tenant/Models/Concerns/TenantScope.php:19`), e ele é somado com `AND` ao grupo de `:35`. As subconsultas de `staff_moves` (`Team/Models/Staff.php:54-79`) já não filtram tenant hoje, por desenho (empréstimo cruza unidades); não muda nada aqui.
- Correlação: as subconsultas referenciam `staff.id` (`Staff.php:55,60,76`) e a consulta externa usa `staff` sem alias, então a correlação vale dentro do `select`.
- sqlite x produção: os testes rodam em sqlite (`backend/phpunit.xml:26`); produção é MySQL (`docker-compose.yml:6`). A expressão `((a = ? and not exists(...)) or (staff.active = ? and exists(...)))` como coluna é válida nos dois; o MySQL devolve 0/1 e o cast `(bool)` de `:42` cobre. O corte por regex usa o texto do mesmo grammar da conexão, então as aspas (backtick ou aspas duplas) batem.
- KISS: funciona e é coberto, mas depende do formato do texto que o grammar gera (`select * from ... where `). Ver achado M1 para a alternativa.

### (b) Isolamento por tenant

- `ListBookingRequestsForDate.php:19` usa `BookingRequest::query()` (com `TenantScope`); provado em `ListBookingRequestsForDateTest.php:89-102`.
- `ListAgendaStaff.php:32,35`: o `orWhereIn('staff.id', $alsoIds)` fica dentro do grupo de `:35`, então o `tenant_id = ?` do escopo global se aplica também aos ids extras; provado em `ListAgendaStaffTest.php:94-106` com o id estrangeiro em `$alsoIds`.

### (c) Critério igual ao público

`ListAgendaStaff.php:24-26` é o mesmo de `ListActiveStaffForServices.php:23-26` com `$onDay` sempre preenchido (`active = true` e `bookableOn($date)`, ou `lentOut($date)`), sem o filtro de serviço, conforme R3. `ListActiveStaffForServices.php` não foi tocado.

### Outros itens do checklist

- Fronteira: `Team` não importa `Schedule` no código de produção; o teste de Team usa `Domain\Schedule\Tests\Concerns\ScheduleFixtures` (`ListAgendaStaffTest.php:8`), já é padrão em outros testes de Team (`UpdateStaffProfileTest`, `RemoveStaffTest`) e `/Tests/` fica fora do ArchitectureTest (`tests/Feature/ArchitectureTest.php:68`).
- Sem endpoint, rota, texto de UI, envelope, cache, migração ou segredo nesta tarefa. Nenhum arquivo da lista "Não tocar" foi alterado.
- N+1: `BookingRequestData` (`Schedule/Data/BookingRequestData.php:13-40`) é montado a partir das colunas, sem relação; os dois testes de contagem confirmam 1 consulta.
- `BookingRequestData` traz `price_in_cents` (`:34`): aceito aqui, porque a T3 mapeia para `AgendaAppointmentData` sem dinheiro (AC10 da T3). Fica de olho na T3.

## Achados

- **M1 (MENOR)** `backend/src/Domain/Team/Actions/ListAgendaStaff.php:29-30`. O que está: o flag é tirado do texto de `toSql()` cortado por `preg_replace('/^.*? where /', ...)`, o que depende do prefixo `select * from <tabela> where ` que o grammar gera. O que deveria: uma forma que não dependa desse prefixo (KISS e robustez, `CLAUDE.md` regra 2). Alternativa concreta, ainda com 1 consulta: `$base = Staff::withoutGlobalScopes()->where($works)->getQuery(); $worksSql = substr($base->getGrammar()->compileWheres($base), strlen('where '));` (`compileWheres` é público em `Illuminate\Database\Query\Grammars\Grammar.php:226` e devolve só a cláusula `where ...`). Não dá para trocar por `selectSub`/`exists` com alias, porque os escopos fixam `staff.id` (`Staff.php:55,60,76`). Não bloqueia: o resultado de hoje está certo e coberto.
- **M2 (MENOR)** `backend/src/Domain/Team/Tests/Feature/ListAgendaStaffTest.php:78-92`. O que está: o teste de `works_on_day` só passa pelo ramo `active` do flag (dona = true; desativado e removido = false); os ramos com subconsulta de empréstimo dentro do `select` (os bindings de `staff_moves` no `select`) não são provados por nenhum teste que confira o valor do flag. O que deveria (`CLAUDE.md` regra 4, teste que prova o comportamento): incluir em `$alsoIds` um emprestado que já voltou (`lentOut(..., '2026-10-20')`, espera `true`) e a linha de origem durante o empréstimo (`lentOut(..., '2026-10-25')`, espera `false`) e conferir os dois no `assertSame`.

Contagem: 0 CRITICAL, 0 IMPORTANTE, 2 MENOR.

## Veredito

**APROVADA.** Os dois MENOR podem ser corrigidos agora ou na T3, antes que ela passe a depender do flag para montar a coluna extra (AC-T3c).
