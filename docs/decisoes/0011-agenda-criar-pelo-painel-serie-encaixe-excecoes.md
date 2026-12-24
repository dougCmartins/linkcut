# 0011. Agenda: criar pelo painel, série, encaixe e exceção de jornada

- **Status:** Aplicado
  <!-- Decidido → Em execução → Aplicado. Bloqueado: o executor parou por uma pergunta aberta (ver "Execução"). -->
- **Data da decisão:** 2026-12-07
- **Origem:** chat do arquiteto; o dono aceitou todas as recomendações D1 a D10 da spec em 2026-12-07 (registro em `docs/planos/_registros/decisoes.md`, entrada do topo). Rascunho: `docs/planos/agenda-recorrente-e-encaixe/04-decisao-rascunho.md`. AC30b (cliente que descadastrou e-mails não recebe e-mail nem push do painel) confirmado pelo dono em 2026-12-07.
- **Base:** `docs/planos/agenda-recorrente-e-encaixe/02-spec.md` (aprovada), `00-mapa-codigo.md`, `01-concorrencia.md`; decisões `docs/decisoes/0004-privacidade-da-agenda-do-barbeiro.md`, `0005-bloqueios-e-disponibilidade.md`, `0007-agenda-em-grade.md`, `0008-telas-da-dona-so-para-a-dona.md`, `0009-agendar-na-origem-depois-do-emprestimo.md`.

<!--
Seções 1 a 6: escreve o CHAT DO ARQUITETO. O executor não as altera.
Seção 7: escreve o EXECUTOR (skill executar-decisoes). O arquiteto só lê.
-->

## 1. Contexto
Hoje a dona não cria agendamento pelo painel: só aceita, recusa, conclui, reabre e reatribui; o único POST de criação é o do link público. Cliente que liga, chega no balcão ou pede pelo WhatsApp não pode ser agendado, cliente fixo é marcado um a um, não existe encaixe (hora extra, cliente sem hora) e a jornada só é semanal (não dá para abrir um sábado extra nem mudar o horário de uma semana). Concorrentes cobrem isto com agenda recorrente (F08), cancelar série (F09), encaixe (F59), tempo padrão (F60), jornada por período (F61) e aviso ao profissional (F124). Spec completa e conferida no código em `docs/planos/agenda-recorrente-e-encaixe/02-spec.md`; tarefas em `03-tarefas.md` (T1 a T17, três cortes, cerca de 13 dias).

## 2. Decisões do dono
- D1: o barbeiro cria agendamento só na própria agenda, sem chave nova; a dona cria em qualquer profissional da unidade. Barbeiro sem registro de equipe na unidade: 403.
- D2: o e-mail do cliente é opcional. Com e-mail liga ao cliente global (que não é alterado); sem e-mail guarda só nome e WhatsApp (`client_id` nulo; sem lembrete e sem área do cliente).
- D3: série semanal ou quinzenal, de 2 a 12 ocorrências, mesmo profissional, serviços e horário.
- D4: ocorrência da série que bate em choque, bloqueio, dia fechado, férias ou fim de empréstimo é pulada e relatada com o motivo; as livres são criadas; se todas falham, nada é gravado.
- D5: avulso envia o e-mail "confirmado" a quem tem e-mail; série não envia e-mail por ocorrência (um push resumo ao barbeiro e à dona, menos o autor); cancelar série não envia e-mail; o front oferece "Avisar no WhatsApp" nos três casos. Padrão derivado e reversível (conferência de R4): cliente que descadastrou e-mails (`emails_opted_out_at`) não recebe e-mail nem push do cliente pelo caminho do painel.
- D6: só a dona faz encaixe (ignora choque, intervalo, bloqueio, jornada e dia do serviço; marca `is_fit_in`; reserva o horário também no link público). Barbeiro recebe 403 `FIT_IN_NOT_ALLOWED`.
- D7: pode agendar hoje em hora já iniciada; datas anteriores a hoje (hora da unidade) continuam recusadas; a janela de dias do link público não vale no painel.
- D8: o agendamento criado pela dona nasce `confirmed`.
- D9: exceção de jornada em tabela `staff_hour_overrides` com intervalo de datas (um dia = início igual ao fim), aberto/fechado, horário e intervalo; sem sobreposição por profissional; só a dona edita; vale no link público, no pedido público, nos horários livres do painel e na grade; criar não é impedido por agendamentos já marcados, mas a resposta traz `conflicting_bookings`.
- D10 (sem recomendação; padrão provisório aceito): o encaixe NÃO ignora as férias da barbearia.
- Aviso de tempo padrão (F60): na aba Agenda das configurações aparece aviso (não bloqueante) dos serviços cuja duração não é múltipla do intervalo entre horários.
- Entrega em 3 cortes, cada um funcionando sozinho: 1 (criar pelo painel, encaixe, push), 2 (série e cancelar série), 3 (exceção por período, tempo padrão, grade).
- Texto de tela só em `F/i18n/pt-BR.ts`; erros novos: `DATE_IN_THE_PAST`, `FIT_IN_NOT_ALLOWED`, `SERIES_NOT_FOUND`, `HOUR_OVERRIDE_OVERLAP`.

