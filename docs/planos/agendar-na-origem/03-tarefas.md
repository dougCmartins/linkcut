# agendar-na-origem — tarefas
Decisão: `docs/decisoes/0009-agendar-na-origem-depois-do-emprestimo.md` (Decidido, 2026-12-07; seções 1-6 do dono, não alterar). Muda um ponto da 0003 (já aplicada). Não há `02-spec.md`: a decisão faz o papel de spec. Executor: linkcut-implementador.
Gates: `.claude/skills/linkcut-orquestrador/references/gates.md`. Padrão: Action (sem Form Request, JsonResource ou Repository), Data do Spatie, controller fino, PHPUnit AAA, código em inglês, textos de UI em `frontend/src/i18n/pt-BR.ts`.
Ordem: T1 → T2 → T3 → T4. Cada tarefa termina e para ("pare ao terminar"); não adiantar a seguinte. T1=P1, T2=P2, T3=P3, T4=P4.
Nomenclatura: "origem" = filial de onde o barbeiro saiu (ficha `from_staff_id`, `active = false` durante o empréstimo); "destino" = filial que recebeu (ficha `to_staff_id`).

Comandos (Docker: prefixar com `docker compose exec backend`; sem Docker, dentro de `backend/`):
- estilo: `vendor/bin/pint --test`
- testes: `php artisan test` (alvo: `php artisan test <caminho do arquivo>` ou `--filter=<Classe>`)
- arquitetura: `php artisan test --filter=ArchitectureTest`; orçamento de consultas: `php artisan test --filter=QueryBudgetTest`
- ambiente de nuvem sem `.env`: prefixar `APP_LOCALE=pt_BR APP_FALLBACK_LOCALE=pt_BR` (registrado em `docs/planos/telas-da-dona/00-status.md`, "Onde parou" de 08/12)
- front (dentro de `frontend/`): `npm run typecheck`, `npx vitest run <arquivo>`, `npx vitest run`, `VITE_API_URL=/api npm run build`

