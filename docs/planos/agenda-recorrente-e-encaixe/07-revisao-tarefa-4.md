# Revisão independente da T4 (0011, encaixe `fit_in` e flag nas listas)

Escopo: working tree não commitado (3 arquivos alterados, 1 criado; `git status`). Não reexecutei a suíte: uso as saídas de gate recebidas (G1 ok; G2 712 testes, 0 falhas; PublicBooking 49/212 igual à base). Leitura de código e testes. Abreviações: `A` = `backend/src/Domain/Orchestrator/CreateAppointment/Actions/CreateAppointmentByStaff.php`, `T` = `.../CreateAppointment/Tests/Feature/FitInAppointmentTest.php`, `C` = `backend/src/Domain/Schedule/Actions/CreateBookingRequest.php`.

## Critérios de aceite

| AC | Res. | Teste que prova |
|---|---|---|
| AC32 | ✅ | `T:70` `test_owner_fits_in_over_an_existing_booking` (original em 10:00, encaixe 10:15 sobreposto: 201, `is_fit_in` true, `confirmed`, 2 linhas, atributos do original idênticos antes/depois `T:87`, flag gravada `T:88`) |
| AC33 | ✅ | `T:104` `test_fit_in_ignores_hours_breaks_and_blocks` (provider `T:92-101`: fora da jornada, dia fechado, intervalo, bloqueio, dia não permitido do serviço; 201 e 1 linha) |
| AC34 | ✅ | `T:131` `test_barber_cannot_fit_in` (barbeiro no próprio staff e no do colega: 403 `FIT_IN_NOT_ALLOWED` / 403; 0 agendamentos `T:147`, sem `Client` `T:148`) |
| AC35 | ✅ | `T:151` `test_fit_in_keeps_the_hard_limits` (data passada 422 `DATE_IN_THE_PAST`; staff de outro tenant 404 `STAFF_NOT_FOUND`; 0 agendamentos e 0 `Client` `T:166-167`); férias em `T:170` (ver AC4) |
| AC36 | ✅ | `T:189` `test_fit_in_holds_the_time_for_the_public_page` (10:00 oferecido antes, ausente depois, via `/api/public/.../availability`) |
| AC37 | ✅ | `T:207` `test_listings_expose_the_fit_in_flag` (`schedule/today` e `schedule/requests`: `[['11:00', true], ['15:00', false]]`) |
| AC4 (encaixe) | ✅ | `T:170` `test_fit_in_is_refused_during_vacation` (409 `SLOT_UNAVAILABLE`, 0 agendamentos, sem `Client`) |

Resultado: 7 ✅, 0 ❌.

## Achados

### CRITICAL
Nenhum.

### IMPORTANTE
Nenhum.

### MENOR

1. `A:98-101` vs `A:94-96` + `T` (cruzar meia-noite). O encaixe pula `slotCheck`, que é quem garante que o serviço cabe na jornada; `C:27` calcula `ends_at` com `H:i`, então `time = 23:30` com serviço de 60 min grava `ends_at = 00:30` (menor que `starts_at`). `CreateAppointmentData.php:32-33` só valida o formato `H:i`. Não verifiquei como o escopo `overlapping` e as listas tratam `ends_at < starts_at`; pode haver agendamento que não bloqueia o horário seguinte. Sugestão: recusar (ou limitar) encaixe que ultrapasse 23:59, com teste; ou registrar a decisão. Regra: AC36 (o encaixe "reserva o horário"), spec B4.
2. `T:189-205` (AC36). O teste prova a reserva com o horário livre antes; o caso do encaixe sobre horário já ocupado (que também não deve reaparecer nem duplicar a oferta) não é coberto. Inofensivo; o AC literal está atendido.
3. `T:131-149` (AC34). A recusa do barbeiro só é provada com o payload completo; a ordem "dona antes de qualquer consulta" (`A:66`, antes de `A:69` e `A:72`) não é provada por teste com staff inexistente (ex.: barbeiro com `staff_id` inexistente deve dar 403 e não 404). A leitura do código confirma a ordem; falta asserção. Regra: plano T4 ("exige dona antes de qualquer consulta").
4. `T:70-89` / `A:126`. `ReassignBookingRequest` (`Schedule/Actions/ReassignBookingRequest.php:41`) também lida com agendamentos que podem ser encaixes; não verifiquei se reatribuir um encaixe para um profissional ocupado é recusado (comportamento fora do escopo da T4, só registro).