## 3. Referências
- **`barber-saas`:** nenhuma; o executor não precisa dele. Concorrente (AppBarber/AppBeleza e similares): `docs/planos/agenda-recorrente-e-encaixe/01-concorrencia.md` e `docs/planos/concorrencia/00-catalogo.md` (F08, F09, F59, F60, F61, F124).
- **Código a reaproveitar (backend/src/Domain):** `Schedule/Actions/CreateBookingRequest.php` (lock e choque), `Orchestrator/PublicBooking/Actions/RequestBooking.php:152-198` (regra de horário a extrair), `Orchestrator/PublicBooking/Actions/ShowAvailability.php`, `Client/Actions/FindOrCreateClient.php`, `Client/Actions/ListOptedOutClients.php`, `Orchestrator/ClientEmails/Support/BookingEmails.php`, `Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:87-101` (critério de dono da agenda), `Orchestrator/StaffSchedule/Actions/ManageStaffSchedule.php`, `Team/Actions/FindStaffById.php`, `Schedule/Actions/ListBusySlots.php`.
- **Código a reaproveitar (frontend/src):** `Domain/Schedule/TimeSlotPicker.vue`, `DayPicker.vue`, `ServiceCard.vue`, `StaffPicker.vue` (conferir a opção "qualquer"), `Domain/Team/StaffHoursSection.vue` e `StaffBlocksSection.vue` (molde), `Domain/Settings/ScheduleSettingsTab.vue`, `Dashboard/DashboardView.vue`, `Dashboard/TodayAgendaCard.vue`.
- **Decisões ligadas:** 0004 (escopo de leitura e escrita da agenda do barbeiro), 0005 (bloqueios, `available_weekdays`, `manage_own_blocks`), 0007 (grade; só a T16 depende dela), 0008 (telas da dona só da dona), 0009 (empréstimo; reconferir os testes de AC14 e AC47 quando for aplicada).
- **Figma, telas e prints:** nenhum. Tela nova `/painel/agenda/novo` mobile primeiro (375 px) com os componentes do design system existentes; nada de componente novo.

## 4. Como aplicar
Cada passo é uma tarefa de `docs/planos/agenda-recorrente-e-encaixe/03-tarefas.md` (ACs literais, arquivos, "não tocar", testes e gates lá). Cada tarefa pára ao terminar para revisão (G10). Dependências: 0004 antes de P2, P3, P5, P10; 0005 antes de P2 e P12; 0007 T8 a T10 só para P16.

### Corte 1: agendar pelo painel e encaixe
- [x] **P1 — Base de dados e tipos (T1).** Migrations `booking_series` e colunas `series_id`, `is_fit_in`, `created_by_user_id` em `booking_requests`; `NewBookingRequestData`, `BookingRequestData` e `CreateBookingRequest` estendidos; exceções novas.
  - **Aceite:** testes de T1 verdes; pedido público continua `pending` e `is_fit_in = false`; testes atuais do público passam sem edição. Ver `03-tarefas.md` T1.
- [x] **P2 — Regra de horário compartilhada e horários livres do painel (T2).** Extrair `StaffSlotCheck` sem mudar o público; `GET schedule/free-times`.
  - **Aceite:** AC39 a AC43, AC6 e AC7 (lista), AC15; testes de disponibilidade pública idênticos antes e depois; k6 do público sem piora acima de 50% (ou "com ressalva"). Ver T2.
- [x] **P3 — Criar agendamento pelo painel (T3).** `POST schedule/appointments` com autorização D1, cliente D2, `confirmed` D8, aviso D5 (respeitando descadastro) e push F124.
  - **Aceite:** AC1 a AC20, AC26 a AC31 incluindo AC30b; nenhum caminho fura `SLOT_UNAVAILABLE`. Ver T3.
