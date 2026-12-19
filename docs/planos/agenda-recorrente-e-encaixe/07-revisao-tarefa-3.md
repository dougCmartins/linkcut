# Revisão independente da T3 (0011, `POST schedule/appointments`)

Escopo: working tree não commitado (3 arquivos alterados, 4 criados; nenhum arquivo de "Não tocar" nem teste existente alterado, `git status`). Reexecutei `--filter='CreateAppointmentByStaffTest|ArchitectureTest'`: OK (39 testes, 150 asserções). Caminhos abaixo relativos a `backend/src/Domain/Orchestrator/CreateAppointment/`; `T` = `Tests/Feature/CreateAppointmentByStaffTest.php`, `A` = `Actions/CreateAppointmentByStaff.php`.

## Critérios de aceite

| AC | Res. | Teste que prova |
|---|---|---|
| AC1 | ✅ | `T:92` `test_owner_creates_a_confirmed_appointment` (status, staff, 45 min, `ends_at`, `tenant_id`, `created_by_user_id`) |
| AC2 | ✅ | `T:129` `test_overlapping_booking_is_refused` (provider pending/confirmed/completed; 409 `SLOT_UNAVAILABLE`, contagem 1) |
| AC3 | ✅ | `T:157` `test_outside_availability_is_refused` (5 casos, contagem 0) |
| AC4 | ✅ | `T:184` `test_vacation_blocks_creation` |
| AC5 | ✅ | `T:202` `test_past_date_is_refused` (422 `DATE_IN_THE_PAST`, contagem 0) |
| AC6 | ✅ | `T:216` `test_started_time_of_today_is_allowed` |
| AC7 | ✅ | `T:229` `test_panel_ignores_the_public_booking_window` |
| AC8 | ✅ | `T:246` `test_barber_creates_on_own_agenda` |
| AC9 | ✅ | `T:261` `test_barber_cannot_create_for_a_colleague` (colega e dona, código, contagem 0) |
| AC10 | ✅ | `T:279` `test_barber_without_staff_in_the_unit_is_refused` (sem registro e registro de outra unidade) |
| AC11 | ❌ | `T:302` `test_never_uses_staff_or_service_of_another_tenant`: staff de outro tenant dá 404 `STAFF_NOT_FOUND` (ok), mas o serviço de outro tenant dá **422** (`T:317` `assertUnprocessable` + `assertJsonValidationErrors('service_ids')`), não o 404 que o AC literal exige. Ver IMPORTANTE 2 |
| AC12 | ✅ | `T:321` `test_multiple_services_add_up` (75 min, 9000, nome, `service_ids`) |
| AC13 | ✅ (prova fraca) | `T:342` `test_second_request_for_the_same_slot_is_refused`. Cobre o AC literal (sequencial). O lock existe em `A:87` dentro da transação, mas nenhum teste o exercita. Ver MENOR 1 |
| AC14 | ✅ | `T:358` `test_loaned_staff_is_not_bookable_after_the_loan_ends` (último dia 201; dia seguinte 404 `STAFF_NOT_FOUND`; `bookableOn` em `A:66`) |
| AC15 | ✅ | `T:389` `test_routes_require_authentication` (provider com a rota nova); rota em `Routes/api.php:8` (`auth:api`, `tenant`) |
| AC16 | ✅ | `T:402` `test_created_booking_blocks_the_public_availability` (10:00 antes, 10:00 e 10:30 fora depois) |
| AC17 | ✅ | `T:422` `test_new_email_creates_a_global_client_without_password` |
| AC18 | ❌ | `T:442` `test_existing_global_client_is_linked_not_changed`: prova que a conta não muda e que nome/telefone originais não vazam, mas o teste afirma `client_id` = id da conta (`T:453`). Ver IMPORTANTE 3 |
| AC19 | ✅ | `T:463` `test_client_without_email_is_allowed_and_gets_no_email` (`client_id` null, `client_email` '', sem Notification, 0 `Client`) |
| AC20 | ✅ | `T:491` `test_validates_client_fields` (nome curto/vazio, WhatsApp, e-mail; contagem 0) |
| AC26 | ✅ | `T:505` `test_owner_author_is_not_notified_but_the_barber_is` (`user_ids === [barber]`, 1 job) |
| AC27 | ✅ | `T:520` `test_barber_author_is_not_notified_but_the_owner_is` |
| AC28 | ✅ | `T:535` `test_no_push_when_the_only_recipient_is_the_author` |
| AC29 | ✅ | `T:549` `test_push_targets_only_the_computed_users` (tenant, `user_ids`, cliente/serviço/data/hora, `/painel`, `assertNotPushed(SendPushToTenant)`) |
| AC30 | ✅ | `T:574` `test_single_booking_sends_the_accepted_email_when_the_client_has_one` (kind Accepted, e-mail, data, hora, 1 notificação) |
| AC30b | ✅ | `T:591` `test_opted_out_client_gets_no_email` (201, `Notification::assertNothingSent`, sem `SendPushToClient`); código `A:136` |
| AC31 | ✅ | `T:607` `test_created_booking_is_reminded` (`ListRemindableBookings`) |