## Fatos verificados no código (08/12, `arquivo:linha`; caminhos relativos a `backend/src/Domain/` salvo `frontend/`)
- Referências da seção 3 da decisão, todas ainda nas linhas citadas: `Orchestrator/PublicBooking/Actions/ShowAvailability.php:52-53` (`listLoanEndDates`), `RequestBooking.php:136-137` (`findStaff->handle(..., bookableOn:)`), `Team/Actions/ListActiveStaffForServices.php:11-21` (hoje `:21` filtra `where('active', true)`), `Team/Actions/ListLoanEndDates.php` (indexa por `to_staff_id`, `:28`), `Orchestrator/StaffMove/Actions/ManageLoan.php` (extend `:37-43`, makePermanent `:58-61`), `Team/Actions/ExtendLoan.php:16-25`, `Team/Actions/MakeLoanPermanent.php:16-22`, `Orchestrator/StaffMove/Exceptions/StaffHasUpcomingAppointmentsException.php:11-34` (409, `STAFF_HAS_UPCOMING_APPOINTMENTS`, `data.appointments`), `frontend/src/i18n/pt-BR.ts:1001` (`loanHint`) e `:1019-1020` (`autoReturn`, o aviso que a P3 reescreve), `frontend/src/Domain/Team/MoveStaffSheet.vue:174` e `:205`, `frontend/src/Domain/Team/BrandMovesCard.vue:71`.
- A ficha da origem fica `active = false` e nunca é apagada (`Team/Actions/DeactivateStaffForMove.php:15`, chamada em `Orchestrator/StaffMove/Actions/MoveStaff.php:113`); a volta liga de novo (`Team/Actions/CloseLoan.php:22`). Horário e serviços da ficha não são tocados na saída (nenhuma chamada a horários/serviços da origem em `MoveStaff.php:97-126`; o que a decisão chama "horário e serviços que ele tinha lá"). Não verificado por execução.
- Quem agenda a ficha do destino usa `to_staff_id`; o empréstimo guarda `from_staff_id` (`Team/Models/StaffMove.php:18`). `StaffMove` NÃO tem escopo de tenant (`StaffMove.php:12-13`): sempre ler com `Staff` (que tem `BelongsToTenant`, `Team/Models/Staff.php:18`) para o isolamento da unidade corrente.
- `Staff::scopeBookableOn` (`Team/Models/Staff.php:45-52`) só exclui o emprestado cujo empréstimo (por `to_staff_id`) acabou antes do dia; não conhece a origem.
- **Lacuna que a T1 precisa fechar (achado de leitura, não executado):** o caminho com `staff_id` não confere `active`. `ShowAvailability.php:45-46` usa o `staff_id` direto; `RequestBooking.php:137` chama `FindStaffById` (`Team/Actions/FindStaffById.php:18-21`), que só filtra por `bookableOn`, e `RequestBooking::candidate` (`:152-198`) calcula horário pela ficha sem olhar `active`. Ou seja, hoje, ao que a leitura indica, uma ficha desligada da origem já passaria por `staff_id` mesmo durante o empréstimo. O AC "pedido em 15/12 recusado" só vale com uma regra explícita; ver [PERGUNTA Q2].
- Lista de barbeiros do seletor público: `Team/Actions/ListPublicStaff.php:21-24` (`where('active', true)`, sem data), rota `Orchestrator/PublicBooking/Routes/api.php:13`. A decisão não menciona o seletor; ver [PERGUNTA Q1].
- Atendimentos futuros do barbeiro: `Schedule/Actions/ListUpcomingStaffBookings.php:19-35` (da unidade corrente, pendente/confirmado, `date >= hoje`, sem limite superior); entrada `Schedule/Data/StaffBookingsQueryData.php:12` (só `staff_id`). Padrão do erro no destino: `ReturnFromLoan.php:42-44` (`currentTenant->run($loan->to_tenant_id, ...)`, depois `throw new StaffHasUpcomingAppointmentsException`).
- `ActiveLoanData` já traz `from_staff_id`, `from_tenant_id`, `to_*`, `ends_on` (`Team/Data/ActiveLoanData.php:12-21`; montado em `Team/Actions/ShowActiveLoan.php:28-36`). `ManageLoan` já roda no tenant de outra unidade com `currentTenant->run` (`ManageLoan.php:40`).
- `ExtendLoan` valida `endsOn > today` e `> ends_on atual`, senão `LoanEndInvalidException` (`ExtendLoan.php:18-20`).
- Fronteiras (`backend/tests/Feature/ArchitectureTest.php`, nunca desligar): domínio só importa a si mesmo e o núcleo `Tenant`/`Shared`; `Orchestrator` pode importar qualquer domínio (`:29`, conforme `docs/planos/telas-da-dona/03-tarefas.md:16`). Por isso `Team` não pode importar `Schedule`: a checagem de atendimentos da origem vive em `Orchestrator/StaffMove/Actions/ManageLoan.php`, não em `ExtendLoan`/`MakeLoanPermanent` (Team).
- Testes existentes que servem de molde: `Orchestrator/StaffMove/Tests/Feature/LoanTest.php` (`lend()` `:38-46`; hoje frozen = segunda 19/10/2026 `:23,33`; `test_bookings_still_to_attend_at_the_destination_refuse_ending_the_loan` `:114-133` para criar `BookingRequest` e afirmar o 409; `test_the_public_agenda_of_the_destination_offers_the_barber_only_until_the_end_of_the_loan` `:195-216` para availability + booking-requests públicos); fixtures `Orchestrator/StaffMove/Tests/Concerns/StaffMoveFixtures.php` (`teamBarber` `:35-46`, `move` `:54-69`); `QueryBudgetTest.php:91-110` (pedido público) e `:112-132` (seletor).
- Front: a recusa de "estender"/"tornar definitivo" já mostra o erro + lista (`BrandMovesCard.vue:36-49`, usa `blockingAppointments` de `staffMove.api.ts:143-145`); texto do erro `pt-BR.ts:893` (hoje: "ainda tem atendimentos marcados aqui. Passe cada um para outro barbeiro antes."). Os testes de empréstimo do front estão em `frontend/src/Domain/Team/__tests__/MoveStaff.test.ts` (`:129` estender/encerrar/definitivo; `:164` aviso, que afirma o texto antigo de `autoReturn` em `:172`); `TeamView.test.ts` tem só `:43`, `:76`, `:101` e nenhum de empréstimo.