- [x] **P4 — Encaixe (T4).** `fit_in` só da dona, férias recusam, flag `is_fit_in` nas listas.
  - **Aceite:** AC32 a AC37 e AC4 com encaixe. Ver T4.
- [x] **P5 — Busca de cliente (T5).** `GET schedule/clients` no escopo da 0004, sem dado de outra unidade nem preço.
  - **Aceite:** AC21 a AC25. Ver T5.
- [ ] **P6 — Front base (T6).** Rota, api/store/model, i18n.
  - **Aceite:** AC78 (api), AC86 parcial; typecheck, vitest e build verdes. Ver T6.
- [ ] **P7 — Tela de agendar (T7).** `AppointmentNewView` e botão "Novo agendamento" no painel.
  - **Aceite:** AC77 a AC80, AC82, AC83, AC87 parcial; smoke G8 no celular e no desktop. Ver T7.
- [x] **P8 — Fecho do corte 1 (T8).** ✅ (19/12, `9bb9be0`) Rótulo "Encaixe" no cartão de hoje e G8 do corte.
  - **Aceite:** AC84 e G8 do corte 1. Ver T8. Fim do corte 1 (entregável).

### Corte 2: série
- [x] **P9 — Criar série (T9).** ✅ (19/12, `9647fc1`) `POST schedule/appointments/series`, atômica, pula e relata (D3, D4), push resumo, sem e-mail por ocorrência.
  - **Aceite:** AC38, AC44 a AC53; tempo e consultas da série de 12 medidos e registrados. Ver T9.
- [x] **P10 — Cancelar série (T10).** ✅ (19/12, `a63e742`) `POST schedule/series/{id}/cancel`, total ou parcial, sem e-mail.
  - **Aceite:** AC54 a AC62. Ver T10.
- [x] **P11 — Front da série (T11).** ✅ (19/12, `cf511cd`) "Repetir", resultado com criadas e puladas, WhatsApp.
  - **Aceite:** AC81, AC82 e AC83 (série); G8. Ver T11. Fim do corte 2.

### Corte 3: exceção por período, tempo padrão, grade
- [x] **P12 — Exceção de jornada, backend (T12).** Tabela, Actions, rotas em `StaffSchedule`, `conflicting_bookings`.
  - **Aceite:** AC63 a AC65, AC69, AC70, AC73. Ver T12.
- [x] **P13 — Exceção vale na disponibilidade (T13).** `HoursForDate` em `ShowAvailability`, pedido público e painel.
  - **Aceite:** AC66 a AC68, AC71, AC72; sem exceção, o público responde como antes; k6 do público. Ver T13.
- [x] **P14 — Seção "Horário por período" (T14).**
  - **Aceite:** AC85; G8. Ver T14.
- [x] **P15 — Aviso de tempo padrão (T15).** `services_off_grid` e aviso na aba Agenda.
  - **Aceite:** AC74 a AC76. Ver T15.
- [x] **P16 — Integração com a grade (T16), só com a 0007 T8 a T10 aplicadas.** "Agendar aqui", rótulo "Encaixe", cancelar esta/série.
  - **Aceite:** AC88. Ver T16. Sem a 0007, este passo é pulado e avisado; o módulo fecha sem ele.
- [x] **P17 — Acabamento (T17).** G8 completo, contraste, a11y, G6 do diff inteiro.
  - **Aceite:** AC86 e AC87 completos. Ver T17. Fim do corte 3 e do módulo.

## 5. Fora do escopo
- Editar ou remarcar agendamento criado; editar série (mudar hora de todas).
- Periodicidade mensal ou personalizada, mais de 12 ocorrências, série com encaixe, prévia da série.
- Encaixe pelo barbeiro ou por chave nova; encaixe que ignora férias.
- Motivo de cancelamento obrigatório; e-mail de cancelamento ao cliente.
- Encaixe pela comanda, lista de espera, equipamentos, tempo de serviço por cliente (F62, F63, F64, F103).
- Preço ou duração livres, desconto, cortesia.
- Exceção de jornada por dia da semana dentro do período; barbeiro editando exceção; copiar exceção entre profissionais.
- Grade da 0007 passar a usar o passo do tempo padrão.
- Telefone como chave do cliente global; lembrete manual com antecedência escolhida (F126).
- Mudar a 0004, a 0005 ou o plano da 0007; componente novo no design system.