Resultado: 26 ✅, 2 ❌ (AC11, AC18).

## Achados

### CRITICAL
Nenhum.

### IMPORTANTE

1. `A:80-84` (cliente criado antes do horário ser validado). `FindOrCreateClient` roda fora da transação e antes de `slotCheck` (`A:88-91`). Se o horário é recusado (`SLOT_UNAVAILABLE`, `A:90`) ou o profissional não faz o serviço (`A:74-76`), um `Client` global sem senha já foi gravado para um e-mail digitado por terceiro. O AC2/AC3 diz "nada é gravado" e os testes só contam `booking_requests` (`T:141,181,199`). A ordem segue a spec 5 (passo 5 antes do 6) e o público faz igual (`RequestBooking.php:77`), mas lá o e-mail é do próprio cliente; aqui a dona pode criar contas globais para e-mails arbitrários só tentando horários ocupados. Correção: mover `findOrCreateClient` para dentro da transação, depois da checagem de horário (a Action é idempotente), e acrescentar `$this->assertSame(0, Client::query()->count())` em `test_overlapping_booking_is_refused` e `test_outside_availability_is_refused`. Regra: AC2/AC3, decisão de privacidade de dados do cliente global (spec 5, isolamento).
2. `T:317` e `A:73` (serviço de outra unidade). `AvailableTimes::services` lança `ValidationException` (422, `service_ids`); o AC11 e a tarefa pedem 404 (serviço não encontrado). O isolamento está correto (nada gravado, contagem 0 em `T:318`), mas o contrato divergiu do AC e o teste foi escrito para o comportamento do código. Correção: ou mapear para 404 (exceção de serviço não encontrado, se existir no Settings) ou registrar a decisão e ajustar o AC11 no plano (o público devolve 422; consistência é defensável). Decidir antes de fechar; não deixar divergência silenciosa (gates.md G5).
3. `A:103-104` e `T:453`. A resposta traz `client_id` do `Client` global existente. Quem digita um e-mail descobre se há conta global (oráculo de existência de conta de outra barbearia), e o AC18 exige "nenhum dado da conta do cliente além do que foi enviado". O teste afirma a presença do id. Correção: decidir com o planner; se o AC vale, `BookingRequestData` da resposta do painel não deve expor `client_id` (ou devolver null) e o teste passa a assertar a ausência; senão, reescrever o AC18 aceitando o id.

### MENOR

1. `T:342` (AC13). O teste é sequencial e só prova a recusa do segundo; a presença do `lockForUpdate` dentro da transação (`A:87`) não tem asserção. Aceitável pelo texto do AC. Sugestão: um teste que verifica que `Tenant` é consultado `for update` dentro de `DB::transaction` (`DB::listen` / `assertSee('for update')`), ou registrar que a prova de concorrência é a revisão do código.
2. `A:124-126` + `FindStaffByUser.php:16-19`. O barbeiro com registros ativos em duas unidades recebe só o de maior `id` (`->first()`); se esse é de outra unidade, ele é recusado (403) na unidade onde tem registro. Falha fechada, então sem risco de vazamento; mas é uma recusa indevida. Não verificado se o caso existe após o `StaffMove` (que inativa o registro antigo, decisão 0003). Se existir, buscar o registro por usuário e tenant atual.
3. `CreateAppointmentData.php:250-252` e `A` (campo `fit_in`). Aceito e ignorado: `fit_in=true` cria um agendamento normal com `is_fit_in=false`, sem erro, mesmo para barbeiro. Inofensivo e consistente com "T4 trata"; mas sem teste que fixe isso. Sugestão: um teste com `fit_in=true` num horário livre (cria normal) para a T4 ter a baseline a alterar.
4. `T:156-181` (AC3). O caso `weekday` usa `available_weekdays = [2]` mas só o caso `closed` e os demais afirmam contagem de `BookingRequest`; nenhum afirma ausência de `Client` (ver IMPORTANTE 1). Resolvido junto com ele.
5. `A:112-113`. E-mail e push ficam fora da transação, mas uma falha do envio síncrono após o commit retornaria 500 com o agendamento já gravado. Igual ao público (`RequestBooking.php:114-115`), e a tarefa pede conferir se `Notification` enfileira (não verificado no relatório do executor). Registrar o resultado da conferência (b) na tarefa.

## Verificações sem achado