## Perguntas ao dono (não bloqueiam as tarefas; as tarefas seguem a leitura literal da decisão)
- **[PERGUNTA Q1] Seletor de barbeiros da página pública.** A P1 cobre disponibilidade e pedido (com `staff_id` e "qualquer um"). `ListPublicStaff` (`:21-24`) lista só `active`, sem data, então o cliente da origem não escolhe o Rafael pelo nome (só o "Qualquer um" o inclui em datas depois da volta). A decisão não diz se ele deve aparecer no seletor. Não decidido; a T1 não mexe em `ListPublicStaff`.
- **[PERGUNTA Q2] Ficha desligada por `staff_id` hoje.** Ver "Lacuna" acima. A T1 fecha a lacuna só para a ficha de empréstimo (exige `ends_on < data`); fichas desligadas por outro motivo ("Ativo/inativo" da equipe) seguem como estão, para não ampliar o escopo. Se o dono quiser recusar toda ficha inativa por `staff_id`, é decisão à parte.
- **[PERGUNTA Q3] Texto da recusa.** `pt-BR.ts:893` diz "aqui" e vale para o destino (hoje); na origem a lista são atendimentos da origem. A decisão manda reaproveitar o erro existente ("como a recusa que já existe"); a T3 não troca esse texto. Se o dono quiser texto próprio para estender/definitivo, é mudança de copy.
- **[PERGUNTA Q4] Ordem dos erros ao estender.** Data inválida (`LoanEndInvalidException`, `ExtendLoan.php:18-20`) e conflito 409 ao mesmo tempo: a T2 mantém a data inválida primeiro (comportamento atual, nada muda para quem já recebe esse erro). Não decidido pelo dono.

---

## T1 — Origem oferece o barbeiro depois da volta (P1) · M · 1 dia · ✅ (08/12, 1507c08)
**ACs literais que entrega**
- AC1: Dado um empréstimo ativo de Rafael do Centro (origem) para a Shopping com `ends_on = D`, quando o cliente consulta `GET /api/public/{slug-origem}/availability` (com `staff_id` da ficha de origem), então os dias `<= D` vêm sem horários e o dia `D + 1` traz horários, com o horário de trabalho da ficha da origem.
- AC2: Dado o mesmo empréstimo, quando o cliente consulta a disponibilidade da origem sem `staff_id` ("qualquer um"), então o Rafael entra na união de horários só nos dias `> D`, e não aparece em `<= D`.
- AC3: Dado o mesmo empréstimo, quando `POST /api/public/{slug-origem}/booking-requests` pede `date = D` com `staff_id` da ficha de origem, então a resposta é recusada (404 `STAFF_NOT_FOUND`, o mesmo erro que o destino já usa) e nada é gravado em `booking_requests`.
- AC4: Dado o mesmo empréstimo, quando o mesmo pedido usa `date = D + 1` e um horário livre da ficha de origem, então 201 e o `booking_requests.staff_id` é a ficha da origem (`from_staff_id`), não a do destino.
- AC5: Dado o mesmo empréstimo, quando o pedido para `D + 1` é "qualquer um" (sem `staff_id`) e só o Rafael tem o horário, então 201 com a ficha da origem.
- AC6: Dado um barbeiro emprestado numa marca A, quando o cliente consulta ou pede na filial de uma marca B, então o barbeiro da marca A nunca aparece em horários nem é aceito no pedido (isolamento por tenant).
- AC7: Dado uma transferência (sem `ends_on`) ou um empréstimo já encerrado/tornado definitivo, quando o cliente consulta a origem, então a ficha da origem NÃO é oferecida (comportamento atual: nada muda).
- AC8: Dado o mesmo cenário do AC1, quando a disponibilidade é calculada para 1 ou para vários barbeiros, então o número de consultas do cálculo de quem volta é o mesmo (uma consulta para todos, sem N+1) e `QueryBudgetTest` segue verde.
- AC9: Dado o código novo, quando o `ArchitectureTest` roda, então passa.