## 6. Perguntas abertas
- Nenhuma de produto: D1 a D10 estão fechadas.
- Verificações que ficam dentro das tarefas (o executor confere e registra; não precisam do dono): se a 0006 mudou a regra de serviço por barbeiro (T3, R9); se `Notification` enfileira internamente (T3); se os testes da 0004 AC12 usam igualdade exata de `BookingRequestData` (T1, R5); se `StaffPicker` esconde a opção "qualquer" (T7); se `BookingOptionsData` lê exceções (T13); se `ChangeBookingStatus` permite `UPDATE` em lote (T10).
- Padrão derivado, aceito até o dono dizer o contrário: cliente descadastrado de e-mails não recebe o "confirmado" quando agendado pela dona (D5). Alternativa: enviar mesmo assim como aviso transacional.

## 7. Execução
<!-- Preenchido pelo executor. Uma entrada por execução, a mais nova em cima. -->

### 2026-12-24 (rotina 18:45) — P17 (T17), decisão aplicada
- **Feito:** acabamento e acessibilidade das telas novas (`ecdaca3`); rótulo "Encaixe" no próximo atendimento; alvos de toque de 44 px.
- **Evidência:** Vitest 1058, typecheck e build ok; revisão APROVADA no ciclo 1 (`planos/agenda-recorrente-e-encaixe/07-revisao-tarefa-17.md`); relatório `planos/agenda-recorrente-e-encaixe/09-relatorio.md`.
- **Pendente:** smoke dos três cortes com o dono; k6 das T2 e T13.
- **Riscos ou desvios:** dois componentes do design system mudaram (parecer `planos/design-system/parecer-alvo-toque-44px.md`). Restos nos bugs B-0025 a B-0027.

### 2026-12-20 (rotina 08:45) — P12 (T12) aplicado
- **Feito:** tabela `staff_hour_overrides`, CRUD `team/staff/{id}/hour-overrides` (só dona), sobreposição 422 `HOUR_OVERRIDE_OVERLAP` sob transação, `conflicting_bookings`.
- **Commit:** `8b26ed6`, mais o merge na `main`.
- **Provas:** `StaffHourOverridesTest`, `QueryBudgetTest`, `ArchitectureTest`; suíte 792 testes, 0 falhas. Revisão `planos/agenda-recorrente-e-encaixe/07-revisao-tarefa-12.md` APROVADA.
- **Desvios:** caso AC47 da T9 movido para a T13; método `hourOverrides` (não `listHourOverrides`).

### 2026-12-19 (rotina 08:45) — P9 (T9) aplicado
- **Feito:** `POST schedule/appointments/series` (`Orchestrator/AppointmentSeries`, `auth:api` + `tenant`, 201): série semanal ou quinzenal de 2 a 12 ocorrências, numa transação com o lock da unidade; ocorrência ocupada (choque, bloqueio, férias, fim de empréstimo) é pulada e relatada em `skipped` com `date` e `code`; tudo ocupado = `SLOT_UNAVAILABLE` e nada gravado (nem `Client`, P6); barbeiro só na própria agenda; encaixe em série recusado (422); um push resumo, sem e-mail por ocorrência. A série é gravada pela Action nova `Schedule/Actions/CreateBookingSeries`.
- **Commit:** `9647fc1`, mais o merge na `main`.
- **Provas:** `CreateAppointmentSeriesTest` (AC44-AC53, AC38, AC15, AC-T9a) e `BookingSeriesTest`; suíte 755 testes, 0 falhas; `ArchitectureTest` e `QueryBudgetTest` verdes. Gates `planos/agenda-recorrente-e-encaixe/06-gates-tarefa-9.md`; revisão `07-revisao-tarefa-9.md` (ciclo 0 CORRIGIR, ciclo 1 APROVADA).
- **Desvios:** "dia fechado" testado no AC48 (série inteira), não no AC47 (só com a T12); `NotifyStaffOfPanelBooking` ganhou o parâmetro de ocorrências para o resumo.
- **Pendente:** MENOR 2 e 4 na T10 (extrair a autorização copiada; Data na `CreateBookingSeries`); MENOR 3 na T17 (consultas por ocorrência dentro do lock: 12 ocorrências = 76 consultas, ~25 ms de lock).