- Fronteiras: Orchestrator importa Actions de `Client`, `Schedule`, `Settings`, `Team`, `Tenant`, `Notification` e Support do Orchestrator (`A:7-35`); `ArchitectureTest` verde (reexecutado).
- Autorização antes de qualquer gravação: `A:62-63`, dona passa, barbeiro só o próprio staff e do tenant atual (`A:119-127`), sem usuário ou sem registro = 403 (falha fechada). Staff de outro tenant: 404 por TenantScope em `FindStaffById` (`A:66`, `T:316`).
- Rota atrás de `auth:api` e `tenant` (`Routes/api.php:8`); controller fino (`CreateAppointmentController.php:29-32`); sucesso sem envelope, 201 com Data; erro pelo handler padrão com código.
- Validação por Data do Spatie (`CreateAppointmentData.php:231-259`), 1 a 5 serviços distintos, WhatsApp pela `WhatsappNumberRule`; data passada tratada com `TenantClock` (`A:67`).
- Push só para `user_ids` calculados, filtrados por tenant (`Staff` e `Tenant` com escopo, `NotifyStaffOfPanelBooking.php:177-190`); sem texto de UI solto (`lang/pt_BR/notification.php`, chave `panel_booking`); sem segredo, sem migração, sem cache novo, sem N+1 (consultas constantes por chamada).
- Código em inglês, AAA nos testes, `final`, sem edição de teste existente; nenhum arquivo de "Não tocar" no diff.

## Veredito: CORRIGIR

Motivos: AC11 divergente do literal (IMPORTANTE 2), AC18 com `client_id` exposto (IMPORTANTE 3) e `Client` global gravado em caminho recusado (IMPORTANTE 1). Nenhum CRITICAL; o isolamento por tenant e a autorização estão corretos.

---

## Ciclo 1

Escopo: working tree atual (G5, G6, G10). Reexecutei `--filter='CreateAppointmentByStaffTest|ArchitectureTest'`: OK (39 testes, 161 asserções). Nenhum arquivo de "Não tocar" nem teste existente alterado (`git status`: só os 3 modificados e os criados do ciclo 0, mais `Exceptions/`). `A` = `Actions/CreateAppointmentByStaff.php`, `T` = `Tests/Feature/CreateAppointmentByStaffTest.php`, `D` = `Data/CreateAppointmentData.php`.

### Estado dos achados do ciclo 0

| Achado | Estado | Evidência |
|---|---|---|
| IMPORTANTE 1 (Client gravado em recusa) | **Resolvido** | `A:85-97`: `Tenant ... lockForUpdate` (`A:86`), `slotCheck->forDay` (`A:87`), recusa `SlotUnavailableException` (`A:89`) e só então `findOrCreateClient` (`A:93`), tudo dentro de `DB::transaction`. Antes da transação só há leituras e recusas (`A:63-81`: autorização, `FindStaffById`, data passada, serviço, cobertura do profissional), nenhuma grava. Testes: `T:142` (overlap, 3 status), `T:183` (5 casos de jornada), `T:202` (férias), `T:217` (data passada), `T:323` (outra unidade) afirmam ausência de `Client`. Não há caminho de recusa que grave. |
| IMPORTANTE 2 (AC11 serviço de outra unidade) | **Resolvido** | `A:72-77`: id fora de `options->services` lança `ServiceNotFoundException` (`Exceptions/ServiceNotFoundException.php:23-31`, 404, `SERVICE_NOT_FOUND`). `bootstrap/app.php:103-109` renderiza qualquer `DomainException` com `getErrorCode`/`getHttpStatus` pelo envelope (404 e `code`). A lista vem de `ShowBookingOptions` (cache por tenant, `PublicSettingsCache.php:50-52`; `Service` com `BelongsToTenant`), então a checagem é por unidade. Teste `T:306-323`: `assertNotFound` + `SERVICE_NOT_FOUND` para o serviço, `STAFF_NOT_FOUND` para o staff, `bookingCount()` 0 e `Client` 0. Formato segue 422: `D:179-206` (`ArrayType`, `Min(1)`, `Max(5)`, `service_ids.*` integer/min:1/distinct); ver MENOR novo 1 (sem teste). Fronteira: a exceção fica em `Orchestrator\CreateAppointment\Exceptions` e só estende `DomainException`; `ArchitectureTest` verde. |
| IMPORTANTE 3 (AC18 `client_id` na resposta) | **Reclassificado: MENOR (pergunta ao dono/planner)** | Ver análise abaixo. |
| MENOR 1 (AC13, lock só por leitura) | **Aberto, segue MENOR** | Ver análise abaixo. |
| MENOR 2 (`FindStaffByUser` devolve só um registro; `A:130`) | Aberto, sem mudança, segue MENOR (falha fechada; "não verificado" se o caso existe após `StaffMove`) |
| MENOR 3 (`fit_in` ignorado, `D:197-199`, sem teste baseline) | Aberto, sem mudança, segue MENOR |
| MENOR 4 (AC3 sem asserção de `Client`) | **Resolvido** junto com o IMPORTANTE 1 (`T:183`) |
| MENOR 5 (e-mail/push fora da transação, `A:118-119`; conferência (b) de fila) | Aberto, sem mudança, segue MENOR; o relatório do executor não traz o resultado da conferência (b), "não verificado" |