**O que fazer** (a forma exata é do implementador, dentro destes limites)
1. Team: uma consulta por Action em `Team/` que devolva, para a unidade corrente, as fichas desligadas com empréstimo ativo saindo delas e o `ends_on` de cada (`from_staff_id => ends_on`); partir de `Staff::query()` (escopo de tenant), nunca de `StaffMove` sozinho (`StaffMove.php:12-13`). Estender `ListLoanEndDates.php` ou criar uma Action irmã; sem N+1 (modelo: `ListLoanEndDates.php:27-34`, `Staff::scopeBookableOn` `Staff.php:45-52`).
2. `ShowAvailability.php`: incluir essas fichas na lista de barbeiros (`:45-47`) e, no laço de dias (`:56-62`), oferecê-las só para `date > ends_on` (o destino segue `date <= ends_on`, `:60`). Barbeiro normal não muda. Com `staff_id` explícito (`:45-46`), aplicar a mesma regra: ficha de empréstimo da origem só `> ends_on` (fecha a lacuna, Q2, só para esse caso).
3. `RequestBooking.php`: `resolveStaffId` (`:129-149`) e `FindStaffById`/`ListActiveStaffForServices` aceitam a ficha de origem só para `date > ends_on`; "qualquer um" (`:143-146`) inclui as fichas de quem volta naquela data. Ajustar `Team/Models/Staff.php::scopeBookableOn` e `ListActiveStaffForServices.php:21` conforme preciso (hoje `where('active', true)`).
4. A ficha de origem usa o horário e os serviços que ela já tem (`StaffServiceCoverage::filter`, como `ListActiveStaffForServices.php:25`); não copiar nada da ficha do destino.
5. Não mexer em: `ListPublicStaff` (Q1), volta automática (`team:end-loans`), comissão.

**Arquivos que pode tocar** (sob `/home/user/linkcut/backend/src/Domain/`)
- `Team/Actions/ListLoanEndDates.php` ou nova Action irmã em `Team/Actions/` (+ `Data` se precisar), `Team/Actions/ListActiveStaffForServices.php`, `Team/Actions/FindStaffById.php`, `Team/Models/Staff.php`
- `Orchestrator/PublicBooking/Actions/ShowAvailability.php`, `Orchestrator/PublicBooking/Actions/RequestBooking.php`
- `Orchestrator/StaffMove/Tests/Feature/LoanReturnAvailabilityTest.php` (novo); `backend/tests/Feature/QueryBudgetTest.php` só para ADICIONAR um teste de orçamento (AC8), sem editar os existentes.

**Não tocar**
- `backend/tests/Feature/ArchitectureTest.php` (nunca desligar); `ListPublicStaff.php` e `PublicBookingController.php`/rotas; `ManageLoan`, `ExtendLoan`, `MakeLoanPermanent` (T2); `frontend/**`; migrations (a decisão não pede coluna nova; se a consulta pedir índice, parar e perguntar); `Finance/**`; qualquer `.env*`; testes existentes (se um falhar por causa da regra nova, parar e relatar).
- `Team` não ganha `use Domain\Schedule`, `Domain\Orchestrator` nem `Domain\Settings` além do que já importa.