### 2026-12-19 (rotina 08:45) — P8 (T8) aplicado
- **Feito:** botão "Novo agendamento" no painel (dona e barbeiro) levando a `/painel/agenda/novo`; rótulo "Encaixe" (texto) no cartão da agenda de hoje; `isFitIn`/`seriesId` mapeados de `is_fit_in`/`series_id` no `toRequest` (sem o campo: `false`/`null`).
- **Commit:** `9bb9be0`, mais o merge na `main`.
- **Provas:** `TodayAgendaCard.test.ts` (AC84), `booking.api.test.ts` novo (AC-T8a), `DashboardView.test.ts` com os dois papéis (AC-T8b); Vitest 652, 0 falhas; typecheck e build ok. Gates `planos/agenda-recorrente-e-encaixe/06-gates-tarefa-8.md`; revisão `07-revisao-tarefa-8.md` APROVADA, 0 achados.
- **Pendente:** G8 do corte 1 com o dono (roteiro em `06-gates-tarefa-8.md`); `UpcomingAppointmentCard.vue` sem o rótulo "Encaixe" (levado à T17); textos novos ("Novo agendamento", "Encaixe") são rascunho do executor.

### 2026-12-18 (rotina 18:45) — P7 (T7) aplicado
- **Feito:** tela `/painel/agenda/novo` (`AppointmentNewView`): a dona escolhe profissional, serviço, dia e horário livre (ou liga "Encaixe" com hora livre e aviso); busca de cliente com atraso a partir de 2 caracteres; erro da API com `role="alert"` sem perder os dados; resultado com dia por extenso e "Avisar no WhatsApp". Barbeiro: profissional fixo, sem encaixe; sem `seePrices` não vê preço (P5). Barbeiro sem ficha na equipe vê o aviso de bloqueio.
- **Commits:** `4ba9c04`, mais o merge na `main`.
- **Provas:** `frontend/src/Domain/Schedule/__tests__/AppointmentNewView.test.ts` (AC77-AC83, AC87 parte, AC-T7b, AC-T7c) e `appointmentMessage.test.ts`; Vitest 646, 0 falhas; typecheck e build ok. Gates em `planos/agenda-recorrente-e-encaixe/06-gates-tarefa-7.md`; revisão `07-revisao-tarefa-7.md` (ciclo 0 CORRIGIR, ciclo 1 APROVADA).
- **Desvios:** janela de dias pelo `bookingWindowDays` da unidade (a tarefa não fixava); `errors.api.bookingForbidden` com texto neutro (pendência da T6).
- **Pendente:** G8 com o dono (roteiro em `06-gates-tarefa-7.md`); MENOR A e B na T17; textos novos são rascunho do executor.

