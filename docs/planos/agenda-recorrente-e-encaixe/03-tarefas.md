# Agenda: criar pelo painel, recorrente, encaixe e exceções — tarefas
Spec: `docs/planos/agenda-recorrente-e-encaixe/02-spec.md` (aprovada, 2026-12-07). Decisão: `docs/decisoes/0011-agenda-criar-pelo-painel-serie-encaixe-excecoes.md` (rascunho em `04-decisao-rascunho.md`). Executor: `linkcut-implementador`. Gates: `.claude/skills/linkcut-orquestrador/references/gates.md`. Cada tarefa pára ao terminar e só segue após revisão (G10).

Todos os caminhos são relativos a `/home/douglas/Documentos/Projeto/linkcut`. Siglas: `B/` = `backend/src/Domain/`, `F/` = `frontend/src/`. Código em inglês; texto de tela só em `F/i18n/pt-BR.ts` (G6). Os ACs são literais da spec (seção 4); o número do AC é o da spec.

Comandos de pronto (sem Docker; com Docker use os alvos do `Makefile`):
- Backend: `cd backend && vendor/bin/pint --test && php artisan test` (G1, G2). Para iterar: `php artisan test --filter=<Classe>`.
- Frontend: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build` (G3).
- G4 só se a tarefa adicionar dependência (nenhuma prevista).
- Em todas: G9 (`git status --short`, `git diff --stat`: só arquivos da tarefa), G10. Testes em AAA. Todo teste de leitura ou escrita por tenant/unidade inclui o caso "outro tenant/unidade não vê e não altera" (G6). Privacidade 0004: todo teste de barbeiro cobre "sem `see_unit_agenda` não enxerga o colega" quando houver leitura, e "não age no colega" quando houver escrita.

## Revisão do plano (18/12, antes da T6)
Tarefas pendentes (T6 a T17) conferidas contra a spec e o código. Ajustes feitos neste arquivo (o detalhe está em cada tarefa, marcado "Revisão 18/12"):
1. T3, T4, T5: a linha "Status" do corpo dizia ⏳ com o título ✅; corrigida.
2. T6: o front não usa `errors.api.<CÓDIGO>`. O código da API vira chave em `F/composables/useApiErrors.ts:5-59` e o código é declarado em `F/types/apiErrorCode.ts:2-61`; as chaves de `errors.api` são camelCase (`F/i18n/pt-BR.ts:944-998`). Os dois arquivos entraram na lista da T6, com os códigos que faltavam (`BOOKING_FORBIDDEN`, `SERVICE_NOT_FOUND`, `STAFF_NOT_BOOKABLE` não existem no front).
3. T6: `F/__tests__/router.test.ts` não existe; o teste de rota passou a ter arquivo certo (molde `F/Domain/Identity/__tests__/auth.guard.test.ts:9-13`).
4. T6: contrato real das três rotas escrito na tarefa (campos conferidos nos Data), origem da lista de profissionais e de serviços, e permissão de exportar `toRequest` de `booking.api.ts` (hoje privado, `booking.api.ts:25`).
5. T6: comando de pronto passou a rodar o Vitest inteiro (os testes de rota e de `useApiErrors` ficam fora de `src/Domain/Schedule`).
6. T7: `StaffPicker` já tem `showAny` (`StaffPicker.vue:10,31`) e `BaseSheet.vue` já existe; as duas conferências viraram instrução. Estados da spec seção 6 ganharam AC e teste. O botão de entrada saiu daqui (ver 7).
7. T8: recebeu o botão "Novo agendamento" (AC-T7a virou AC-T8b), para a T7 caber em 1 dia; o mapeamento de `is_fit_in`/`series_id` ganhou caminho e teste certos.
8. T9: códigos do 404 e padrão de "nada gravado" da T3 escritos; provider do AC15 com arquivo.
9. T10: `ChangeBookingStatus` é por id (`ChangeBookingStatus.php:18`); a conferência virou instrução (laço).
10. T11: `cancelSeries` saiu (fica só na T16, estava nas duas); tradução do motivo da ocorrência pulada ganhou arquivo e teste.
11. T12: referências de código acrescentadas (rota, ordem da autorização, molde do conflito).
12. T13: linhas de `ShowAvailability` atualizadas (o arquivo mudou); pasta de teste unitário anotada como nova.
13. T14: o AC-T14a testava uma tela que o barbeiro não abre; teste corrigido. Dependência da T6 acrescentada.
14. T15: linhas do front atualizadas; a dúvida de fronteira foi resolvida no código; G7 concreto.
15. T16: dependências T7 e T11 acrescentadas; grade conferida como ausente; status "aguardando 0007" na tabela.
16. T17: testes dos ACs com arquivo e asserção.

### Perguntas (P1 e P6 abertas; P2 a P5 decididas pela rotina em 18/12)
Nenhuma bloqueia a T6. P2 a P5 foram decididas pela rotina em 18/12 (revisáveis; registro em `docs/planos/_registros/decisoes.md`): P2, P3 e P4 viraram a tarefa nova T7a (backend, antes da T7) e P5 virou o AC-T7c da T7. P1 e P6 seguem abertas.
- **P1 (escopo, corte 2).** A spec (seção 3, item 8) pede "Cancelar série" com "Avisar no WhatsApp" no front, mas o único AC de tela é o AC88, na folha da grade (T16), que depende da 0007. A 0007 está com as 11 tarefas ⏳ (`docs/planos/agenda-em-grade/00-status.md:5`) e não há `AgendaGridView` em `frontend/src`. Sem a grade, o corte 2 entrega cancelar série só pela API. Opções: (a) aceitar e esperar a 0007; (b) tarefa nova de tela para cancelar série fora da grade (precisa de AC novo na spec).
- **P2 (já aberta no painel).** `ListPanelFreeTimes.php:38` chama `FindStaffById` sem `bookableOn` e não aplica a cobertura de serviço da 0006: a lista de horários pode oferecer o que `POST schedule/appointments` recusa (`STAFF_NOT_FOUND` ou `STAFF_SERVICE_UNAVAILABLE`). Corrigir no backend antes da T7, ou a T7 só trata o erro (AC82)?
  - **Decidido pela rotina 18/12 (revisável):** corrigir no backend, na T7a. `GET schedule/free-times` passa a buscar o profissional com `bookableOn` da data e a conferir a cobertura de serviço, com as mesmas respostas da criação (`STAFF_NOT_FOUND`, `STAFF_SERVICE_UNAVAILABLE`). A T7 continua mostrando o erro pelo AC82. Motivo: a criação já faz as duas checagens (`B/Orchestrator/CreateAppointment/Actions/CreateAppointmentByStaff.php:72` e `:84-86`) e a lista não (`ListPanelFreeTimes.php:38` e `:42-43`); sem isso a dona escolhe um horário e só descobre a recusa ao tocar "Agendar".
- **P3 (revisão da T4, MENOR 1).** Encaixe que passa da meia-noite (`time = 23:30`, serviço de 60 min) grava `ends_at` menor que `starts_at`. Recusar, limitar a 23:59 ou aceitar? Afeta o campo de hora livre do AC79.
  - **Decidido pela rotina 18/12 (revisável):** recusar com `SLOT_UNAVAILABLE` e nada gravado, na T7a (o encaixe precisa terminar até 23:59 do mesmo dia). Sem código de erro novo e sem validação no front: o campo de hora do AC79 fica livre e a recusa aparece pelo AC82. Motivo: `ends_at` é calculado só em `H:i` (`B/Schedule/Actions/CreateBookingRequest.php:27`) e a reserva do horário compara `starts_at`/`ends_at` dentro do mesmo `date` (`B/Schedule/Models/BookingRequest.php:87`), então um encaixe 23:30 a 00:30 não reservaria o horário (contra o AC36). Limitar a 23:59 mudaria a duração do catálogo, que a spec deixa fora do MVP (`02-spec.md:60`).
- **P4 (revisão da T5, MENOR 2).** A sugestão de cliente traz o e-mail do agendamento mais recente, mesmo vazio. Usar o e-mail não vazio mais recente? Afeta o preenchimento do AC80.
  - **Decidido pela rotina 18/12 (revisável):** sim, na T7a. Nome e WhatsApp continuam os do agendamento mais recente; o e-mail passa a ser o não vazio mais recente do mesmo WhatsApp, lido dentro do mesmo tenant e do mesmo escopo de agenda (0004). Sem migração e sem índice (o índice da busca é decisão do dono, R11). Motivo: a busca pega a linha de maior id por WhatsApp (`B/Schedule/Actions/SearchBookingClients.php:41-46`) e devolve o e-mail dela (`:55`); como o e-mail é opcional (D2 = B), um agendamento novo sem e-mail apaga a sugestão e o próximo sai sem lembrete (R6).
- **P5 (privacidade de preço).** `ServiceCard` mostra o preço (`ServiceCard.vue:12`) e o painel esconde valores do barbeiro sem `seePrices` (`DashboardView.vue:50`). A spec não diz se o barbeiro sem essa chave vê preço na tela de agendar. Esconder o preço para ele, ou mostrar?
  - **Decidido pela rotina 18/12 (revisável):** esconder; virou o AC-T7c da T7 (só front, sem backend). Motivo: a API já zera os campos de dinheiro para o barbeiro sem `see_prices` em toda resposta JSON (`backend/bootstrap/app.php:50`; `backend/app/Http/Middleware/RedactMoneyForStaff.php:58` e `:121-122`, decisão 0001 P3 citada na linha 18), então o `price_in_cents` dos serviços chega `null` e o `ServiceCard` mostraria "R$ 0,00" (`F/Domain/Schedule/ServiceCard.vue:12,42`; `F/utils/currency.ts:4-5`). "Mostrar" exigiria abrir exceção no middleware, contra a decisão 0001.
- **P6 (série e cliente global).** Na T3 o cliente global passou a ser criado dentro da transação, depois da checagem de horário, para o "nada é gravado" (`00-status.md`, linha da T3). O AC48 só fala de agendamento e `booking_series`. A série segue o mesmo padrão (nenhum `Client` criado quando todas as ocorrências falham)? A T9 está escrita assumindo que sim; confirmar.
  - **Decidido pela rotina 19/12 (revisável):** sim. A série segue o padrão da T3: o `Client` global só é resolvido dentro da transação, depois de haver ao menos uma ocorrência livre; se todas falham (AC48), nenhum `Client`, nenhum agendamento e nenhuma `booking_series`. Motivo: o "nada é gravado" da T3 (`00-status.md`, linha da T3) vale para qualquer recusa do pedido inteiro, e um `Client` órfão criado por um pedido recusado é dado pessoal gravado sem uso (LGPD).

Decidido pela rotina (revisável), porque a spec já responde:
- **R-a.** O formulário não envia `client_notes`. O `CreateAppointmentData` aceita o campo (`CreateAppointmentData.php:41-42`), mas o AC78 fixa o "corpo exato" com oito campos, sem ele.
- **R-b.** `client_email` vazio vai como `null` (D2 = B; `CreateAppointmentData.php:39-40` é `Nullable`).

## Ordem e dependências
| # | Spec | Tarefa | Esforço | Depende de | Corte | Status |
|---|---|---|---|---|---|---|
| T1 | B1 | Migrations, Data e `CreateBookingRequest` estendidos, exceções novas | 0,75 d | nada | 1 | ✅ |
| T2 | B2 | `StaffSlotCheck` extraído + `GET schedule/free-times` | 1 d | T1, **0004 aplicada**, **0005 aplicada** | 1 | ✅ |
| T3 | B3 | `POST schedule/appointments` (cliente, status, avisos, push) | 1 d | T2 (0004 e 0005 por herança) | 1 | ✅ |
| T4 | B4 | Encaixe (`fit_in`) e flag nas listas | 0,5 d | T3 | 1 | ✅ |
| T5 | B5 | `GET schedule/clients` (busca no escopo da 0004) | 0,5 d | T1, **0004 aplicada** | 1 | ✅ |
| T6 | F1 | Front base: rota, api/store/model, i18n, códigos de erro | 0,75 d | contrato de T2, T3, T4, T5 (aplicadas) | 1 | ✅ (18/12, `27dc893`) |
| T7a | (P2, P3, P4) | Ajustes de backend antes da tela: horários livres iguais à criação, encaixe até 23:59, e-mail da sugestão | 0,5 d | T2, T4, T5 (aplicadas) | 1 | ✅ (18/12, `73914c9`) |
| T7 | F2 | `AppointmentNewView` (avulso, encaixe, busca, resultado) | 1 d | T6, T3, T4, T5, T7a | 1 | ✅ (18/12, `4ba9c04`) |
| T8 | F6a | Entrada no painel, rótulo "Encaixe" no cartão de hoje e G8 do corte 1 | 0,5 d | T7 | 1 | ✅ (19/12, `9bb9be0`) |
| T9 | B6 | `POST schedule/appointments/series` | 1 d | T3 (T4 para AC38) | 2 | ✅ (19/12, `9647fc1`) |
| T10 | B7 | `POST schedule/series/{id}/cancel` | 0,75 d | T9, **0004 aplicada** | 2 | ✅ (19/12, `a63e742`) |
| T11 | F3 | Front da série | 1 d | T7, T9 | 2 | ✅ |
| T12 | B8 | Exceção de jornada: backend (tabela, Actions, rotas) | 1 d | **0005 aplicada** (mesmo `ManageStaffSchedule`) | 3 | ✅ (20/12, 8b26ed6) |
| T13 | B9 | `HoursForDate` ligado à disponibilidade, pedido público e painel | 1 d | T12, T2 | 3 | ✅ (20/12, 8728e57) |
| T14 | F4 | Seção "Horário por período" | 0,75 d | T12, T6 (chave do erro) | 3 | ✅ (20/12, bcceebd) |
| T15 | B10 | F60: `services_off_grid` e aviso | 0,5 d | nada | 3 | ✅ (21/12, `3b6d41c`) |
| T16 | F5 | Integração com a grade da 0007 | 0,75 d | **0007 T8, T9 e T10 aplicadas**, T10, T4, T7, T11 | 3 | ⏳ (aguardando 0007) |
| T17 | F6b | Acabamento, G8 completo, a11y | 0,5 d | todas as anteriores (T16 só se a 0007 existir) | 3 | ✅ |

Total cerca de 13,75 dias (13,25 + 0,5 da T7a, criada em 18/12). Cortes: 1 (T1 a T8, com a T7a: 6,5 d), 2 (T9 a T11: 2,75 d), 3 (T12 a T17: 4,5 d). Cada corte funciona sozinho: ao fim do corte 1 a dona agenda e faz encaixe; ao fim do 2, repete (cancelar série fica na API até a T16, ver P1); ao fim do 3, exceção por período, aviso F60 e a grade.

Regras duras de dependência (parar e avisar o orquestrador se a condição faltar; não improvisar):
- **0004** (`docs/decisoes/0004-privacidade-da-agenda-do-barbeiro.md`, `docs/planos/privacidade-agenda-barbeiro/`): antes de T2, T3, T5 e T10. Se `ResolveAgendaScope`/`AgendaScopeData`/`AssertCanActOnBooking` não existirem no código, parar. T1 pode andar sem ela. Conferido em 18/12: existem em `B/Orchestrator/StaffAgenda/Actions/`.
- **0005** (`docs/planos/bloqueios-e-disponibilidade/`): antes de T2 (`available_weekdays` do serviço na checagem de horário, e a chave `manage_own_blocks`) e de T12 (mesmo arquivo `ManageStaffSchedule.php`). Se a pasta ou o código da 0005 não existir, só T1 e as telas puras de T6 andam. Conferido em 18/12: `ManageStaffSchedule.php` existe com `ensureOwner` (linhas 162-169).
- **0007** (`docs/planos/agenda-em-grade/`): não bloqueia nada, exceto T16. Se a 0007 T2 (`ListStaffDayScheduleForStaff`) existir antes de T13, a T13 a troca para `HoursForDate`; se vier depois, quem a executar usa `HoursForDate` (R1 da spec). Este módulo não edita o plano da 0007. Se a 0007 T8 a T10 não estiverem aplicadas, T16 fica "aguardando 0007" e o módulo fecha sem ela (T17 sem os passos da grade). Conferido em 18/12: a grade não existe no código; só `F/components/ui/BaseSheet.vue` está lá.
- 0008 e 0009: sem dependência. Reconferir os testes de AC14 e AC47 quando a 0009 for aplicada (R12).
- Paralelo possível: T15 com qualquer outra; T6 com T3 depois do contrato; T12 com T9.

---

## T1. Migrations, Data e `CreateBookingRequest` estendidos · ✅ (17/12, 979c063)
Esforço 0,75 d. Dependência: nenhuma. Status ✅.
Objetivo: base de dados e de tipos para criar agendamento com status, encaixe, série e autor, sem mudar o link público.
ACs literais (da spec; os testes de endpoint vêm nas T3, T4 e T9):
- AC-T1a (técnico, deriva de R8): "Dado o pedido público, quando `RequestBooking` cria, então a linha nasce `pending`, `is_fit_in = false`, `series_id` e `created_by_user_id` nulos." Teste: `B/Schedule/Tests/Feature/CreateBookingRequestTest::test_default_is_pending_and_not_a_fit_in` e os testes atuais do público passam sem alteração.
- AC-T1b (técnico): "Dado `NewBookingRequestData` com `client_id = null` e `status = confirmed`, então `CreateBookingRequest` grava `client_id` nulo e `status = confirmed`; `series_id`, `is_fit_in` e `created_by_user_id` são gravados quando informados." Teste: `CreateBookingRequestTest::test_accepts_status_fit_in_series_and_author`.
- AC37 (base, parte de dados): "um encaixe ... o item traz `is_fit_in = true` (campo novo e aditivo em `BookingRequestData`) e agendamentos comuns trazem `false`." Aqui só o campo existe no Data (`is_fit_in = false`, `series_id = null` por padrão); a listagem é provada na T4. Teste: `B/Schedule/Tests/Feature/BookingRequestDataTest::test_new_fields_are_additive` (os campos antigos continuam com os mesmos valores).
- AC-T1c (isolamento): "Dado `booking_series` de outra unidade, quando a unidade A lê, então não vê (TenantScope)." Teste: `B/Schedule/Tests/Feature/BookingSeriesTest::test_series_of_another_tenant_is_invisible`.
Arquivos:
- Criar `backend/database/migrations/2026_12_<dd>_<hhmmss>_create_booking_series_and_booking_request_flags.php` (`booking_series` e colunas `series_id`, `is_fit_in`, `created_by_user_id` em `booking_requests`, índices; definição na spec seção 5).
- Criar `B/Schedule/Models/BookingSeries.php` (`BelongsToTenant`), e sua factory se o padrão do domínio tiver.
- Editar `B/Schedule/Models/BookingRequest.php` (`fillable`, `casts`; linhas 17-37), `B/Schedule/Data/NewBookingRequestData.php`, `B/Schedule/Data/BookingRequestData.php`, `B/Schedule/Actions/CreateBookingRequest.php` (linhas 26-45).
- Criar `B/Schedule/Exceptions/DateInThePastException.php`, `FitInNotAllowedException.php`, `SeriesNotFoundException.php` (códigos `DATE_IN_THE_PAST` 422, `FIT_IN_NOT_ALLOWED` 403, `SERIES_NOT_FOUND` 404; padrão de `BookingForbiddenException`).
- Criar os testes acima em `B/Schedule/Tests/Feature/`.
- Conferir (R5): os testes da 0004 AC12 e de listagem existentes usam subconjunto do corpo ou igualdade exata de `BookingRequestData`? Se igualdade exata, ajustar só esses testes e registrar `arquivo:linha` no relatório.
- Conferir e registrar: a `lang` do envelope tem a mensagem dos três códigos novos (como as exceções existentes têm); criar as chaves se o padrão exigir.
Não tocar: `B/Orchestrator/PublicBooking/**` (`RequestBooking` segue chamando com argumentos nomeados), controllers, rotas, frontend, qualquer arquivo da 0004/0005.
Testes exigidos (PHPUnit, AAA): os acima; `ArchitectureTest` verde; testes atuais de `PublicBooking` verdes sem edição (regressão R8).
Gates: G1, G2, G5, G6, G9, G10; G3 n.a. (sem front); G7 n.a. (sem endpoint); G8 n.a.
Pronto: `cd backend && vendor/bin/pint --test && php artisan test`.

## T2. `StaffSlotCheck` extraído + `GET schedule/free-times` · ✅ (17/12, e71ee84)
Esforço 1 d. Dependência: T1, **0004 aplicada** e **0005 aplicada** (parar e avisar se faltarem). Status ✅.
Objetivo: uma única regra de "este horário é livre" para o público e o painel, e a consulta de horários do painel (sem janela, sem corte de "agora").
ACs literais:
- AC39: "Dado profissional, data e serviços, quando a dona chama `GET schedule/free-times`, então vem a lista de horários livres pela mesma regra do público (jornada do dia, intervalo, bloqueios, agendamentos, férias, `available_weekdays`) e `is_open`." Teste: `B/Orchestrator/CreateAppointment/Tests/Feature/PanelFreeTimesTest::test_returns_the_free_times_of_the_day`.
- AC40: "Dado data futura dentro da janela do público e a mesma regra, quando se compara com `GET public/{slug}/availability` do mesmo profissional, então os horários coincidem (a única diferença é janela e "agora")." Teste: `PanelFreeTimesTest::test_matches_the_public_availability`.
- AC41: "Dado dia fechado, quando consultado, então `times = []` e `is_open = false`." Teste: `PanelFreeTimesTest::test_closed_day_has_no_times`.
- AC42: "Dado barbeiro consultando outro profissional, então 403 `BOOKING_FORBIDDEN`; profissional de outra unidade, 404." Teste: `PanelFreeTimesTest::test_scope_and_tenant`.
- AC43: "Dado a chamada com 1 e com 5 profissionais na unidade, quando contadas as consultas, então o número é igual (a rota lê um profissional por vez; o orçamento é por chamada)." Teste: `backend/tests/Feature/QueryBudgetTest.php::test_panel_free_times_query_count_is_constant`.
- AC6 (base, horário de hoje): "Dado hoje com hora já iniciada (D7 = B), quando se cria um horário livre dentro da jornada, então é criado." Aqui: a lista de hoje inclui horários já iniciados dentro da jornada. Teste: `PanelFreeTimesTest::test_started_times_of_today_are_listed` (a criação é provada na T3).
- AC7 (base): a lista não aplica `booking_window_days`. Teste: `PanelFreeTimesTest::test_ignores_the_public_booking_window`.
- AC15 (parte): "Dado sem login, quando chama a rota nova, então 401." Teste: `PanelFreeTimesTest::test_requires_authentication`.
- Regressão (AC-T2a): "Dado a extração, então todos os testes atuais de disponibilidade e de pedido público passam sem alteração." Rodar `php artisan test --filter=PublicBooking` antes e depois da extração e anotar as duas saídas.
Arquivos:
- Criar `B/Orchestrator/PublicBooking/Support/StaffSlotCheck.php` (regra hoje privada em `RequestBooking::candidate`, `RequestBooking.php:152-198`) e fazer `RequestBooking` usá-la sem mudar o comportamento.
- Criar `B/Orchestrator/CreateAppointment/Actions/ListPanelFreeTimes.php`, `Data/PanelFreeTimesQueryData.php`, `Data/PanelFreeTimesData.php`, `Controllers/CreateAppointmentController.php` (fino), `Routes/api.php` (`GET schedule/free-times`, `auth:api` + `tenant`); conferir como os `Routes/api.php` do Orchestrator são carregados (`B/Orchestrator/CompleteAppointment/Routes/api.php:8` é o molde) e se a pasta nova entra sem registrar.
- Autorização: dona qualquer profissional; barbeiro só o próprio (critério de `B/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:87-101` + tenant do `StaffData`; falha fechada sem registro de equipe).
- Editar `backend/tests/Feature/QueryBudgetTest.php` (um caso novo).
- Criar os testes em `B/Orchestrator/CreateAppointment/Tests/Feature/` e, se a fixture de barbeiro com usuário da 0004 (`ScheduleFixtures::barberStaff`) existir, usá-la.
Não tocar: `ShowAvailability.php` (T13), `HoursForDate`/exceções (T12 e T13), `CreateBookingRequest` além do que a T1 fez, frontend, arquivos da 0004/0005.
Testes exigidos (PHPUnit, AAA): os acima; isolamento por tenant (AC42); privacidade 0004 (barbeiro não consulta colega); `ArchitectureTest` e `QueryBudgetTest` verdes.
Gates: G1, G2, G5, G6, G7, G9, G10. G7: endpoint novo no `QueryBudgetTest` (AC43) e, como a rota pública `RequestBooking` foi tocada pela extração, k6 `loadtest/public.js` contra `docs/performance.md` (p95 21 ms página, 15 ms horários); stack fora = tarefa fecha "com ressalva" e registra o comando. G3 n.a.; G8 n.a.
Pronto: `cd backend && vendor/bin/pint --test && php artisan test`.

## T3. `POST schedule/appointments` · ✅ (17/12, 577663f)
Esforço 1 d. Dependência: T2 (e, por herança, 0004 e 0005). Status ✅.
Objetivo: a dona (e o barbeiro, na própria agenda) cria agendamento `confirmed` com cliente, com os avisos de F124 e D5. Sem encaixe (T4).
ACs literais:
- AC1: "Dado a dona e um profissional ativo com horário livre dentro da jornada, quando ela chama `POST schedule/appointments` com serviços, data, hora e cliente, então 201 com `BookingRequestData` em `status = confirmed`, `staff_id`, duração e `ends_at` calculados pelo catálogo, `tenant_id` da unidade e `created_by_user_id` dela." Teste: `B/Orchestrator/CreateAppointment/Tests/Feature/CreateAppointmentByStaffTest::test_owner_creates_a_confirmed_appointment`.
- AC2: "Dado um horário que já tem agendamento bloqueante (pendente, confirmado ou concluído) do mesmo profissional, quando se tenta criar sem encaixe, então erro `SLOT_UNAVAILABLE` e nada é gravado." Teste: `::test_overlapping_booking_is_refused`.
- AC3: "Dado horário fora da jornada, dia fechado, dentro do intervalo (break), dentro de um bloqueio ou em dia não permitido do serviço (`available_weekdays`, 0005), quando se tenta criar sem encaixe, então `SLOT_UNAVAILABLE`." Teste: `::test_outside_availability_is_refused` (provider com os cinco casos).
- AC4: "Dado férias da barbearia ativas na data, quando se tenta criar (com ou sem encaixe, D10 = A), então `SLOT_UNAVAILABLE`." Teste: `::test_vacation_blocks_creation` (a parte com encaixe é provada na T4).
- AC5: "Dado uma data anterior a hoje na hora da unidade (`TenantClock`), quando se cria, então 422 `DATE_IN_THE_PAST` e nada é gravado." Teste: `::test_past_date_is_refused`.
- AC6: "Dado hoje com hora já iniciada (D7 = B), quando se cria um horário livre dentro da jornada, então é criado." Teste: `::test_started_time_of_today_is_allowed`.
- AC7: "Dado `booking_window_days = 7` e data a 60 dias, quando a dona cria, então é criado (a janela é do link público, `RequestBooking.php:161`)." Teste: `::test_panel_ignores_the_public_booking_window`.
- AC8: "Dado um barbeiro com registro de equipe na unidade (D1 = B), quando cria para o próprio `staff_id`, então 201." Teste: `::test_barber_creates_on_own_agenda`.
- AC9: "Dado um barbeiro, quando cria para o `staff_id` de um colega da unidade, então 403 `BOOKING_FORBIDDEN` ... e nada é gravado." Teste: `::test_barber_cannot_create_for_a_colleague`.
- AC10: "Dado um barbeiro sem registro de equipe na unidade atual, ou com registro de outra unidade, quando cria, então 403 `BOOKING_FORBIDDEN` (falha fechada)." Teste: `::test_barber_without_staff_in_the_unit_is_refused`.
- AC11: "Dado `staff_id` ou `service_ids` de outra unidade/barbearia, quando se cria, então 404 (`StaffNotFoundException` / serviço não encontrado) e nada é gravado." Teste: `::test_never_uses_staff_or_service_of_another_tenant`.
- AC12: "Dado dois serviços escolhidos, quando se cria, então a duração e o preço somam e `service_ids`/`service_name` seguem o padrão do público." Teste: `::test_multiple_services_add_up`.
- AC13: "Dado dois pedidos para o mesmo horário e profissional, quando o segundo roda depois do primeiro, então recebe `SLOT_UNAVAILABLE`." Teste: `::test_second_request_for_the_same_slot_is_refused`.
- AC14: "Dado profissional emprestado cujo empréstimo termina antes da data, quando se cria para depois do fim, então 404 (`FindStaffById` com `bookableOn`)." Teste: `::test_loaned_staff_is_not_bookable_after_the_loan_ends`.
- AC15: "Dado sem login, quando chama qualquer rota nova, então 401." Teste: `::test_routes_require_authentication` (provider; as rotas das T2, T3, T4, T5 e T9 entram no provider quando existirem).
- AC16: "Dado o horário criado, quando a disponibilidade pública é consultada, então esse horário não é mais oferecido." Teste: `::test_created_booking_blocks_the_public_availability`.
- AC17: "Dado nome, WhatsApp válido e e-mail novo, quando a dona cria, então nasce um `Client` global sem senha e a linha guarda `client_id`, `client_email`, `client_name`, `client_whatsapp` (dígitos)." Teste: `::test_new_email_creates_a_global_client_without_password`.
- AC18: "Dado e-mail de um cliente que já existe (de outra barbearia), quando a dona cria com nome e WhatsApp diferentes, então o `Client` não é alterado, a linha guarda o nome digitado e a resposta não traz nenhum dado da conta do cliente além do que foi enviado." Teste: `::test_existing_global_client_is_linked_not_changed`.
- AC19: "Dado nome e WhatsApp sem e-mail (D2 = B), quando a dona cria, então 201 com `client_id = null` e `client_email = ''`, e nenhum e-mail é enviado." Teste: `::test_client_without_email_is_allowed_and_gets_no_email`.
- AC20: "Dado nome com menos de 2 caracteres, WhatsApp inválido (`WhatsappNumberRule`) ou e-mail inválido, quando se cria, então 422 com o erro no campo e nada é gravado." Teste: `::test_validates_client_fields` (provider).
- AC26: "Dado a dona criando para um barbeiro com usuário, quando a criação conclui, então o push vai ao `user_id` do barbeiro e não à dona (autor)." Teste: `::test_owner_author_is_not_notified_but_the_barber_is`.
- AC27: "Dado um barbeiro criando na própria agenda, quando conclui, então o push vai à dona da organização e não ao próprio barbeiro." Teste: `::test_barber_author_is_not_notified_but_the_owner_is`.
- AC28: "Dado um profissional sem `user_id` (barbeiro individual = dona), quando a dona cria, então nenhum push sai e não há erro." Teste: `::test_no_push_when_the_only_recipient_is_the_author`.
- AC29: "Dado o push, quando montado, então vai só para os `user_ids` calculados, com cliente, serviço, data e hora, e `url = /painel` (nunca para todos os aparelhos da unidade)." Teste: `::test_push_targets_only_the_computed_users`.
- AC30: "Dado cliente com e-mail e agendamento avulso, quando criado, então recebe o e-mail "confirmado" (`BookingEmailKind::Accepted`); sem e-mail, nada." Teste: `::test_single_booking_sends_the_accepted_email_when_the_client_has_one`.
- AC30b: "Dado cliente global com `emails_opted_out_at` preenchido, quando a dona o agenda por esse e-mail, então o agendamento é criado e nenhum e-mail nem push ao cliente sai." Teste: `::test_opted_out_client_gets_no_email`.
- AC31: "Dado um agendamento criado pelo painel com e-mail, quando chega a janela de lembrete, então entra em `ListRemindableBookings`." Teste: `::test_created_booking_is_reminded`.
Arquivos:
- Criar `B/Orchestrator/CreateAppointment/Actions/CreateAppointmentByStaff.php`, `Actions/NotifyStaffOfPanelBooking.php`, `Data/CreateAppointmentData.php` (campos e validação da spec seção 5); estender `Controllers/CreateAppointmentController.php` e `Routes/api.php` (`POST schedule/appointments`, 201).
- Usar sem editar: `FindStaffById` (com `bookableOn`), `AvailableTimes::services`, `FindOrCreateClient` (só com e-mail), `CreateBookingRequest`, `StaffSlotCheck` (T2), `TenantClock`, `NotifyUsers`, `BookingEmails`, `ListOptedOutClients` (`B/Client/Actions/ListOptedOutClients.php:16`, chamada pelo Orchestrator).
- Criar as chaves de push em `backend/lang/pt_BR/` (arquivo: conferir; a chave atual é `notification.new_booking.*`, `RequestBooking.php:216-217`).
- Criar `B/Orchestrator/CreateAppointment/Tests/Feature/CreateAppointmentByStaffTest.php`.
- Conferir e registrar: (a) R9, se a 0006 já mudou a regra de serviço por barbeiro e usar a mesma; (b) se `Notification` enfileira internamente (o log `notification_booking_email_queued` sugere); (c) a consulta de destinatários do push (`RequestBooking.php:202-205`): extrair ou duplicar em 6 linhas.
Não tocar: `RequestBooking.php` além do que a T2 fez, `NotifyTenant.php` (não usar), `ShowAvailability.php`, `FindOrCreateClient.php`, `BookingEmails.php` (o descadastro é checado no chamador novo, sem mudar o fluxo público), frontend, arquivos da 0004/0005.
Testes exigidos (PHPUnit, AAA): os acima; isolamento por tenant (AC11, AC18); privacidade 0004 (AC9, AC10, barbeiro sem `see_unit_agenda`); concorrência (AC13, nenhum caminho que fure `SLOT_UNAVAILABLE`); `ArchitectureTest` verde.
Gates: G1, G2, G5, G6, G9, G10; G7 n.a. (rota de escrita, sem lista nova; o k6 do público já foi rodado na T2); G3 n.a.; G8 n.a.
Pronto: `cd backend && vendor/bin/pint --test && php artisan test`.

## T4. Encaixe (`fit_in`) e flag nas listas · ✅ (18/12, 26846f6)
Esforço 0,5 d. Dependência: T3. Status ✅.
Objetivo: só a dona agenda por cima de choque, intervalo, bloqueio e fora da jornada; férias continuam recusando (D10 = A).
ACs literais:
- AC32: "Dado a dona e um horário que já tem agendamento do mesmo profissional, quando cria com `fit_in = true`, então 201, `is_fit_in = true`, `status = confirmed`, e o agendamento original não muda." Teste: `B/Orchestrator/CreateAppointment/Tests/Feature/FitInAppointmentTest::test_owner_fits_in_over_an_existing_booking`.
- AC33: "Dado horário fora da jornada, dia fechado, intervalo, bloqueio ou dia não permitido do serviço, quando a dona cria com `fit_in = true`, então é criado." Teste: `::test_fit_in_ignores_hours_breaks_and_blocks` (provider).
- AC34: "Dado um barbeiro (D6 = A), quando cria com `fit_in = true`, então 403 `FIT_IN_NOT_ALLOWED` e nada é gravado." Teste: `::test_barber_cannot_fit_in`.
- AC35: "Dado `fit_in = true`, quando a data é passada, o profissional é de outra unidade, ou há férias (D10 = A), então recusa como em AC4, AC5, AC11." Teste: `::test_fit_in_keeps_the_hard_limits`.
- AC36: "Dado um encaixe criado, quando a disponibilidade pública é consultada, então o horário do encaixe não é oferecido (reserva o horário)." Teste: `::test_fit_in_holds_the_time_for_the_public_page`.
- AC37: "Dado um encaixe, quando `GET schedule/requests` ou `GET schedule/today` lista, então o item traz `is_fit_in = true` (campo novo e aditivo em `BookingRequestData`) e agendamentos comuns trazem `false`." Teste: `::test_listings_expose_the_fit_in_flag`.
- AC4 (parte com encaixe): "Dado férias da barbearia ativas na data, quando se tenta criar com encaixe, então `SLOT_UNAVAILABLE`." Teste: `::test_fit_in_is_refused_during_vacation`.
Arquivos:
- Editar `B/Orchestrator/CreateAppointment/Actions/CreateAppointmentByStaff.php` (ramo `fit_in`: pula `StaffSlotCheck` de jornada, intervalo, bloqueio, choque e `available_weekdays`; mantém data passada, tenant, empréstimo e férias; exige dona antes de qualquer consulta), `Data/CreateAppointmentData.php` (`fit_in` já previsto).
- Conferir e registrar se `GET schedule/requests` e `GET schedule/today` constroem `BookingRequestData` por um mapper comum (se sim, só ele muda; se há mais de um ponto, listar).
- Criar `FitInAppointmentTest.php`.
Não tocar: `StaffSlotCheck` (só chamar ou não chamar), listas além do campo, frontend, `RequestBooking.php`.
Testes exigidos (PHPUnit, AAA): os acima; isolamento (AC35: staff de outra unidade); privacidade 0004 (barbeiro recusado sem gravar nada); o agendamento original não muda (AC32).
Gates: G1, G2, G5, G6, G9, G10; G7 n.a.; G3 n.a.; G8 n.a.
Pronto: `cd backend && vendor/bin/pint --test && php artisan test`.

## T5. `GET schedule/clients` · ✅ (18/12, bf5f279)
Esforço 0,5 d. Dependência: T1, **0004 aplicada** (`ResolveAgendaScope`, `AgendaScopeData`; parar e avisar se faltarem). Status ✅.
Objetivo: achar cliente anterior da unidade por nome ou WhatsApp, sem vazar dado de outra unidade nem do colega.
ACs literais:
- AC21: "Dado a busca `GET schedule/clients?q=` com 2 ou mais caracteres, quando há clientes anteriores da unidade, então retorna até 10 clientes distintos (por WhatsApp) com nome, WhatsApp e e-mail, achados por nome ou WhatsApp. Com menos de 2 caracteres, 422." Teste: `B/Orchestrator/CreateAppointment/Tests/Feature/SearchBookingClientsTest::test_finds_previous_clients_by_name_or_phone`.
- AC22: "Dado o barbeiro sem `see_unit_agenda`, quando busca, então só aparecem clientes de agendamentos dele; com `see_unit_agenda` (0004), os da unidade; a dona, os da unidade." Teste: `::test_search_follows_the_agenda_scope`.
- AC23: "Dado clientes de outra unidade/barbearia e contas na tabela global sem agendamento na unidade, quando busca, então nada disso aparece." Teste: `::test_never_returns_other_tenants_or_unbooked_global_clients`.
- AC24: "Dado `q` com `%` ou `_`, quando busca, então tratados como texto literal." Teste: `::test_wildcards_are_escaped`.
- AC25: "Dado a resposta da busca, quando serializada, então não contém preço, observação do cliente nem `client_id`." Teste: `::test_suggestion_has_no_money_or_notes`.
- AC15 (parte): "Dado sem login, então 401." Teste: `::test_requires_authentication`.
Arquivos:
- Criar `B/Schedule/Actions/SearchBookingClients.php` (recebe `AgendaScopeData`, filtra `booking_requests` do tenant, `GROUP BY`/distinct por WhatsApp, limite 10, escape de `%` `_`), `B/Schedule/Data/ClientSuggestionData.php`, `B/Orchestrator/CreateAppointment/Actions/SearchBookingClients.php` (resolve o escopo e chama a do domínio), `Data/ClientSearchQueryData.php` (`q` `Min(2)`), rota em `Routes/api.php` e método no controller.
- Editar `backend/tests/Feature/QueryBudgetTest.php` (a busca entra no orçamento ou justificar no relatório por que é uma consulta só).
- Criar `SearchBookingClientsTest.php`.
Não tocar: tabela global `clients` (nunca lida pela busca), `FindOrCreateClient`, `ResolveAgendaScope` (só usar), frontend.
Testes exigidos (PHPUnit, AAA): os acima; isolamento por tenant (AC23); privacidade 0004 (AC22, AC25).
Gates: G1, G2, G5, G6, G7, G9, G10. G7: lista nova no `QueryBudgetTest` (ou justificativa registrada; R11: `LIKE` sem índice, volume pequeno, não medido); G3 n.a.; G8 n.a.
Pronto: `cd backend && vendor/bin/pint --test && php artisan test`.

## T6. Front base: rota, api/store/model, i18n, códigos de erro · ✅ (18/12, 27dc893)
Esforço 0,75 d. Dependência: contrato das T2, T3, T4 e T5 (aplicadas; os Data e as rotas existem em `B/Orchestrator/CreateAppointment/Routes/api.php:8-12`). Status ✅ (18/12, `27dc893`; gates em `06-gates-tarefa-6.md`; revisão `07-revisao-tarefa-6.md` APROVADA, 2 MENOR levados à T7).
Objetivo: camada de dados e textos da tela nova, sem a tela.

Contrato a consumir (Revisão 18/12, conferido no código; sucesso vem sem envelope):
- `GET /schedule/free-times?staff_id=&date=&service_ids[]=` → `{ staff_id, date, is_open, times: string[] }` (`Data/PanelFreeTimesData.php:13-18`). `service_ids` é obrigatório, de 1 a 5 (`Data/PanelFreeTimesQueryData.php:24`); `date` em `Y-m-d`. Monte a query como `serviceQuery` de `F/Domain/Schedule/booking.api.ts:46`.
- `GET /schedule/clients?q=` → lista de `{ name, whatsapp, email }`; `email` é sempre texto e pode vir `''` (`B/Schedule/Data/ClientSuggestionData.php:12-16`). `q` de 2 a 60 caracteres; fora disso, 422.
- `POST /schedule/appointments` → 201 com o corpo de `BookingRequestData` (o mesmo das listas). Corpo enviado: os oito campos do AC78, `service_ids` como números, `client_email` `null` quando vazio (R-b), sem `client_notes` (R-a).
- Erros que as rotas devolvem: `SLOT_UNAVAILABLE` (409), `DATE_IN_THE_PAST` (422), `FIT_IN_NOT_ALLOWED` (403), `BOOKING_FORBIDDEN` (403), `STAFF_NOT_FOUND` (404), `SERVICE_NOT_FOUND` (404, `B/Orchestrator/CreateAppointment/Exceptions/ServiceNotFoundException.php:16-18`), `STAFF_SERVICE_UNAVAILABLE` (409) e `VALIDATION_FAILED` (422).

ACs literais:
- AC78 (parte da api): "Dado a dona e os campos preenchidos, quando toca "Agendar", então envia `POST schedule/appointments` com o corpo exato (`staff_id`, `service_ids`, `date`, `time`, `client_name`, `client_whatsapp`, `client_email`, `fit_in`) e mostra o resultado; o horário vem de `GET schedule/free-times`." Teste aqui: `F/Domain/Schedule/__tests__/appointmentNew.api.test.ts`, com três casos: (1) `createAppointment` envia exatamente as oito chaves em snake_case (`toEqual` no corpo, sem chave a mais) e devolve o agendamento em camelCase; (2) `fetchFreeTimes` chama a URL com `staff_id`, `date` e `service_ids[]` e devolve `{ staffId, date, isOpen, times }`; (3) `searchClients` chama `?q=` com o texto codificado e devolve `{ name, whatsapp, email }`.
- AC86: "Dado qualquer texto novo, então vem de `F/i18n/pt-BR.ts` (grupos `appointmentNew.*`, `appointmentSeries.*`, `staffHours.overrides.*`; erros novos em `errors.api.*`); `npm run typecheck`, `npx vitest run`, `npm run build` passam." Nesta tarefa: grupo `appointmentNew.*` e as chaves de erro. Revisão 18/12: as chaves de `errors.api` são camelCase e passam pelo mapa de `F/composables/useApiErrors.ts:5-59`; não existe `errors.api.<CÓDIGO>`. Criar, nos três arquivos (código em `F/types/apiErrorCode.ts`, mapa em `useApiErrors.ts`, texto em `F/i18n/pt-BR.ts` dentro de `errors.api`, linhas 944-998): `DATE_IN_THE_PAST` → `dateInThePast`; `FIT_IN_NOT_ALLOWED` → `fitInNotAllowed`; `BOOKING_FORBIDDEN` → `bookingForbidden`; `SERVICE_NOT_FOUND` → `serviceNotFound`; `SERIES_NOT_FOUND` → `seriesNotFound`; `HOUR_OVERRIDE_OVERLAP` → `hourOverrideOverlap`; `STAFF_NOT_BOOKABLE` → `staffNotBookable` (motivo de ocorrência pulada, T11). Os de série e de exceção entram junto, para não tocar os arquivos de novo. `SLOT_UNAVAILABLE`, `STAFF_NOT_FOUND` e `STAFF_SERVICE_UNAVAILABLE` já existem (`apiErrorCode.ts:26,47,51`; `pt-BR.ts:965,985,987`): não mudar o texto. Teste: estender `F/composables/useApiErrors.test.ts` com um caso (provider) que prova que cada código novo devolve a chave certa e que a chave existe em `pt-BR.ts`.
- AC-T6a (técnico): "Dado a rota `/painel/agenda/novo` (`name: 'appointment-new'`, `requiresAuth`), quando o router é montado, então ela existe para os dois papéis." Teste: criar `F/Domain/Schedule/__tests__/appointmentNew.routes.test.ts` (não existe teste de router; molde `F/Domain/Identity/__tests__/auth.guard.test.ts:9-32`, com `routes` de `@/router` e `installAuthGuard`): dona e barbeiro com sessão chegam em `appointment-new`; sem sessão, vai ao login. A rota não leva `requiresOwner`.
- AC-T6b (técnico, base do AC82): "Dado erro da API em criar, buscar horários ou buscar clientes, então o store guarda o erro e mantém os dados já preenchidos e a última lista carregada." Teste: `F/Domain/Schedule/__tests__/appointmentNew.store.test.ts`.
Arquivos:
- Criar `F/Domain/Schedule/appointmentNew.api.ts`, `appointmentNew.store.ts`, `appointmentNew.model.ts` e os três testes acima em `F/Domain/Schedule/__tests__/` (padrão de `booking.api.ts`/`booking.store.ts`; API falsa com `installFakeApi` de `F/utils/testFetch.ts`, como `fakeScheduleApi.ts`).
- Editar `F/router.ts` (rota nova; molde das linhas 50-55, sem `requiresOwner`), `F/i18n/pt-BR.ts`, `F/types/apiErrorCode.ts`, `F/composables/useApiErrors.ts`, `F/composables/useApiErrors.test.ts`.
- Criar `F/Domain/Schedule/AppointmentNewView.vue` como stub mínimo, sem texto (um `<main>` vazio), só para a rota e o build; a T7 substitui.
- `F/Domain/Schedule/booking.api.ts`: única mudança permitida é exportar `toRequest` e `BookingRequestBody` (linhas 7 e 25, hoje privados), para a resposta do `POST` usar o mesmo mapeamento das listas. Nenhuma mudança de comportamento; `isFitIn`/`seriesId` entram na T8.
- Profissionais e serviços não têm rota nova: o store lê `useTeamStore().members` (ativos, como `F/Domain/Schedule/useAgendaTeam.ts:36`) e `useSettingsStore().schedule.services` (como `F/Domain/Team/StaffAgendaView.vue:95`). Não criar chamada de API para isso.
Não tocar: `booking.store.ts` e o resto de `booking.api.ts`, `booking.model.ts`, componentes do DS, `DashboardView.vue`, backend.
Testes exigidos (Vitest, AAA): os quatro acima.
Gates: G3, G5, G6 (grep de string solta), G9, G10; G1 n.a.; G2 n.a.; G7 n.a.; G8 n.a. (sem tela).
Pronto: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`.

## T7a. Ajustes de backend antes da tela (P2, P3, P4) · ✅ (18/12, 73914c9)
Esforço 0,5 d. Dependência: T2, T4 e T5 (aplicadas). Vem antes da T7. Status ✅ (18/12, `73914c9`; gates `06-gates-tarefa-7a.md`; revisão `07-revisao-tarefa-7a.md` APROVADA, 0 achados). Criada em 18/12 pelas decisões da rotina (revisáveis) para P2, P3 e P4; os ACs abaixo não estão na spec (seção 4) e levam o nome da pergunta.
Objetivo: a tela da T7 não oferece o que a criação recusa, o encaixe não grava horário virando o dia e a sugestão de cliente não perde o e-mail. Só backend, três Actions, sem rota nova, sem migração, sem mudança no formato das respostas.
ACs literais:
- AC-P2a: "Dado um profissional emprestado cujo empréstimo termina em 21/10, quando a dona chama `GET schedule/free-times` desse profissional para 21/10, então 200 com a lista de horários; para 22/10, então 404 `STAFF_NOT_FOUND` (a mesma resposta do `POST schedule/appointments`, AC14)." Teste: `B/Orchestrator/CreateAppointment/Tests/Feature/PanelFreeTimesTest::test_loaned_staff_has_no_free_times_after_the_loan_ends` (molde do cenário: `CreateAppointmentByStaffTest.php:364-384`).
- AC-P2b: "Dado um profissional com serviços ligados (`staff_services`) que não incluem um dos serviços pedidos, quando se chama `GET schedule/free-times`, então erro `STAFF_SERVICE_UNAVAILABLE`, com o mesmo status que o `POST schedule/appointments` devolve nesse caso; dado um profissional sem nenhuma ligação, ou que cobre todos os serviços pedidos, então 200 com os horários." Teste: `PanelFreeTimesTest::test_staff_that_does_not_do_the_service_is_refused` (os três casos; a asserção compara código e status com a resposta do `POST` para o mesmo profissional e serviço).
- AC-P2c: "Dado um horário devolvido por `GET schedule/free-times` para um profissional, data e serviços, quando a dona chama `POST schedule/appointments` com esse mesmo profissional, data, serviços e horário, sem `fit_in`, então 201." Teste: `PanelFreeTimesTest::test_a_listed_time_is_accepted_by_the_creation`.
- AC-P2d (regressão, AC42 e AC43): "Dado um barbeiro consultando um colega da unidade, então 403 `BOOKING_FORBIDDEN`; profissional de outra unidade, 404; e a chamada com 1 e com 5 profissionais na unidade faz o mesmo número de consultas." Teste: `PanelFreeTimesTest::test_scope_and_tenant` e `backend/tests/Feature/QueryBudgetTest.php::test_panel_free_times_query_count_is_constant` passam sem edição.
- AC-P3a: "Dado a dona e `fit_in = true`, quando o horário somado à duração dos serviços passa de 23:59 (por exemplo `time = 23:30` com 60 minutos, ou `time = 23:00` com 60 minutos, que terminaria às 00:00), então erro `SLOT_UNAVAILABLE` e nada é gravado (nenhum agendamento e nenhum `Client` novo)." Teste: `B/Orchestrator/CreateAppointment/Tests/Feature/FitInAppointmentTest::test_fit_in_that_crosses_midnight_is_refused` (provider com os dois horários; envia e-mail novo e confere que `Client` não nasceu).
- AC-P3b: "Dado a dona e `fit_in = true`, quando o horário somado à duração termina até 23:59 do mesmo dia (por exemplo começa 60 minutos antes das 23:59 com serviço de 60 minutos), então 201 e `ends_at` é maior que `starts_at`." Teste: `FitInAppointmentTest::test_fit_in_that_ends_before_midnight_is_created`.
- AC-P4a: "Dado dois agendamentos do mesmo WhatsApp na unidade, o mais antigo com e-mail e o mais recente sem e-mail, quando se busca em `GET schedule/clients?q=`, então a sugestão traz o nome e o WhatsApp do mais recente e o e-mail do mais antigo; com dois e-mails diferentes, vem o do agendamento mais recente que tem e-mail." Teste: `B/Orchestrator/CreateAppointment/Tests/Feature/SearchBookingClientsTest::test_email_comes_from_the_latest_booking_that_has_one`.
- AC-P4b: "Dado um WhatsApp cujos agendamentos não têm e-mail, quando se busca, então `email = ''`." Teste: `SearchBookingClientsTest::test_email_is_empty_when_no_booking_has_one`.
- AC-P4c (isolamento e privacidade 0004): "Dado um WhatsApp que tem e-mail só num agendamento de outra unidade/barbearia, ou só num agendamento de um colega quando quem busca é o barbeiro sem `see_unit_agenda`, quando se busca, então esse e-mail não aparece (`email = ''`)." Teste: `SearchBookingClientsTest::test_email_never_comes_from_another_tenant_or_from_a_colleague`.
- AC-P4d (regressão, orçamento): "Dado a busca com e sem e-mails anteriores, então continua sendo uma consulta só." Teste: `backend/tests/Feature/QueryBudgetTest.php::test_client_search_is_a_single_query_whatever_the_number_of_matches` passa sem edição.
Arquivos:
- Editar `B/Orchestrator/CreateAppointment/Actions/ListPanelFreeTimes.php`: a busca do profissional (linha 38) passa a usar `bookableOn: $data->date`, como `CreateAppointmentByStaff.php:72`, e continua antes de `assertCanRead` (404 antes de 403); depois de resolver os serviços (linha 42), aplicar `StaffServiceCoverage::filter([$staff->id], $serviceIds)` e lançar `StaffServiceUnavailableException` quando vazio, como `CreateAppointmentByStaff.php:84-86`.
- Editar `B/Orchestrator/CreateAppointment/Actions/CreateAppointmentByStaff.php`: no caminho `fit_in`, recusar com `SlotUnavailableException` quando o início em minutos somado a `duration_minutes` for maior ou igual a 1440, antes de criar o cliente e o agendamento (o cliente só nasce na linha 105). As outras recusas do encaixe (dona, data passada, tenant, férias) não mudam.
- Editar `B/Schedule/Actions/SearchBookingClients.php`: o e-mail passa a vir de uma subconsulta na mesma consulta (o agendamento de maior id com `client_email` não vazio e o mesmo `client_whatsapp`), construída a partir de `BookingRequest::query()->visibleTo($scope)`, para valer o TenantScope e o escopo da 0004; nunca SQL cru sem os dois escopos. Nome e WhatsApp seguem como hoje (linhas 44-49). Atualizar o comentário da classe (linha 13).
- Estender `PanelFreeTimesTest.php`, `FitInAppointmentTest.php` e `SearchBookingClientsTest.php` (mesma pasta `B/Orchestrator/CreateAppointment/Tests/Feature/`).
Não tocar: migrações e índices (o índice da busca é decisão do dono, R11), `B/Schedule/Actions/CreateBookingRequest.php`, `B/Orchestrator/PublicBooking/**` (`StaffSlotCheck`, `RequestBooking`, `AvailableTimes`), `B/Team/**` (`FindStaffById` e `StaffServiceCoverage` são só chamados), Data e rotas (o formato das respostas não muda), `backend/tests/Feature/ArchitectureTest.php` e `QueryBudgetTest.php` (ficam verdes sem edição; se a contagem mudar, PARAR e avisar o orquestrador), frontend.
Testes exigidos (PHPUnit, AAA): os acima; isolamento por tenant e privacidade 0004 (AC-P2d, AC-P4c); "nada é gravado" no AC-P3a; `ArchitectureTest` e `QueryBudgetTest` verdes; os testes atuais das três classes passam sem alteração.
Gates: G1, G2, G5, G6, G7, G9, G10. G7: duas rotas de lista tocadas (`GET schedule/free-times`, `GET schedule/clients`); os dois casos do `QueryBudgetTest` citados acima seguem verdes sem edição, e a consulta a mais da cobertura de serviço em `free-times` é uma por chamada (anotar a contagem antes e depois no relatório). Nenhuma rota pública tocada: k6 n.a. G3 n.a. (sem front); G8 n.a. (sem tela).
Pronto: `cd backend && vendor/bin/pint --test && php artisan test`. Para iterar: `php artisan test --filter=PanelFreeTimesTest`, `--filter=FitInAppointmentTest`, `--filter=SearchBookingClientsTest`, `--filter=QueryBudgetTest`.

## T7. `AppointmentNewView` (avulso, encaixe, busca, resultado) · ✅ (18/12, 4ba9c04)
Esforço 1 d. Dependência: T6, T3, T4, T5, T7a. Antes de começar: T7a aplicada (P2, P3 e P4, decididas pela rotina em 18/12, revisáveis); P5 decidida (esconder o preço do barbeiro sem `seePrices`: AC-T7c abaixo). Nenhuma pergunta aberta bloqueia a T7. Status ✅ (18/12, `4ba9c04`; gates `06-gates-tarefa-7.md`; revisão `07-revisao-tarefa-7.md`: ciclo 0 CORRIGIR, ciclo 1 APROVADA; MENOR A e B levados à T17).
Objetivo: a tela de agendar (avulso e encaixe) no celular. O botão de entrada no painel é da T8; aqui a tela é aberta pelo endereço.
ACs literais:
- AC77: "Dado a rota `/painel/agenda/novo` (`name: 'appointment-new'`, `requiresAuth`, os dois papéis), quando o barbeiro abre, então o profissional vem fixo no próprio e não há opção de encaixe; a dona escolhe o profissional." Teste: `F/Domain/Schedule/__tests__/AppointmentNewView.test.ts`.
- AC78: "Dado a dona e os campos preenchidos, quando toca "Agendar", então envia `POST schedule/appointments` com o corpo exato (...) e mostra o resultado; o horário vem de `GET schedule/free-times`." Teste: `AppointmentNewView.test.ts`.
- AC79: "Dado a opção "Encaixe" ligada (só dona), quando ativada, então o seletor de horas livres dá lugar a um campo de hora livre (`TextField type="time"`), aparece o aviso "ignora choque e jornada" e o corpo leva `fit_in: true`." Teste: `AppointmentNewView.test.ts`. P3 (18/12): o campo de hora não valida o fim do atendimento no front; o encaixe que passa de 23:59 é recusado pela API com `SLOT_UNAVAILABLE` (T7a, AC-P3a) e aparece pelo AC82.
- AC80: "Dado a busca de cliente, quando digita 2 ou mais caracteres, então chama `GET schedule/clients?q=` (com atraso) e, ao escolher, preenche nome, WhatsApp e e-mail; digitar à mão continua possível; o e-mail mostra que é opcional e o que muda sem ele (D2 = B)." Teste: `AppointmentNewView.test.ts` (com `vi.useFakeTimers()` para o atraso; com 1 caractere não chama a API). P4 (18/12): o e-mail da sugestão já vem como o não vazio mais recente (T7a); a tela preenche o que vier, inclusive `''`.
- AC82: "Dado erro da API (por exemplo `SLOT_UNAVAILABLE`), então a tela continua com os dados, mostra a mensagem `t('errors.api.' + messageKey)` com `role="alert"` e nada é perdido." Teste: `AppointmentNewView.test.ts` (`messageKey` de `useApiErrors`, como `StaffAgendaView.vue:46`). P2 (18/12): depois da T7a, `GET schedule/free-times` também pode devolver `STAFF_NOT_FOUND` e `STAFF_SERVICE_UNAVAILABLE`; um caso do teste cobre o erro vindo da busca de horários (a mensagem aparece com `role="alert"` e os campos já preenchidos ficam).
- AC83: "Dado o agendamento criado, quando o cliente tem WhatsApp, então aparece "Avisar no WhatsApp" com `buildWhatsappUrl` e o primeiro nome, dia e hora." Teste: `AppointmentNewView.test.ts` e teste da função de mensagem (`F/Domain/Schedule/__tests__/appointmentMessage.test.ts`).
- AC87 (parte): "Dado a tela nova em 375 px, então campos com rótulo, alvos de toque com 44 px, foco visível, erros com `role="alert"`." Teste: papéis e rótulos em `AppointmentNewView.test.ts` (cada campo achado por `getByLabelText`); 375 px real no G8.
- AC-T7b (técnico, spec seção 6 "Estados"): "Dado a unidade sem serviços, a tela mostra o estado vazio; dado `is_open = false`, mostra "fechado"; dado `is_open = true` e `times = []`, mostra "tudo ocupado"; enquanto os horários e a busca carregam, há `role="status"`." Teste: `AppointmentNewView.test.ts` (um caso por estado).
- AC-T7c (P5, decidido pela rotina em 18/12, revisável; não está na spec): "Dado o barbeiro sem `seePrices`, quando abre a tela, escolhe serviços e agenda, então nenhum valor em dinheiro aparece na lista de serviços, no resumo nem no resultado (nem "R$ 0,00"); dado a dona, ou o barbeiro com `seePrices`, então o preço de cada serviço aparece na lista." Teste: `AppointmentNewView.test.ts`, três casos: (1) barbeiro sem a chave, com a API falsa devolvendo `price_in_cents: null` nos serviços e no agendamento criado (é o que a API real devolve a ele): nenhum texto com "R$" na tela, antes e depois de agendar; (2) barbeiro com a chave: o preço aparece; (3) dona: o preço aparece. Barbeiro sem registro na equipe conta como sem a chave (falha fechada).
Arquivos:
- Substituir o stub `F/Domain/Schedule/AppointmentNewView.vue` e, se ficar grande, subcomponentes na mesma pasta (`ClientFields.vue`); mensagem de WhatsApp em `appointmentMessage.ts` (estilo de `dashboard.agenda.remindMessage`, `F/Dashboard/TodayAgendaCard.vue:37-43`).
- Editar `F/i18n/pt-BR.ts` se faltar chave em `appointmentNew.*`.
- Reusar sem alterar contrato: `TimeSlotPicker`, `DayPicker`, `ServiceCard`, `BaseButton`, `TextField`, `ToggleSwitch`, `SettingsCard`. Profissional: `StaffPicker` com `:show-any="false"` (a prop já existe, `StaffPicker.vue:10,31`; Revisão 18/12). Resultado: `BaseSheet` (`F/components/ui/BaseSheet.vue` já existe) ou bloco na própria tela. Qualquer necessidade de mudar contrato de componente do DS: PARAR e levar ao `linkcut-evoluir-design-system`.
- Preço (AC-T7c): `canSeePrices` pela mesma regra do painel (`F/Dashboard/DashboardView.vue:47-50`: dona, ou `permissions.seePrices` do próprio registro). O `ServiceCard` sempre desenha o preço (`F/Domain/Schedule/ServiceCard.vue:12,42`) e não ganha prop nova: para quem não vê preço, a lista de serviços usa um subcomponente local sem preço, na mesma pasta (`AppointmentServiceOption.vue`: nome e duração, `role="checkbox"`, `aria-checked`, alvo de 44 px, emite `toggle`). Para quem vê, `ServiceCard` como está.
- O barbeiro é reconhecido por `team.members.find((staff) => staff.userId === auth.user?.id)` (como `F/Domain/Team/MyAgendaView.vue:27`).
Não tocar: componentes do DS, `ServiceCard.vue`, `BookingModal.vue` do link público, `DashboardView.vue` (T8), backend, `core.css`.
Testes exigidos (Vitest, AAA): os acima.
Gates: G3, G5, G6, G8, G9, G10; G1 n.a.; G2 n.a.; G7 n.a. (sem rota de servidor nova). G8: celular (375 px) e desktop, logins do `make seed` (`dona@cortefino.app`, `barbeiro@cortefino.app`), abrindo `/painel/agenda/novo` pelo endereço: agendar avulso, erro `SLOT_UNAVAILABLE` mantendo os dados, encaixe só para a dona, barbeiro com profissional fixo, barbeiro sem `seePrices` sem nenhum valor em dinheiro na tela (AC-T7c); anotar o que viu.
Pronto: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`.

## T8. Entrada no painel, rótulo "Encaixe" no cartão de hoje e G8 do corte 1 · ✅ (19/12, 9bb9be0)
Esforço 0,5 d. Dependência: T7. Status ✅ (19/12, `9bb9be0`; gates `06-gates-tarefa-8.md`; revisão `07-revisao-tarefa-8.md` APROVADA; G8 do corte 1 com o dono).
ACs literais:
- AC84: "Dado `isFitIn = true`, quando o cartão da agenda de hoje é renderizado, então mostra o rótulo "Encaixe" (texto, não só cor)." Teste: `F/Dashboard/__tests__/TodayAgendaCard.test.ts` (existe; estender com `isFitIn` verdadeiro e falso).
- AC-T8a (técnico): "Dado o modelo de agendamento do front, então `isFitIn` e `seriesId` chegam do campo `is_fit_in`/`series_id`." O mapeamento vive em `toRequest` (`F/Domain/Schedule/booking.api.ts:25-40`) e o tipo em `BookingRequest` (`F/Domain/Schedule/booking.model.ts:6-32`); sem o campo na resposta, `isFitIn = false` e `seriesId = null`. Teste: criar `F/Domain/Schedule/__tests__/booking.api.test.ts` (não existe) com os dois casos.
- AC-T8b (entrada; era AC-T7a, movido na Revisão 18/12): "Dado a dona ou o barbeiro no painel, então há o botão "Novo agendamento" que leva a `/painel/agenda/novo`." Teste: `F/Dashboard/__tests__/DashboardView.test.ts` (existe; estender com os dois papéis).
- G8 do corte 1 completo (todas as telas do corte, os dois papéis, 375 px e desktop), com o resultado por passo, entrando pelo botão do painel.
Arquivos: editar `F/Dashboard/TodayAgendaCard.vue`, `F/Dashboard/DashboardView.vue` (botão junto dos atalhos em `RouterLink`, linhas 252-266; combinar com o link da grade da 0007 T8 se já existir), `F/Domain/Schedule/booking.api.ts`, `F/Domain/Schedule/booking.model.ts`, `F/i18n/pt-BR.ts` (chaves do rótulo e do botão).
Não tocar: backend, `AppointmentNewView.vue` (salvo bug do G8: corrigir como correção da T7, não aqui), componentes do DS.
Testes exigidos (Vitest, AAA): os acima.
Gates: G3, G5, G6, G8, G9, G10; G1, G2, G7 n.a. (sem PHP). Fecha o corte 1; abrir a revisão do dono (corte entregável).
Pronto: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`.

## T9. `POST schedule/appointments/series` · ✅ (19/12, 9647fc1)
Esforço 1 d. Dependência: T3 (T4 para AC38). P6 decidida pela rotina em 19/12 (sim; ver Perguntas). Status ✅ (19/12, `9647fc1`; gates `06-gates-tarefa-9.md`; revisão `07-revisao-tarefa-9.md` ciclo 1 APROVADA; 4 MENOR com destino abaixo).
Objetivo: série semanal ou quinzenal, atômica, que pula e relata ocorrências ocupadas (D4 = B).
ACs literais:
- AC44: "Dado a dona, uma data de início e `periodicity = weekly`, `occurrences = 4`, quando cria a série, então 201 com 4 agendamentos `confirmed` nos dias D, D+7, D+14, D+21, mesmo profissional, serviços e hora, todos com o mesmo `series_id`, e uma linha em `booking_series`." Teste: `B/Orchestrator/AppointmentSeries/Tests/Feature/CreateAppointmentSeriesTest::test_weekly_series_creates_every_occurrence`.
- AC45: "Dado `periodicity = biweekly`, então as datas somam 14 dias." Teste: `::test_biweekly_series`.
- AC46: "Dado `occurrences` menor que 2 ou maior que 12 (D3 = A), ou periodicidade fora de `weekly|biweekly`, então 422 e nada é gravado." Teste: `::test_validates_occurrences_and_periodicity` (provider).
- AC47: "Dado que uma ocorrência bate em choque, bloqueio, dia fechado, férias ou fim de empréstimo (D4 = B), quando cria, então as demais são criadas e a resposta lista `skipped` com `date` e `code` (`SLOT_UNAVAILABLE` ou `STAFF_NOT_BOOKABLE`) por ocorrência." Teste: `::test_conflicting_occurrences_are_skipped_and_reported` (provider com os cinco motivos; `STAFF_NOT_BOOKABLE` só no fim de empréstimo).
- AC48: "Dado que todas as ocorrências falham, quando cria, então erro `SLOT_UNAVAILABLE`, nenhuma linha de agendamento e nenhuma linha de `booking_series`." Teste: `::test_series_where_everything_fails_creates_nothing` (se P6 = sim, também nenhum `Client`).
- AC49: "Dado ocorrências além de `booking_window_days`, quando cria, então são criadas (como AC7)." Teste: `::test_series_goes_beyond_the_public_window`.
- AC50: "Dado barbeiro, quando cria série para si, então 201; para colega, 403 `BOOKING_FORBIDDEN`." Teste: `::test_barber_series_only_on_own_agenda`.
- AC51: "Dado a série criada, quando as notificações são contadas, então sai um único push resumo (barbeiro e dona, menos o autor) e nenhum e-mail por ocorrência (D5 = A)." Teste: `::test_series_sends_one_summary_push_and_no_emails`.
- AC52: "Dado uma ocorrência da série, quando é concluída, cancelada ou reatribuída pelos fluxos existentes, então funciona como um agendamento comum." Teste: `::test_series_occurrence_behaves_like_a_normal_booking`.
- AC53: "Dado a criação da série, quando as ocorrências são checadas, então a checagem de choque e a escrita rodam numa transação com o lock da unidade; uma exceção no meio desfaz todas." Teste: `::test_series_is_atomic` (falha forçada na 3ª inserção).
- AC38: "Dado `fit_in` com `series` no mesmo pedido, quando enviado, então 422 (encaixe de série fora do MVP)." Teste: `::test_fit_in_series_is_refused`.
- AC15 (parte): rota nova sem login: 401. Teste: `::test_requires_authentication` (e a rota entra no provider de `B/Orchestrator/CreateAppointment/Tests/Feature/CreateAppointmentByStaffTest::test_routes_require_authentication`).
- AC-T9a (isolamento, G6): "Dado `staff_id` ou `service_ids` de outra unidade, quando cria a série, então 404 e nada é gravado." Códigos como na T3: `STAFF_NOT_FOUND` e `SERVICE_NOT_FOUND`. Teste: `::test_series_never_uses_staff_or_service_of_another_tenant`.
Arquivos:
- Criar `B/Orchestrator/AppointmentSeries/Actions/CreateAppointmentSeries.php`, `Data/CreateSeriesData.php`, `Data/SeriesResultData.php`, `Data/SkippedOccurrenceData.php`, `Controllers/AppointmentSeriesController.php`, `Routes/api.php` (`POST schedule/appointments/series`, 201; registrar em `backend/routes/api.php` como as demais pastas do Orchestrator), testes em `B/Orchestrator/AppointmentSeries/Tests/Feature/`.
- `B/Schedule/Actions/ListSeriesBookings.php` fica na T10 (Revisão 18/12: tirado daqui para não ficar condicional).
- Reusar: `StaffSlotCheck`, `CreateBookingRequest`, `FindStaffById`, `NotifyStaffOfPanelBooking` (resumo da série: parametrizar o texto sem duplicar a Action), `Log::info('schedule_series_created', ...)` (sem dados pessoais). As recusas do pedido inteiro seguem a ordem da T3 (autorização, profissional, data passada, serviço, cobertura do profissional), antes de qualquer escrita.
- Medir (R7): registrar no relatório o tempo e o número de consultas da série de 12 ocorrências dentro do lock.
Não tocar: `CreateAppointmentByStaff` (reuso por composição, não por edição, salvo extração mínima registrada), `RequestBooking.php`, frontend.
Testes exigidos (PHPUnit, AAA): os acima; `ArchitectureTest` e `QueryBudgetTest` verdes (justificar no relatório se uma escrita de 12 linhas não entra no budget).
Gates: G1, G2, G5, G6, G9, G10; G7 n.a. (escrita; sem lista nova; medição do lock registrada); G3 n.a.; G8 n.a.
Pronto: `cd backend && vendor/bin/pint --test && php artisan test`.

## T10. `POST schedule/series/{id}/cancel` · ✅ (19/12, a63e742)
Revisão da T9 (19/12), levar para cá: MENOR 2 (autorização, recusas e mapeamento copiados de `CreateAppointmentByStaff` em `B/Orchestrator/AppointmentSeries/Actions/CreateAppointmentSeries.php`: extrair o que a T10 também usar) e MENOR 4 (`B/Schedule/Actions/CreateBookingSeries.php:13` recebe 6 escalares: trocar por um Data).
Esforço 0,75 d. Dependência: T9, **0004 aplicada** (`AssertCanActOnBooking`, `B/Orchestrator/StaffAgenda/Actions/AssertCanActOnBooking.php:18`; critério de dono da agenda). Status ✅ (19/12, `a63e742`; gates `06-gates-tarefa-10.md`; revisão `07-revisao-tarefa-10.md` ciclo 1 APROVADA). Nota para a T16: `to_date` sem `from_date` dá 422 (não estava na spec); barbeiro cancela só as ocorrências com o próprio `staff_id`; `kept` = ocorrências que seguem ocupando horário.
ACs literais:
- AC54: "Dado uma série com ocorrências pendentes, confirmadas, concluídas e já canceladas, quando a dona chama `POST schedule/series/{id}/cancel` sem datas, então as pendentes e confirmadas de hoje em diante viram `cancelled`, as demais não mudam, e a resposta traz `cancelled` e `kept`." Teste: `B/Orchestrator/AppointmentSeries/Tests/Feature/CancelAppointmentSeriesTest::test_cancels_the_pending_and_confirmed_from_today`.
- AC55: "Dado `from_date` e `to_date`, quando cancela, então só as ocorrências nesse intervalo (inclusive) mudam." Teste: `::test_partial_cancel_by_date_range`.
- AC56: "Dado `to_date` anterior a `from_date` ou data inválida, então 422 e nada muda." Teste: `::test_validates_the_range`.
- AC57: "Dado `from_date` no passado, quando cancela, então cancela as pendentes e confirmadas desse trecho." Teste: `::test_past_range_is_allowed`.
- AC58: "Dado um barbeiro, quando cancela série própria, então ok; série de colega, 403 `BOOKING_FORBIDDEN` e nada muda; a dona cancela qualquer série da unidade." Teste: `::test_barber_cancels_only_own_series`.
- AC59: "Dado série de outra unidade ou inexistente, então 404 `SERIES_NOT_FOUND`." Teste: `::test_series_of_another_tenant_is_not_found`.
- AC60: "Dado o cancelamento, quando concluído, então nenhum e-mail sai e os horários voltam à disponibilidade pública." Teste: `::test_cancel_sends_no_email_and_frees_the_times`.
- AC61: "Dado a mesma chamada repetida, então 200 com `cancelled = 0`." Teste: `::test_cancel_is_idempotent`.
- AC62: "Dado ocorrências concluídas (receita e comissão já gravadas), quando a série é cancelada, então elas e seus lançamentos de `Finance` ficam intactos." Teste: `::test_completed_occurrences_and_revenue_are_untouched`.
- AC15 (parte): sem login, 401. Teste: `::test_requires_authentication`.
Arquivos:
- Criar `B/Orchestrator/AppointmentSeries/Actions/CancelAppointmentSeries.php`, `Data/CancelSeriesData.php`, `Data/CancelSeriesResultData.php`, rota `POST schedule/series/{id}/cancel` com `whereNumber('id')`, método no controller, `CancelAppointmentSeriesTest.php`; `B/Schedule/Actions/ListSeriesBookings.php`.
- Reusar `CancelBookingRequest::handle(BookingRequestIdData $id, BookingStatus $current)` (`B/Schedule/Actions/CancelBookingRequest.php:17`) em laço, até 12 ocorrências. Revisão 18/12: `ChangeBookingStatus::handle` é por id e abre a própria transação (`B/Schedule/Actions/ChangeBookingStatus.php:18-21`); não há `UPDATE` em lote, e não é para criar um.
Não tocar: `CancelClientAppointment` (cancelamento pelo cliente), `ChangeBookingStatus.php`, `Finance`, `B/Orchestrator/CompleteAppointment/**`, e-mails (nenhum), frontend.
Testes exigidos (PHPUnit, AAA): os acima; isolamento por tenant (AC59); privacidade 0004 (AC58).
Gates: G1, G2, G5, G6, G9, G10; G7 n.a.; G3 n.a.; G8 n.a.
Pronto: `cd backend && vendor/bin/pint --test && php artisan test`.

## T11. Front da série · ✅ (19/12, cf511cd)
Esforço 1 d. Dependência: T7, T9. Status ⏳. (Revisão 18/12: "Cancelar série" no front é só da T16; ver P1.)
ACs literais:
- AC81: "Dado "Repetir" ligado, quando escolhe periodicidade e quantidade (2 a 12), então o envio vai a `POST schedule/appointments/series` e o resultado lista as datas criadas e as puladas com o motivo traduzido (`errors.api.*`)." Teste: `F/Domain/Schedule/__tests__/AppointmentSeriesForm.test.ts` e `AppointmentNewView.test.ts`. O motivo da ocorrência pulada é um código no corpo de sucesso (`SLOT_UNAVAILABLE` ou `STAFF_NOT_BOOKABLE`), não um erro: `useApiErrors` hoje só traduz erro capturado (`F/composables/useApiErrors.ts:69-71`). Acrescentar ali uma função que recebe o código e devolve a chave (mesmo mapa), com caso em `F/composables/useApiErrors.test.ts`.
- AC83 (parte da série): "... (na série, a lista de datas)." Teste: `AppointmentNewView.test.ts` e `appointmentMessage.test.ts`.
- AC82 (série): erro da API com os dados mantidos. Teste: `AppointmentSeriesForm.test.ts`.
- AC-T11a (técnico): "Dado `Repetir` com `Encaixe` ligado, então "Repetir" fica desabilitado (a API recusa, AC38)." Teste: `AppointmentNewView.test.ts`.
- AC-T11b (técnico): "Dado `createSeries`, então envia os campos do avulso sem `fit_in`, mais `periodicity` e `occurrences`, e devolve `{ seriesId, created, skipped }` em camelCase." Teste: `F/Domain/Schedule/__tests__/appointmentNew.api.test.ts` (estender).
Arquivos: criar `F/Domain/Schedule/AppointmentSeriesForm.vue` (`ChoiceChips` para periodicidade, `TextField`/passo para quantidade 2 a 12), estender `AppointmentNewView.vue`, `appointmentNew.api.ts` (`createSeries`), `appointmentNew.store.ts`, `appointmentNew.model.ts`, `appointmentMessage.ts`, `F/composables/useApiErrors.ts`, `F/i18n/pt-BR.ts` (grupo `appointmentSeries.*`).
Não tocar: backend, componentes do DS.
Testes exigidos (Vitest, AAA): os acima.
Gates: G3, G5, G6, G8, G9, G10; G1, G2, G7 n.a. G8: série de 4 semanas com uma ocorrência ocupada no navegador (celular e desktop), resultado com criadas e puladas.
Pronto: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`. Fecha o corte 2.

## T12. Exceção de jornada: backend · ✅ (20/12, 8b26ed6)
Revisão da T9 (19/12; movida para a T13 em 20/12, porque só passa quando a série lê a exceção): acrescentar ao `CreateAppointmentSeriesTest` o caso de uma ocorrência só caindo em dia fechado por exceção de jornada (AC47, motivo "dia fechado"; hoje só o AC48 cobre o dia fechado, com a série inteira).
Esforço 1 d. Dependência: **0005 aplicada** (mesmo `ManageStaffSchedule.php`, `ensureOwner`; conferido em 18/12). Status ⏳.
Objetivo: CRUD da exceção por período, só dona, com aviso de agendamentos fora do novo horário. A leitura na disponibilidade é da T13.
ACs literais:
- AC63: "Dado a dona, quando chama `POST team/staff/{id}/hour-overrides` com `starts_on`, `ends_on`, `is_open` e horários, então 201 e `GET team/staff/{id}/hour-overrides` lista ordenado por `starts_on`; barbeiro recebe 403 `OWNER_REQUIRED`; profissional de outra unidade, 404." Teste: `B/Orchestrator/StaffSchedule/Tests/Feature/StaffHourOverridesTest::test_owner_manages_and_barber_is_refused`.
- AC64: "Dado `ends_on` anterior a `starts_on`, período maior que 366 dias, `opens_at` igual ou depois de `closes_at`, intervalo fora do horário, ou formato diferente de `Y-m-d` / `H:i`, então 422. Dado `is_open = false`, os horários podem faltar." Teste: `::test_validates_the_period_and_hours` (provider).
- AC65: "Dado período que cruza outro do mesmo profissional, então 422 `HOUR_OVERRIDE_OVERLAP`; períodos adjacentes (um termina no dia anterior ao início do outro) passam." Teste: `::test_overlapping_periods_are_refused`.
- AC69: "Dado agendamentos já marcados no período que ficam fora do novo horário, quando a exceção é criada, então é criada e a resposta traz `conflicting_bookings = n` (n = bloqueantes do profissional no período fora do novo horário; com `is_open = false`, todos)." Teste: `::test_counts_bookings_left_outside_the_new_hours`.
- AC70: "Dado `DELETE team/staff/{id}/hour-overrides/{overrideId}`, então 204 e a data volta à jornada semanal; `id` de profissional errado ou de outra unidade, 404 e a exceção permanece." Teste: `::test_delete_restores_the_weekly_hours` (a parte "a data volta à jornada semanal" na disponibilidade é provada na T13).
- AC73: "Dado exceções de outra unidade, quando a unidade A consulta, então não influenciam (TenantScope)." Teste: `::test_overrides_of_another_tenant_are_ignored`.
- AC15 (parte): as três rotas novas sem login: 401. Teste: `::test_requires_authentication`.
Arquivos:
- Criar migration `backend/database/migrations/2026_12_<dd>_<hhmmss>_create_staff_hour_overrides_table.php`, `B/Team/Models/StaffHourOverride.php` (`BelongsToTenant`), `B/Team/Actions/CreateStaffHourOverride.php`, `ListStaffHourOverrides.php`, `DeleteStaffHourOverride.php`, `B/Team/Data/StaffHourOverrideData.php`, `CreateStaffHourOverrideData.php`, `CreatedStaffHourOverrideData.php`, `B/Team/Exceptions/HourOverrideOverlapException.php` (`HOUR_OVERRIDE_OVERLAP` 422).
- Editar `B/Orchestrator/StaffSchedule/Actions/ManageStaffSchedule.php`: métodos `listHourOverrides`, `createHourOverride`, `deleteHourOverride`, cada um com `ensureOwner()` e depois `findStaff` (ordem de `hours()`, linhas 55-61); `conflicting_bookings` com `ListBusySlots::forStaff` (`B/Schedule/Actions/ListBusySlots.php:39`), no molde de `countConflicts` (linhas 143-160). Editar `Controllers/StaffScheduleController.php` e `Routes/api.php` (dentro do grupo da linha 8; `overrideId` com `whereNumber`, como `blockId` na linha 16).
- Criar `B/Orchestrator/StaffSchedule/Tests/Feature/StaffHourOverridesTest.php` (fixtures em `Tests/Concerns/StaffBlocksFixtures.php`). A checagem de sobreposição roda sob transação (sem exclusividade no banco).
- Editar `backend/tests/Feature/QueryBudgetTest.php` (listagem de exceções) ou justificar.
Não tocar: `ShowAvailability.php`, `RequestBooking.php`, `StaffSlotCheck` (T13), jornada semanal (`StaffBusinessHour`), `authorizeBlocks` e os métodos de bloqueio, frontend.
Testes exigidos (PHPUnit, AAA): os acima; isolamento por tenant (AC63 profissional de outra unidade, AC73); só dona (barbeiro 403, inclusive com `manage_own_blocks` ligada); `ArchitectureTest` verde.
Gates: G1, G2, G5, G6, G7, G9, G10. G7: lista nova no `QueryBudgetTest` ou justificativa; G3 n.a.; G8 n.a.
Pronto: `cd backend && vendor/bin/pint --test && php artisan test`.

## T13. `HoursForDate` ligado à disponibilidade, ao pedido público e ao painel · ✅ (20/12, 8728e57)
Pendente da T12/T9: acrescentar ao `CreateAppointmentSeriesTest` o caso de uma ocorrência só em dia fechado por exceção (AC47); a leitura `ShowAvailability` deve usar a tabela `staff_hour_overrides` da T12 (`ManageStaffSchedule` usa o nome `hourOverrides`, não `listHourOverrides`).
Esforço 1 d. Dependência: T12, T2. Status ⏳.
Objetivo: a exceção vale em todo lugar onde a jornada vale, sem somar consultas (R1, R2). Toca a rota pública: medir.
ACs literais:
- AC66: "Dado uma exceção cobrindo a data, quando a disponibilidade pública é consultada, então usa o horário e o intervalo da exceção (inclusive abrir um dia que a jornada semanal fecha) e, com `is_open = false`, `times = []`. Fora do período, vale a jornada semanal." Teste: `B/Orchestrator/PublicBooking/Tests/Feature/HourOverrideAvailabilityTest::test_override_replaces_the_weekly_hours_only_inside_the_period`.
- AC67: "Dado a exceção, quando um pedido público cai num horário dentro da exceção e fora da jornada semanal, então é aceito; no sentido inverso, recusado." Teste: `HourOverrideAvailabilityTest::test_public_request_follows_the_override`.
- AC68: "Dado a exceção, quando `GET schedule/free-times` e a criação do painel são usados na data, então seguem a exceção." Teste: `B/Orchestrator/CreateAppointment/Tests/Feature/PanelFreeTimesTest::test_panel_follows_the_override` (lista) e `CreateAppointmentByStaffTest::test_creation_follows_the_override` (criação: aceita dentro da exceção e fora da jornada semanal; recusa no sentido inverso).
- AC71: "Dado a exceção criada ou removida, quando a disponibilidade pública é consultada logo depois, então já reflete." Teste: `HourOverrideAvailabilityTest::test_changes_show_up_immediately`. Verificação residual: confirmar que `B/Settings/Data/BookingOptionsData.php` e `ShowBookingOptions` não leem `staff_hour_overrides`; se lerem, invalidar `PublicSettingsCache` ao criar e excluir (e ter teste).
- AC72: "Dado `ShowAvailability` com exceções, quando contadas as consultas, então o número independe de quantos dias e profissionais têm exceção (uma leitura de exceções por profissional, fora do loop de dias de `ShowAvailability.php:56-85`)." Revisão 18/12: o loop de dias está hoje em `ShowAvailability.php:61-101` e a jornada é lida dentro dele (`staffHoursForDay`, chamada na linha 76, definida em 106-112). Teste: `backend/tests/Feature/QueryBudgetTest.php::test_availability_query_count_with_overrides` (mesma contagem com 0, 1 e 5 exceções, e com 1 e 3 profissionais com exceção).
- AC70 (parte): "... a data volta à jornada semanal." Teste: `HourOverrideAvailabilityTest::test_delete_restores_the_weekly_availability`.
- AC73 (leitura): exceção de outra unidade não influencia a disponibilidade. Teste: `HourOverrideAvailabilityTest::test_other_tenant_override_is_ignored`.
- Regressão (AC-T13a): "Sem exceção cadastrada, a disponibilidade pública e o pedido público respondem exatamente como antes." Todos os testes atuais de `PublicBooking` passam sem edição; rodar `php artisan test --filter=PublicBooking` antes e depois e anotar as duas saídas (base da T4: 49 testes, 212 asserções).
Arquivos:
- Criar `B/Team/Support/HoursForDate.php` (puro: lista semanal + exceções + data → `?StaffBusinessHourData`; devolve a exceção com `weekday` da data e `break_*` para `breakRanges()` continuar valendo) e um teste unitário `B/Team/Tests/Unit/HoursForDateTest.php` (pasta nova; `backend/phpunit.xml:9` já cobre `src/Domain`; casos: dia dentro e fora do período, primeiro e último dia, fechado, intervalo).
- Criar uma leitura de exceções por profissional e período em `B/Team/Actions/` (ex.: `ListStaffHourOverridesInRange`), uma consulta por profissional.
- Editar `B/Orchestrator/PublicBooking/Actions/ShowAvailability.php`, `RequestBooking.php`/`Support/StaffSlotCheck.php`, `B/Orchestrator/CreateAppointment/Actions/ListPanelFreeTimes.php` e `CreateAppointmentByStaff.php` (leitura da exceção). Se a 0007 T2 existir (`ListStaffDayScheduleForStaff`; não existe em 18/12), trocar para `HoursForDate`.
Não tocar: o comportamento sem exceção, `ListStaffBlockRangesForDate.php` (bloqueio é outra coisa), frontend, tabela e CRUD da T12.
Testes exigidos (PHPUnit, AAA): os acima; isolamento por tenant; `ArchitectureTest`, `QueryBudgetTest` verdes.
Gates: G1, G2, G5, G6, G7, G9, G10. G7: rota pública tocada: k6 `loadtest/public.js` contra a base de `docs/performance.md` (p95 21 ms página, 15 ms horários), piora acima de 50% = `❌`; `QueryBudgetTest` (AC72). Stack fora: fecha "com ressalva" com o comando pendente. G3 n.a.; G8 n.a.
Pronto: `cd backend && vendor/bin/pint --test && php artisan test`; depois o k6 do G7.

## T14. Seção "Horário por período" · ✅ (20/12, bcceebd)
Esforço 0,75 d. Dependência: T12, T6 (a chave `errors.api.hourOverrideOverlap` e o código em `apiErrorCode.ts` nascem lá). Status ⏳.
ACs literais:
- AC85: "Dado a tela da agenda da equipe da dona (`/painel/equipe/:id/agenda`, `F/router.ts:93-94`), quando abre, então a seção "Horário por período" lista, cria e remove exceções e mostra o aviso de `conflicting_bookings`." Teste: `F/Domain/Team/__tests__/StaffHourOverridesSection.test.ts` (criar) e `staffSchedule.store.test.ts` (existe; estender).
- AC86 (parte): textos do grupo `staffHours.overrides.*` em `F/i18n/pt-BR.ts`; erro `HOUR_OVERRIDE_OVERLAP` traduzido (chave criada na T6). Teste: G6 + caso em `StaffAgendaView.test.ts` (existe): a API recusa com `HOUR_OVERRIDE_OVERLAP` e a mensagem aparece com `role="alert"`.
- AC-T14a (Revisão 18/12): "Dado o barbeiro, então ele não vê a seção: a rota `staff-agenda` é só da dona (`requiresOwner`, `F/router.ts:96`) e a tela dele (`/painel/minha-agenda`) mostra só bloqueios (`F/Domain/Team/MyAgendaView.vue:82`)." Teste: `F/Domain/Team/__tests__/MyAgendaView.test.ts` (existe; estender: a seção "Horário por período" não está na tela e nenhuma chamada a `hour-overrides` é feita).
- AC-T14b (técnico): "Dado as três chamadas (`GET`, `POST`, `DELETE team/staff/{id}/hour-overrides`), então o corpo vai em snake_case e volta em camelCase, com `conflictingBookings` no retorno do `POST`." Teste: `F/Domain/Team/__tests__/staffSchedule.api.test.ts` (existe; estender).
Arquivos: criar `F/Domain/Team/StaffHourOverridesSection.vue`; editar `F/Domain/Team/staffSchedule.api.ts`, `staffSchedule.store.ts`, `staffSchedule.model.ts`, `F/Domain/Team/StaffAgendaView.vue` (incluir a seção na grade das linhas 93-97; ela salva sozinha, como os bloqueios), `F/i18n/pt-BR.ts`.
Não tocar: `StaffHoursSection.vue`, `StaffBlocksSection.vue` (só ler como molde), `MyAgendaView.vue`, backend, componentes do DS.
Testes exigidos (Vitest, AAA): os acima.
Gates: G3, G5, G6, G8, G9, G10; G1, G2, G7 n.a. G8: celular e desktop com `dona@cortefino.app`: criar exceção de um dia aberto num dia fechado, ver o aviso de conflito, remover.
Pronto: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`.

## T15. F60: `services_off_grid` e aviso · ✅ (21/12, 3b6d41c)
Esforço 0,5 d. Dependência: nenhuma. Status ⏳.
ACs literais:
- AC74: "Dado intervalo de 30 min e um serviço de 45 min, quando a dona abre a aba Agenda (`ShowScheduleSettings`), então `services_off_grid` traz o id do serviço; com todos múltiplos, `[]`. Salvar não é bloqueado." Teste: `B/Settings/Tests/Feature/ServicesOffGridTest::test_lists_services_not_multiple_of_the_interval`.
- AC75: "Dado serviços de outra unidade, então não aparecem." Teste: `ServicesOffGridTest::test_is_tenant_scoped`.
- AC76: "Dado `services_off_grid` não vazio, quando a aba abre, então aparece um aviso com os nomes e o intervalo; vazio, nenhum aviso." Teste: `F/Domain/Settings/__tests__/ScheduleSettingsTab.test.ts` (criar: não existe teste da aba).
- AC86 (parte): texto em `F/i18n/pt-BR.ts`. Teste: G6.
- AC-T15a (técnico): "Dado `services_off_grid` na resposta, então chega ao front como `servicesOffGrid` e não é enviado ao salvar." Teste: `F/Domain/Settings/__tests__/settings.api.test.ts` (existe; estender).
Arquivos (Revisão 18/12, linhas conferidas): editar `B/Settings/Actions/ShowScheduleSettings.php` (os serviços já são lidos na linha 22, do próprio domínio `B/Settings/Models/Service.php`: não há import de outro domínio nem consulta nova), `B/Settings/Data/ScheduleSettingsData.php` (`+ list<int> services_off_grid`, somente leitura; `UpdateScheduleSettingsData` não muda), `F/Domain/Settings/settings.api.ts` (leitura perto da linha 193; o envio da linha 268 não ganha o campo), `settings.model.ts` (perto da linha 172), `ScheduleSettingsTab.vue` (abaixo do `ChoiceChips` de intervalo, linha 118), `F/i18n/pt-BR.ts`; criar `ServicesOffGridTest.php`, `ScheduleSettingsTab.test.ts`.
Não tocar: `UpdateScheduleSettingsData` (salvar não é bloqueado), a grade da 0007, backend de agenda.
Testes exigidos (PHPUnit e Vitest, AAA): os acima; isolamento por tenant (AC75).
Gates: G1, G2, G3, G5, G6, G7, G9, G10; G8 (aba Agenda no navegador, com `dona@cortefino.app`: serviço de 45 min com intervalo de 30 mostra o aviso). G7: o endpoint não está no `QueryBudgetTest` (conferido: nenhum caso de settings no arquivo) e a tarefa não acrescenta consulta; registrar essa justificativa no relatório.
Pronto: `cd backend && vendor/bin/pint --test && php artisan test` e `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`.

## T16. Integração com a grade da 0007 · ✅ (24/12, 698d1df)
Esforço 0,75 d. Dependência: **0007 T8, T9 e T10 aplicadas** (parar e avisar se a grade não existir: `AgendaGridView`, `AgendaActionSheet`; em 18/12 não existem em `frontend/src`), T10, T4, T7 (a tela que recebe a query) e T11 (`appointmentNew.api.ts` com a série). Status ⏳ (aguardando 0007).
ACs literais:
- AC88: "Dado a grade, quando toca num horário livre de coluna editável, então a folha oferece "Agendar aqui" (abre `/painel/agenda/novo` com `staff`, `date`, `time` na query) além de "Bloquear"; o evento de atendimento mostra o rótulo "Encaixe"; a folha do atendimento de série oferece "Cancelar esta" e "Cancelar a série…"." Teste: `AgendaActionSheet.test.ts` e `AgendaGridView.test.ts` (estender, nos caminhos da 0007).
- AC-T16a: "Dado `/painel/agenda/novo?staff=&date=&time=`, quando a tela abre, então profissional, dia e hora vêm preenchidos (o barbeiro com `staff` de colega: o profissional continua o dele)." Teste: `AppointmentNewView.test.ts`.
- AC-T16b: "Dado "Cancelar a série…", quando a dona escolhe total ou parcial, então envia `POST schedule/series/{id}/cancel` e mostra "Avisar no WhatsApp" (sem e-mail, 0007 D2)." Teste: `AgendaActionSheet.test.ts` e `appointmentNew.api.test.ts` (`cancelSeries`: `from_date`/`to_date` só quando informados; devolve `{ cancelled, kept }`).
Arquivos: editar `AgendaActionSheet.vue`, `AgendaGridView.vue` e o evento da grade (caminhos da 0007; conferir no código), `AppointmentNewView.vue` (leitura da query), `appointmentNew.api.ts` (`cancelSeries`), `F/i18n/pt-BR.ts`. Se a grade não souber `series_id` e `is_fit_in`, o contrato `GET schedule/grid` da 0007 ganha os dois campos (aditivo): registrar como mudança de contrato e avisar o orquestrador antes de editar o backend da 0007.
Não tocar: planos da 0007, `BaseSheet`, backend (exceto o aditivo acima, com aviso).
Testes exigidos (Vitest, AAA): os acima.
Gates: G3, G5, G6, G8, G9, G10; G1, G2 (só se tocar backend), G7 n.a. G8: grade no celular e desktop.
Pronto: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`.

## T17. Acabamento, G8 completo, a11y · ✅ (24/12, ecdaca3)
Revisão da T16 (24/12, `07-revisao-tarefa-16.md`): MENOR abertos M3 (barbeiro com ocorrência reatribuída vê "Cancelar a série…" e recebe 403), M5 (a tela de agendar usa o relógio do aparelho para descartar data passada), M6, M8, M9 e N1 (texto do WhatsApp quando parte da série fica). Corrigir o que couber em 0,5 d sem mexer no backend; o resto vai para o quadro de bugs.
Revisão da T9 (19/12): MENOR 3, consultas por ocorrência dentro do lock (12 ocorrências = 76 consultas, ~25 ms); ler a jornada uma vez para o intervalo, como `02-spec.md:192`, e pôr a série no `QueryBudgetTest`.
Revisão da T8 (19/12): incluir o rótulo "Encaixe" também em `F/Dashboard/UpcomingAppointmentCard.vue` (a spec, `02-spec.md:43`, pede o rótulo "nas listas").
Esforço 0,5 d. Dependência: T1 a T15 (T16 só se a 0007 existir). Status ✅ (24/12, `ecdaca3`; gates `06-gates-tarefa-17.md`; revisão `07-revisao-tarefa-17.md`).
Herdado da T7 (revisão ciclo 1, `07-revisao-tarefa-7.md`): MENOR A (teste da fila de buscas de horários em `AppointmentNewView.vue:104-115`, com a 1ª resposta segurada) e MENOR B (resposta descartada deve zerar `store.error`, `AppointmentNewView.vue:109,113`); MENOR 2 da T7 ciclo 0 (teste do `role="status"` segurando a API falsa).
ACs literais:
- AC87: "Dado a tela nova em 375 px, então campos com rótulo, alvos de toque com 44 px, foco visível, erros com `role="alert"` e a data/hora legíveis por leitor de tela." Teste (Revisão 18/12): em `AppointmentNewView.test.ts`, `AppointmentSeriesForm.test.ts` e `StaffHourOverridesSection.test.ts`, um caso cada que acha todo campo por rótulo (`getByLabelText`) e o erro por `role="alert"`; em `AppointmentNewView.test.ts`, o resumo e o resultado trazem o dia e a hora por extenso em texto ou `aria-label` (não só "18/12 10:00" solto). 44 px e foco visível: passos do G8 em 375 px, com o resultado anotado.
- AC86: "Dado qualquer texto novo, então vem de `F/i18n/pt-BR.ts` ...; `npm run typecheck`, `npx vitest run`, `npm run build` passam." Teste: G6 (grep por string solta nos `.vue` do diff de todo o módulo, com a saída no relatório) + os testes acima.
- AC-T17a (contraste): "O rótulo "Encaixe" e o aviso do encaixe têm contraste de pelo menos 4,5:1 nos temas atuais." Prova: medição anotada no relatório por tema (a 0007 não prevê token novo).
- G8 completo dos três cortes, os dois papéis, 375 px e desktop, com resultado por passo.
Arquivos: só correções de acabamento nos arquivos do módulo (listar no relatório); proibido abrir feature nova.
Não tocar: backend, componentes do DS (se o contraste exigir token, parar e levar ao parecer do DS).
Testes exigidos: os dos ACs acima.
Gates: G3, G5, G6, G8, G9, G10; G1, G2, G7 n.a. (sem mudança de PHP).
Pronto: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`. Fecha o corte 3 e o módulo; a decisão 0011 vai a "Aplicado" na Fase 6.