**Testes exigidos** (PHPUnit AAA, `RefreshDatabase`, `ScheduleFixtures` + `StaffMoveFixtures`, `freezeMondayMorning('10:00')`, hoje = 19/10/2026; empréstimo `lend('2026-10-21')` como `LoanTest.php:38,198`; garantir horário e serviços na ficha da origem com `SeedStaffSchedule::forStaff` como `QueryBudgetTest.php:122` — não verificado se `teamBarber` já semeia; `$this->app['auth']->forgetGuards()` antes das chamadas públicas, `LoanTest.php:201`)
- `LoanReturnAvailabilityTest::test_the_origin_offers_the_lent_barber_only_after_the_last_day_of_the_loan` (AC1; dia 21/10 vazio, 22/10 com horários)
- `LoanReturnAvailabilityTest::test_any_barber_includes_the_lent_one_only_after_the_last_day` (AC2)
- `LoanReturnAvailabilityTest::test_a_request_on_the_last_day_is_refused_and_after_it_uses_the_origin_row` (AC3 e AC4; pedido 21/10 → 404 e `booking_requests` vazio; 22/10 → 201 com `staff_id` da origem)
- `LoanReturnAvailabilityTest::test_any_barber_request_after_the_loan_picks_the_returning_barber` (AC5)
- `LoanReturnAvailabilityTest::test_a_barber_of_another_brand_is_never_offered` (AC6)
- `LoanReturnAvailabilityTest::test_a_transfer_or_an_ended_loan_does_not_offer_the_origin_row` (AC7)
- `QueryBudgetTest::test_availability_with_returning_barbers_takes_the_same_queries_for_one_or_three` (AC8; novo)
- Existentes verdes sem edição: `LoanTest` (inclui `:195-216`), `MoveStaffTest`, `QueryBudgetTest`, `ArchitectureTest` (AC9).

**Gates:** G1, G2, G5, G6, G7, G9, G10. G3 n.a. (front intocado). G4 n.a. (sem dependência nova). G6: AC6 é o isolamento; sem rota nova; sem cache da página pública afetado (não verificado: confirmar que a disponibilidade não é cacheada). G7: `QueryBudgetTest` (AC8) e, por tocar rota pública, `loadtest/public.js` contra a base de `docs/performance.md` (p95 15 ms horários); stack fora = "fechada com ressalva". G8 n.a. (sem tela; smoke na T4). Revisor de segurança/isolamento: modelo mais forte (G10), pois toca agenda pública multi-unidade.

**Pronto quando**
- `vendor/bin/pint --test` limpo; `php artisan test src/Domain/Orchestrator/StaffMove/Tests/Feature/LoanReturnAvailabilityTest.php` verde; `--filter=LoanTest`, `--filter=QueryBudgetTest`, `--filter=ArchitectureTest` verdes; `php artisan test` completo verde.
- `git diff --stat` só com os arquivos acima.

---

## T2 — Travas de estender e tornar definitivo (P2) · P · 0,5 dia · depois da T1 · ✅ (09/12, 6c69d60)
**ACs literais que entrega**
- AC1: Dado um empréstimo ativo e um atendimento pendente ou confirmado da ficha da origem com `date <= nova data de fim`, quando o dono chama `PATCH /api/team/moves/{id}/extend` com essa nova data (válida, depois de hoje e do fim atual), então 409 `STAFF_HAS_UPCOMING_APPOINTMENTS` com `data.appointments` listando esse atendimento, e `staff_moves.ends_on` continua o antigo.
- AC2: Dado o mesmo empréstimo sem atendimento da origem até a nova data (ex.: o atendimento é depois dela), quando o dono estende, então 200 e `ends_on` novo (comportamento atual).
- AC3: Dado um empréstimo ativo e qualquer atendimento futuro (pendente/confirmado, `date >= hoje`) da ficha da origem, quando o dono chama `POST /api/team/moves/{id}/make-permanent`, então 409 `STAFF_HAS_UPCOMING_APPOINTMENTS` com a lista, e o empréstimo segue `active`.
- AC4: Dado o mesmo empréstimo com atendimento da origem depois da volta, quando o dono chama `POST /api/team/moves/{id}/end` ("Encerrar agora"), então segue permitido (200/201 como hoje, barbeiro volta); o atendimento da origem continua marcado.
- AC5: Dado um empréstimo sem nenhum atendimento da origem, quando o dono torna definitivo, então sucesso como hoje (`status = made_permanent`).
- AC6: Dado o dono de outra marca ou um barbeiro da equipe, quando chama `extend`/`make-permanent`, então 404 / 403 como hoje (nada de novo vaza: a lista só sai para o dono da marca do empréstimo).
- AC7: Dado o código novo, quando `php artisan test`, `pint --test` e `ArchitectureTest` rodam, então verdes.