### 2026-12-18 (rotina 18:45) — P7a (T7a) aplicado
- **Feito:** perguntas P2 a P5 do plano decididas pela rotina (revisáveis; `_registros/decisoes.md`) e tarefa nova T7a: `GET schedule/free-times` passa a recusar como a criação (profissional emprestado fora do período: 404 `STAFF_NOT_FOUND`; sem cobertura do serviço: `STAFF_SERVICE_UNAVAILABLE`); encaixe que termina às 00:00 ou depois: `SLOT_UNAVAILABLE`, nada gravado; a sugestão de cliente traz o e-mail não vazio mais recente do mesmo WhatsApp, no tenant e no escopo da 0004. P5: o barbeiro sem `seePrices` não vê preço na tela nova (AC-T7c, T7).
- **Commits:** `f54aa61` (plano), `73914c9` (código), merge `4be0aaf` na `main`.
- **Provas:** `PanelFreeTimesTest`, `FitInAppointmentTest`, `SearchBookingClientsTest` (AC-P2a..d, AC-P3a..b, AC-P4a..d); suíte 732 testes, 0 falhas; `QueryBudgetTest` verde sem edição. Gates `planos/agenda-recorrente-e-encaixe/06-gates-tarefa-7a.md`, revisão `07-revisao-tarefa-7a.md` (APROVADA, 0 achados).
- **Pendente:** índice `(tenant_id, client_whatsapp, id)` para a busca (decisão do dono, R11); advisories novos de symfony/* no `composer audit` (dono).

### 2026-12-18 (rotina 13:45) — P6 (T6) aplicado
- **Feito:** camada de dados da tela nova no front: rota `/painel/agenda/novo` (`name: appointment-new`, `requiresAuth`, dona e barbeiro), `appointmentNew.api/store/model` (`POST schedule/appointments` com o corpo exato, `GET free-times`, `GET clients`), textos `appointmentNew.*` e os códigos de erro de T2 a T5 mapeados em `useApiErrors`. A view é um stub; a tela é a T7.
- **Commit:** `27dc893`.
- **Provas:** G3 verde (typecheck, 626 testes Vitest, build); revisão `planos/agenda-recorrente-e-encaixe/07-revisao-tarefa-6.md` APROVADA (0 IMPORTANTE, 2 MENOR).
- **Desvios:** `booking.api.ts` só exporta `toRequest` e `BookingRequestBody`, sem mudar o link público; o store não lê `useTeamStore`/`useSettingsStore` (a view da T7 lê).
- **Pendente:** MENOR 1 (`errors.api.bookingForbidden` diz "agendar", mas o código também vale para aceitar, recusar e concluir do colega) e MENOR 2 (store, acima), ambos na T7. Perguntas P2 a P5 do plano (antes da T7) seguem para a rotina decidir.

### 2026-12-18 (rotina 08:45) — P4 (T4) e P5 (T5) aplicados
- **Feito (P4):** `fit_in` em `POST schedule/appointments` só para a dona (barbeiro: 403 `FIT_IN_NOT_ALLOWED` antes de qualquer consulta, nada gravado); o encaixe pula jornada, intervalo, bloqueio, choque e dias do serviço, e mantém data passada, tenant, empréstimo e férias (D10 = A, `SLOT_UNAVAILABLE`); `is_fit_in` nas listas `requests` e `today` (já vinha da T1, sem mudança de lista); o horário do encaixe some da página pública.
- **Feito (P5):** `GET schedule/clients?q=` (`auth:api` + `tenant`): até 10 clientes distintos por WhatsApp, do escopo da 0004 (barbeiro sem `see_unit_agenda` só vê os próprios), só nome, WhatsApp e e-mail; `LIKE` escapado; busca por telefone só com 2+ dígitos.
- **Commits:** `26846f6` (T4), `bf5f279` (T5), mais o merge na `main`.
- **Provas:** `FitInAppointmentTest` (11 testes, 54 asserções: AC32-AC37, AC4 com encaixe); `SearchBookingClientsTest` (AC21-AC25, AC15 parte) e `QueryBudgetTest` (busca constante); suíte 721 testes, 0 falhas; `--filter=PublicBooking` 49/212. Gates em `planos/agenda-recorrente-e-encaixe/06-gates-tarefa-4.md` e `-5.md`; revisões `07-revisao-tarefa-4.md` e `-5.md` (APROVADA, ciclo 0).
- **Desvios:** (1) `Schedule/Actions/CreateBookingRequest.php` (fora da lista da T4) pula a checagem de choque quando `is_fit_in`; o público não passa a flag; (2) barbeiro que tenta encaixe no colega recebe `FIT_IN_NOT_ALLOWED`, não `BOOKING_FORBIDDEN` (ambos 403); (3) `q` com máximo de 60 caracteres (a spec só pede mínimo 2).
- **Pendente:** encaixe que passa da meia-noite (MENOR da T4, decidir antes da T7); e-mail da sugestão vem do agendamento mais recente, mesmo vazio (MENOR da T5); índice para a busca de clientes se o `EXPLAIN` pesar (G7).

### 2026-12-17 (rotina 18:45) — P3 (T3) aplicado
- **Feito:** rota `POST schedule/appointments` (`Orchestrator/CreateAppointment`, `auth:api` + `tenant`, 201 com `BookingRequestData`): a dona cria para qualquer profissional da unidade e o barbeiro só na própria agenda (403 `BOOKING_FORBIDDEN`); agendamento nasce `confirmed` com `created_by_user_id`; cliente com e-mail vira/usa `Client` global, sem e-mail fica `client_id = null`; data passada 422 `DATE_IN_THE_PAST`; sem janela do público; emprestado depois do fim do empréstimo 404; push só ao barbeiro e à dona da organização, menos o autor; e-mail "confirmado" ao cliente, pulado se ele descadastrou.
- **Commits:** `577663f`, mais o merge na `main`.
- **Provas:** `CreateAppointmentByStaffTest` (37 testes, 159 asserções: AC1-AC20, AC26-AC31, AC30b); suíte 701 testes, 0 falhas; `--filter=PublicBooking` 49/212. Gates em `planos/agenda-recorrente-e-encaixe/06-gates-tarefa-3.md`, revisão em `07-revisao-tarefa-3.md` (ciclo 0 CORRIGIR, ciclo 1 APROVADA).
- **Desvios:** (1) o cliente é resolvido dentro da transação, depois da checagem de horário, e não antes como na seção 5 da spec, para que uma recusa não grave `Client`; (2) erro novo `SERVICE_NOT_FOUND` (404) para serviço de outra unidade, como o AC11 literal (o público devolve 422).
- **Pendente:** 7 MENOR (em `06-gates-tarefa-3.md`); perguntas ao dono no painel: `client_id` na resposta (AC18) e lista de horários livres sem `bookableOn`/cobertura de serviço.

### 2026-12-17 (rotina 13:45) — P2 (T2) aplicado
- **Feito:** regra de "horário livre" extraída de `RequestBooking::candidate` para `Orchestrator/PublicBooking/Support/StaffSlotCheck` (+ `StaffDaySlots`), sem mudar o público; rota `GET schedule/free-times` (`Orchestrator/CreateAppointment`, `auth:api` + `tenant`): dona consulta qualquer profissional da unidade, barbeiro só o próprio (403 `BOOKING_FORBIDDEN`), outra unidade 404, sem janela do público e sem corte de "agora". Resposta `staff_id`, `date`, `is_open`, `times`.
- **Commits:** `e71ee84`, mais o merge na `main`.
- **Provas:** `PanelFreeTimesTest` (8 testes: AC39-AC42, AC6 e AC7 base, AC15, `available_weekdays`), `QueryBudgetTest::test_panel_free_times_query_count_is_constant` (AC43); `--filter=PublicBooking` 49/212 antes e depois (AC-T2a); suíte 664 testes, 0 falhas. Gates em `planos/agenda-recorrente-e-encaixe/06-gates-tarefa-2.md`, revisão em `07-revisao-tarefa-2.md` (APROVADA, ciclo 0).
- **Pendente:** k6 `loadtest/public.js` com o dono (stack fora na nuvem); 3 MENOR (a T3 deve conferir `bookableOn` do barbeiro emprestado; 404 de outra unidade só confere status; aquecimento da medição com 5 profissionais). Em férias `is_open` fica `true` com `times = []`.

### 2026-12-17 (rotina 08:45) — P1 (T1) aplicado
- **Feito:** tabela `booking_series` (com `BelongsToTenant`) e, em `booking_requests`, `series_id`, `is_fit_in` (padrão `false`) e `created_by_user_id` (FKs `nullOnDelete`); `NewBookingRequestData` aceita `client_id` nulo, `status`, `is_fit_in`, `series_id` e autor; `BookingRequestData` ganha `is_fit_in` e `series_id` (aditivo); `CreateBookingRequest` grava o status recebido (o link público segue `pending`). Exceções `DATE_IN_THE_PAST` (422), `FIT_IN_NOT_ALLOWED` (403), `SERIES_NOT_FOUND` (404).
- **Commits:** `979c063`, mais o merge na `main`.
- **Provas:** `CreateBookingRequestTest`, `BookingRequestDataTest`, `BookingSeriesTest` (AC-T1a, AC-T1b, AC37 dados, AC-T1c); suíte 655 testes, 0 falhas. Gates em `planos/agenda-recorrente-e-encaixe/06-gates-tarefa-1.md`, revisão em `07-revisao-tarefa-1.md` (APROVADA, ciclo 0).
- **Conferências:** R5 sem ajuste (nenhuma igualdade exata de `BookingRequestData`); sem chaves de lang para códigos de erro (padrão do envelope).
- **Pendente:** 2 MENOR (cobertura do caminho público dos campos novos, para a T3/T4; `booking_series.created_by_user_id` sem FK, como na spec).

### 2026-12-19 (rotina 13:45) — P10 (T10) aplicado
- **Feito:** `POST schedule/series/{id}/cancel` (`Orchestrator/AppointmentSeries`, 200): cancela as ocorrências pendentes e confirmadas da série (de hoje em diante, ou entre `from_date` e `to_date`), uma a uma por `CancelBookingRequest`, numa transação com lock da unidade; devolve `cancelled` e `kept`; sem e-mail; concluídas e Finance intactos; repetir dá `cancelled = 0`. Barbeiro só cancela ocorrências com o próprio `staff_id` (critério 0004); dona cancela todas. MENOR 2 e 4 da T9: `PanelBooking` (autorização e recusas comuns) e `NewBookingSeriesData`.
- **Commit:** `a63e742`, mais o merge na `main`.
- **Provas:** `CancelAppointmentSeriesTest` (AC54-AC62, AC15 e 2 testes de reatribuição); suíte 770 testes, 0 falhas; pint ok. Gates `planos/agenda-recorrente-e-encaixe/06-gates-tarefa-10.md`; revisão `07-revisao-tarefa-10.md` (ciclo 0 CORRIGIR, ciclo 1 APROVADA).
- **Desvios:** `to_date` sem `from_date` dá 422 (não estava na spec); `kept` definido pelo executor; sem teste de concorrência real (SQLite não trava).

### 2026-12-19 (rotina 18:45) — P11 (T11) aplicado
- **Feito:** `AppointmentSeriesForm` (Repetir, periodicidade, 2 a 12), envio a `POST schedule/appointments/series`, resultado com datas criadas e puladas (motivo traduzido), mensagem de WhatsApp da série; Repetir desabilitado com Encaixe. Corte 2 completo.
- **Commit:** `cf511cd`. **Provas:** 664 testes, 0 falhas; typecheck e build ok; revisão APROVADA. G8 com o dono.

### 2026-12-21 (rotina 08:45) — P15 (T15) aplicado
- **Feito:** `services_off_grid` (somente leitura) em `ShowScheduleSettings`/`ScheduleSettingsData`; aviso na aba Agenda com nomes e intervalo salvo, escondido enquanto o rascunho do intervalo difere do salvo.
- **Commit:** `3b6d41c`, mais o merge na `main`.
- **Provas:** `ServicesOffGridTest`, `ScheduleSettingsTab.test.ts`, `settings.api.test.ts`; suíte 811, Vitest 681, 0 falhas; revisão `07-revisao-tarefa-15.md` APROVADA (ciclo 1). G8 com o dono.
- **Desvios:** `settings.defaults.ts` e `fakeSettingsApi.ts` ganharam `servicesOffGrid: []` (exigido pelo typecheck).

### 2026-12-20 (rotina 18:45) — P14 (T14) aplicado
- **Feito:** seção "Horário por período" na agenda da equipe (lista, cria, remove, aviso de conflitos).
- **Commit:** `bcceebd`, mais o merge na `main`.
- **Provas:** `StaffHourOverridesSection.test.ts`, `StaffAgendaView.test.ts`, `MyAgendaView.test.ts`, `staffSchedule.api/store.test.ts`; Vitest 677, 0 falhas. Revisão `07-revisao-tarefa-14.md` APROVADA. G8 com o dono.
- **Desvios:** nenhum.

### 2026-12-20 (rotina 13:45) — P13 (T13) aplicado
- **Feito:** `HoursForDate` + `ListStaffHourOverridesInRange`; disponibilidade pública, pedido público, horários livres e criação do painel e série seguem a exceção de jornada.
- **Commit:** `8728e57`, mais o merge na `main`.
- **Provas:** `HourOverrideAvailabilityTest`, `HoursForDateTest`, `PanelFreeTimesTest`, `CreateAppointmentByStaffTest`, `CreateAppointmentSeriesTest` (AC47), `QueryBudgetTest`; suíte 809 testes, 0 falhas. Revisão `planos/agenda-recorrente-e-encaixe/07-revisao-tarefa-13.md` APROVADA.
- **Desvios:** teto do pedido público 24→25 (1 leitura de exceções). k6 do G7 pendente (ressalva).

### 2026-12-24 (rotina 13:45) — T16
- **Feito:** P16, "Agendar aqui" na grade, rótulo "Encaixe" e cancelar a série pela folha `698d1df`.
- **Evidência:** Vitest 1039, typecheck e build ok; revisão APROVADA no ciclo 1 (`planos/agenda-recorrente-e-encaixe/07-revisao-tarefa-16.md`).
- **Pendente:** T17 (acabamento). Smoke no navegador com o dono.
- **Perguntas:** textos novos são rascunho da rotina.
- **Riscos ou desvios:** com parte da série mantida, o WhatsApp diz só quantos horários foram cancelados; barbeiro com ocorrência reatribuída vê "Cancelar a série…" e a API recusa.