## Verificações sem achado

- Autorização e privacidade 0004: `A:66-68` recusa não dona com `fit_in` só pelo papel (`$author->role`), antes de `assertCanCreateFor` (`A:69`), de `FindStaffById` (`A:72`), de `ShowBookingOptions` e de qualquer escrita. Dona passa por `A:140-142`. Barbeiro sem `fit_in` segue a regra da T3 (`A:143-146`). Exceção `FitInNotAllowedException` (`Schedule/Exceptions/FitInNotAllowedException.php`): 403, código `FIT_IN_NOT_ALLOWED`, tratada pelo handler `DomainException` já existente. Vale o texto do AC34 e a ordem da spec (papel primeiro).
- Isolamento (G6): o ramo `fit_in` não toca `FindStaffById` (tenant, empréstimo, `A:72`), data passada (`A:73-75`), existência do serviço na unidade (`A:78-82`) nem cobertura do profissional (`A:84-86`), que ficam antes do ramo e valem para os dois caminhos. `T:161`/`T:165` prova o outro tenant (404, nada gravado). O lock do `Tenant` (`A:91`) continua na transação para os dois caminhos.
- Férias (D10 = A): `AvailableTimes::isOnVacation` (`Orchestrator/PublicBooking/Support/AvailableTimes.php:124`) é `public static`, e o uso a partir de outro caso de uso do mesmo domínio Orchestrator não cruza fronteira. Recusa em `A:94-96` com `SLOT_UNAVAILABLE`, antes de `findOrCreateClient` (`A:105`), então não deixa `Client` (provado em `T:186`).
- Edição fora da lista, `C:31-32` (`! $data->is_fit_in && ...blocking()...exists()`): é necessária; sem ela a checagem de choque dentro de `CreateBookingRequest` recusaria o encaixe sobre um horário ocupado (AC32). Alternativa (parâmetro novo ou outra Action) seria mais código sem ganho. Justifica-se, mas o plano listava `CreateBookingRequest` fora dos arquivos da T4: o executor deve registrar o desvio no relatório. O caminho público não muda: único outro chamador é `RequestBooking.php:87`, que não passa `is_fit_in`; o default de `NewBookingRequestData.php:37` é `false`, logo a guarda continua rodando (sem `RequestBooking`, `AvailableTimes` e `StaffSlotCheck` no diff; `grep` de `is_fit_in`). `CreateBookingRequestTest.php:56-68` já fixava `is_fit_in` na gravação; PublicBooking 49/212 igual à base (saída de gate recebida). O risco residual é um chamador futuro passar `is_fit_in = true` sem autorização; hoje só o caminho do painel (`A:126`), que exige dona, o faz.
- Listas (AC37, parte "mapper comum"): todos os caminhos de leitura usam `BookingRequestData::from($model)` (`Schedule/Actions/*`, `grep`), e `BookingRequestData.php:38` já tinha `is_fit_in` (T1); nada mudou nas listas, em linha com "Não tocar: listas além do campo". O executor deve registrar essa conferência (o plano pedia).
- Fronteiras: `A` importa só `Domain\Schedule\Exceptions\FitInNotAllowedException` (Orchestrator pode importar Schedule); nenhum import novo entre domínios de mesmo nível; ArchitectureTest coberto pela suíte completa verde (gate recebido).
- Hygiene: código e mensagens de exceção em inglês, sem texto de UI novo, sem segredo, sem migração, sem cache novo (o teste limpa `PublicSettingsCache` ao alterar settings, `T:118`, `T:176`), sem N+1 (nenhuma consulta nova por item), `QueryBudgetTest` e `ArchitectureTest` não tocados, testes AAA e sem mock excessivo (HTTP real contra banco), nenhum teste existente editado.

## Veredito: APROVADA

Todos os ACs provados por teste; barbeiro recusado sem gravar nada (`T:147-148`), outro tenant recusado (`T:165`), férias recusam (`T:184`), caminho público intacto. Sem CRITICAL nem IMPORTANTE; 4 MENOR, o item 1 (encaixe que cruza a meia-noite) merece decisão antes da T7.

Contagem: CRITICAL 0, IMPORTANTE 0, MENOR 4.