**O que fazer**
1. `Schedule/Data/StaffBookingsQueryData.php:12` ganha um limite superior opcional (ex.: `?string $until = null`, inclusive) e `Schedule/Actions/ListUpcomingStaffBookings.php:21-24` aplica `date <= until` quando vier; sem o campo, comportamento idêntico ao de hoje (`MoveStaff.php:87`, `ReturnFromLoan.php:42` não mudam).
2. `Orchestrator/StaffMove/Actions/ManageLoan.php`: em `extend` (`:37-43`), depois de validar a data como hoje (Q4), listar os atendimentos da ficha de origem no tenant de origem (`currentTenant->run($loan->from_tenant_id, ...)`, padrão `ReturnFromLoan.php:42`) com `until = nova data`; se houver, `throw new StaffHasUpcomingAppointmentsException($upcoming)`. Em `makePermanent` (`:58-61`), o mesmo sem limite. `end` não muda. Dependência por construtor: `ListUpcomingStaffBookings` (Orchestrator pode importar Schedule).
3. Não alterar `ExtendLoan`/`MakeLoanPermanent` (Team não importa Schedule).

**Arquivos que pode tocar** (sob `/home/user/linkcut/backend/src/Domain/`)
- `Schedule/Data/StaffBookingsQueryData.php`, `Schedule/Actions/ListUpcomingStaffBookings.php`
- `Orchestrator/StaffMove/Actions/ManageLoan.php`
- `Orchestrator/StaffMove/Tests/Feature/LoanOriginGuardTest.php` (novo)

**Não tocar**
- `ArchitectureTest.php`; `Team/Actions/ExtendLoan.php`, `MakeLoanPermanent.php`, `CloseLoan.php`; `ReturnFromLoan.php`, `MoveStaff.php`, `EndDueLoans.php`; `StaffHasUpcomingAppointmentsException.php` (reaproveitada como está); T1; `frontend/**`; migrations; testes existentes; qualquer `.env*`.

**Testes exigidos** (AAA, mesmo molde do `LoanTest.php:114-133` para criar o `BookingRequest` na unidade de origem com `currentTenant->run($owner->tenant_id, ...)`)
- `LoanOriginGuardTest::test_extending_over_a_booking_of_the_origin_row_is_refused_with_the_list` (AC1; `assertStatus(409)`, `code`, `data.appointments.0.date`, `ends_on` inalterado)
- `LoanOriginGuardTest::test_extending_short_of_the_origin_booking_still_works` (AC2)
- `LoanOriginGuardTest::test_making_the_loan_permanent_is_refused_with_any_origin_booking` (AC3)
- `LoanOriginGuardTest::test_ending_the_loan_now_is_still_allowed_with_origin_bookings` (AC4)
- `LoanOriginGuardTest::test_making_permanent_without_origin_bookings_still_works` (AC5)
- `LoanOriginGuardTest::test_another_brand_owner_and_a_team_barber_get_no_list` (AC6)
- Existentes verdes sem edição: `LoanTest` (`:71-96` estender/definitivo sem atendimento na origem, `:114`), `MoveStaffTest`, `ArchitectureTest` (AC7).

**Gates:** G1, G2, G5, G6, G9, G10. G3 n.a. (front intocado). G4 n.a. G7 n.a. (rota de dono, sem endpoint novo; uma consulta a mais por estender/definitivo, fora de rota pública; sem entrada nova no `QueryBudgetTest`, justificar). G8 n.a. (smoke na T4). G6: AC6 prova que a lista não vaza entre marcas.

**Pronto quando**
- `vendor/bin/pint --test` limpo; `php artisan test src/Domain/Orchestrator/StaffMove/Tests/Feature/LoanOriginGuardTest.php` verde; `--filter=LoanTest`, `--filter=MoveStaffTest`, `--filter=ArchitectureTest` verdes; `php artisan test` completo verde.
- `git diff --stat` só com os arquivos acima.

---