### Análise do ex-IMPORTANTE 3 (client_id)

- (a) O AC19 literal exige `client_id = null` na resposta (`03-tarefas.md:111`), logo o contrato da resposta contém `client_id`; `T:479` o afirma.
- (b) Pelo AC17 (`03-tarefas.md:109`) e `A:93-110`, e-mail novo também cria `Client` e devolve `client_id`. A presença do id não distingue conta preexistente de conta criada agora. O único sinal residual seria o valor numérico do id (sequencial), que não identifica quem é nem a barbearia de origem.
- Dados da conta na resposta: `client_name` e `client_whatsapp` vêm dos digitados (`A:83`, `A:101-102`), `client_email` é `$client?->email ?? $email` (`A:109`), e a conta é buscada por esse mesmo e-mail em minúsculas, então não difere do enviado. `T:459` afirma `client_name = Maria Lima`; `T:464-465` afirmam que nome e telefone originais da conta não aparecem no corpo; `T:460-462` afirmam conta inalterada. Nenhum dado da conta (nome, WhatsApp, existência prévia) é revelado além do enviado.
- Conclusão: o oráculo de existência apontado no ciclo 0 não existe pelo `client_id`; o achado não se sustenta como IMPORTANTE. Fica como MENOR/pergunta: o texto do AC18 ("nenhum dado da conta do cliente além do que foi enviado") pode ser lido como excluindo o id; se a dona do plano ler assim, ajustar o AC18 para "nenhum dado além do `client_id`" (coerente com AC17/AC19), sem mudar o código. Não bloqueia.

### Análise do AC13 (lock)

Leitura: `A:85-116` faz `DB::transaction` com `lockForUpdate` da linha do `Tenant` (`A:86`) antes de `slotCheck` (`A:87`); a checagem lê os agendamentos bloqueantes e `createBookingRequest` grava (`A:99`) na mesma transação, então o segundo pedido espera o commit e vê o horário ocupado. Não há caminho que pule `slotCheck`: `fit_in` não é lido na Action (`D:197-199` aceito e ignorado), e a única saída para `createBookingRequest` passa pela recusa em `A:88-90`. Prova por teste é sequencial (`T:347-361`, AC literal "depois do primeiro", atendido); o driver de teste não emite `for update`, então o lock só se prova por leitura. Segue MENOR (o AC literal é sequencial; a concorrência real exigiria banco de produção, fora do escopo dos gates).

### ACs (reavaliação)

AC11 passa a ✅ (`T:306` `test_never_uses_staff_or_service_of_another_tenant`: 404 `STAFF_NOT_FOUND` e 404 `SERVICE_NOT_FOUND`, nada gravado). AC18 passa a ✅ (`T:448` `test_existing_global_client_is_linked_not_changed`: conta inalterada, nome digitado na linha e na resposta, nome/telefone da conta ausentes do corpo; o `client_id` é parte do contrato conforme AC17/AC19, ver pergunta acima). AC2/AC3/AC4/AC5 seguem ✅ e agora também provam "nada é gravado" para `Client` (`T:142,183,202,217`). AC1, AC5-AC10, AC12-AC17, AC19, AC20, AC26-AC31, AC30b: sem regressão, mesmos testes do ciclo 0 verdes (39 OK). Resultado: 28 ✅, 0 ❌.

### Achados novos

CRITICAL: nenhum. IMPORTANTE: nenhum.

MENOR novo 1. `D:205` e `T` (formato de `service_ids`). A divisão "id inexistente na unidade = 404, formato inválido = 422" é a que o plano pediu, mas nenhum teste cobre o 422 de formato (ex.: `service_ids` `['abc']`, repetido, vazio, mais de 5). Sugestão: dois casos no provider `test_validates_client_fields` ou teste próprio, para fixar a fronteira 404/422.

MENOR novo 2. `A:75-77`. O serviço desativado ou inexistente na unidade também dá 404 (não só o de outra unidade); coerente com o AC11, só registrar. A guarda `ValidationException` de `AvailableTimes::services` (`AvailableTimes.php:52,57`) passou a ser inalcançável por este caminho (inofensiva; código defensivo do público).

### Contagem

CRITICAL 0, IMPORTANTE 0, MENOR 7 (ciclo 0 abertos: 1, 2, 3, 5; ex-IMPORTANTE 3 reclassificado; novos 1 e 2).

## Veredito do ciclo 1: APROVADA