## T3 — Aviso na tela (P3) · P · 0,5 dia · depois da T2 · ✅ (09/12, 0c3165e)
**ACs literais que entrega**
- AC1: Dado o passo "Filial e tipo" do `MoveStaffSheet` com "Empréstimo" marcado, então o aviso diz (texto a fixar em `pt-BR.ts`, com `{unit}` = origem): no dia seguinte ao último dia ele volta para {origem}, a agenda dele lá já fica aberta para clientes a partir dessa data, então deixe uma folga na data de fim.
- AC2: Dado o resumo (último passo) do `MoveStaffSheet` com empréstimo, então o mesmo aviso aparece.
- AC3: Dado "Movimentos ativos" com um empréstimo, então o mesmo aviso aparece no cartão desse empréstimo (e não há aviso de empréstimo na transferência).
- AC4: Dado "Movimentos ativos" com um empréstimo, quando o dono salva uma nova data de fim e a API responde 409 `STAFF_HAS_UPCOMING_APPOINTMENTS` com a lista, então a tela mostra o erro e a lista de atendimentos (`dd/mm HH:MM`) e o empréstimo não muda; o mesmo para "Tornar definitivo".
- AC5: Dado o texto novo, então vem de `frontend/src/i18n/pt-BR.ts` (nenhuma string solta nos `.vue` do diff) e substitui o `autoReturn` atual de `pt-BR.ts:1019-1020` nos três lugares (`MoveStaffSheet.vue:174`, `:205` e `BrandMovesCard.vue:71`).
- AC6: Dado o front, quando `npm run typecheck`, `npx vitest run` e `VITE_API_URL=/api npm run build` rodam, então verdes.

**O que fazer**
1. `frontend/src/i18n/pt-BR.ts:1019-1020`: reescrever `staffMove.autoReturn` com o aviso da decisão (mantendo o "volta sozinho" e o e-mail que o texto de hoje já diz, ou reduzindo: a redação final é do implementador, dentro do que a seção 2 da decisão manda: dia seguinte ao último dia, agenda da origem aberta, folga na data de fim). `:1001` (`loanHint`) só se precisar de coerência.
2. As três chamadas atuais de `staffMove.autoReturn` já passam `{unit}`; manter a chave (menos arquivos tocados) ou trocar o nome nas três juntas.
3. A recusa do 409 já funciona em `BrandMovesCard.vue:36-49`; só provar com teste (AC4). Texto do erro (`pt-BR.ts:893`) não muda (Q3).
4. Trocar o texto antigo no teste existente `MoveStaff.test.ts:172` é a única edição permitida em teste existente (o assert acompanha o texto novo).

**Arquivos que pode tocar** (sob `/home/user/linkcut/frontend/src/`)
- `i18n/pt-BR.ts`, `Domain/Team/MoveStaffSheet.vue`, `Domain/Team/BrandMovesCard.vue`
- `Domain/Team/__tests__/MoveStaff.test.ts` (novos casos e o assert de `:172`); `Domain/Team/__tests__/TeamView.test.ts` só se um caso do aceite da decisão precisar dele (os testes de empréstimo vivem em `MoveStaff.test.ts`, que já renderiza `TeamView`)

**Não tocar**
- `backend/**`; `staffMove.api.ts` (já tem `blockingAppointments`); `types/apiErrorCode.ts`; `useApiErrors.ts`; componentes do `components/ui`; outros textos de `pt-BR.ts`; qualquer `.env*`.

**Testes exigidos** (Vitest, Arrange/Act/Assert, `installApi`/`renderWithPlugins`/`signIn('owner')` como `MoveStaff.test.ts:129-174`)
- `MoveStaff.test.ts › the loan step and the summary warn that the origin agenda reopens the day after the last day` (AC1 e AC2; marca "Empréstimo", lê o aviso no passo 1 e no resumo)
- `MoveStaff.test.ts › a loan in "Movimentos ativos" warns about the reopened agenda` (AC3; ajusta/substitui o de `:164`) e afirma que a transferência (`:149`) não mostra o aviso
- `MoveStaff.test.ts › extending or making permanent over origin bookings shows the refusal with the list` (AC4; `installApi` responde 409 com `envelope('STAFF_HAS_UPCOMING_APPOINTMENTS', 409, { appointments: [...] })` como `:111`; afirma a lista na tela e que nenhuma chamada seguinte muda a lista de movimentos)
- AC5: busca por string solta nos `.vue` do diff (G6).

**Gates:** G1 e G2 n.a. se só front (rodar `pint --test` por G9 não é necessário; backend intocado: `git diff --stat backend/` vazio). G3 (`npm run typecheck`, `npx vitest run`, `VITE_API_URL=/api npm run build`), G5, G6 (strings em `pt-BR.ts`), G9, G10. G4 n.a. G7 n.a. (sem rota nova nem página pública). G8 n.a. na nuvem: roteiro de smoke anotado para o dono (T4).

**Pronto quando**
- `npm run typecheck`, `npx vitest run src/Domain/Team/__tests__/MoveStaff.test.ts`, `npx vitest run` completo e `VITE_API_URL=/api npm run build` verdes.
- `git diff --stat` só com os arquivos acima.

---

## T4 — Fechamento (P4) · P · 0,25 dia · por último · ✅ (09/12, registros)
**ACs literais que entrega**
- AC1: Dado T1-T3 ✅ na `main`, quando as suítes completas rodam (`php artisan test` com `ArchitectureTest` e `QueryBudgetTest`, `vendor/bin/pint --test`, `npm run typecheck`, `npx vitest run`, `VITE_API_URL=/api npm run build`), então tudo verde, com as saídas anotadas.
- AC2: Dado o roteiro de smoke G8 (abaixo), então está escrito no `00-status.md` para o dono (G8 = n.a. na nuvem: sem navegador/stack) e `09-relatorio.md` existe com o que foi feito, commits, gates e perguntas.
- AC3: Dado o módulo fechado, então os registros estão atualizados: painel `docs/planos/README.md` (com previsão pelo ritmo real + 30%), `00-status.md`, seção 7 da decisão `0009`, `docs/decisoes/README.md`, `docs/proximos-passos.md`, `docs/planos/_registros/feitos.md` e `alucinacoes.md`.

**Roteiro de smoke G8 (dono, navegador, 375 px e desktop; logins do `make seed`)**
1. Como dona da conta demo (`dona@cortefino.app`, marca com 2 filiais): "Minha equipe" → mover um barbeiro como "Empréstimo" até uma data próxima; ver o aviso no passo "Filial e tipo" e no resumo.
2. Em "Movimentos ativos": ver o aviso no empréstimo.
3. Abrir a página pública da origem (sem login): escolher "Qualquer um" e um serviço do barbeiro; conferir que o barbeiro entra nos horários só depois do último dia (não aparece até a data de fim) e fazer um pedido para o dia seguinte ao fim.
4. Voltar a "Movimentos ativos": "Estender" com uma data que cubra esse pedido → recusa com a lista do atendimento; "Tornar definitivo" → recusa com a lista; "Encerrar agora" → funciona.
5. Anotar o que a tela mostra, e se o barbeiro aparece no seletor de barbeiros (Q1).

**O que fazer:** só docs em `docs/planos/agendar-na-origem/`, os registros listados e a decisão (seção 7); nenhum código.
**Arquivos que pode tocar:** `docs/planos/agendar-na-origem/00-status.md`, `09-relatorio.md`, `docs/planos/README.md`, `docs/decisoes/0009-*.md` (só seção 7), `docs/decisoes/README.md`, `docs/proximos-passos.md`, `docs/planos/_registros/feitos.md`, `docs/planos/_registros/alucinacoes.md`.
**Não tocar:** código (`backend/**`, `frontend/**`); seções 1-6 da decisão; `.env*`.
**Gates:** G2 e G3 (regressão completa), G9, G10 (revisor lê o relatório e a regressão). G1, G4, G7 n.a. (sem mudança de código; os de T1-T3 já rodaram). G8 n.a. com roteiro acima.
**Pronto quando:** AC1-AC3 e todas as tarefas ✅; só então o módulo fecha.

---

## Resumo de esforço
T1 M 1 dia · T2 P 0,5 dia · T3 P 0,5 dia · T4 P 0,25 dia · total ~2,25 dias. Limite de uma tarefa por disparo (a T3 e a T4 podem fechar no mesmo disparo se a T3 for ≤ ½ dia).
