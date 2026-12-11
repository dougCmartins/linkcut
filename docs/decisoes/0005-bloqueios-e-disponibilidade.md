# 0005. Bloqueios e disponibilidade

- **Status:** Aplicado
  <!-- Decidido → Em execução → Aplicado. Bloqueado: o executor parou por uma pergunta aberta (ver "Execução"). -->
- **Data da decisão:** 2026-12-05
- **Origem:** chat do arquiteto (resumo da conversa com o dono; decisões D1 a D6 registradas em `docs/planos/_registros/decisoes.md`)
- **Base:** `docs/decisoes/0002-filiais-e-equipe-telas.md` (a regra da linha 34 muda só no ponto abaixo); `docs/adr/0002-organizacao-com-filiais.md` não foi lida para este rascunho.

<!--
Seções 1 a 6: escreve o CHAT DO ARQUITETO. O executor não as altera.
Seção 7: escreve o EXECUTOR (skill executar-decisoes). O arquiteto só lê.
-->

## 1. Contexto
O módulo cobre três lacunas da concorrência (AppBarber e AppBeleza): o barbeiro bloquear a própria agenda pelo celular (F49), desbloquear horários em lote (F05) e restringir um serviço a certos dias da semana (F55). Hoje só a dona bloqueia a agenda de um barbeiro (`ManageStaffSchedule` exige dona nos métodos de bloqueio), não há desbloqueio em lote e o serviço não tem restrição de dia.

Esta decisão **substitui, só neste ponto, a regra da 0002** (`docs/decisoes/0002-filiais-e-equipe-telas.md:34`), "o barbeiro não trava a agenda dele": a partir de agora o barbeiro pode criar e remover os PRÓPRIOS bloqueios **se a dona ligar a chave nova `manage_own_blocks`** (desligada por padrão). O restante da 0002 segue valendo: horários, intervalo e serviços do barbeiro continuam só da dona. A 0002 já previa essa chave (linha 36: "só entra como uma chave de permissão nova, desligada por padrão e ligada pela dona").

Atenção de segurança: `FindStaffByUser` ignora o escopo de unidade e usa `first()`; o isolamento entre unidades precisa de teste.

## 2. Decisões do dono
Todas em 2026-12-05.
- D1 = A: permissão nova `manage_own_blocks` (padrão false), com toggle na tela da equipe; o barbeiro com a chave cria e remove os próprios bloqueios.
- D2 = A: bloquear sobre horário com agendamento cria o bloqueio e avisa a contagem (`conflicting_bookings`); não impede, não cancela.
- D3 = A: o desbloqueio em lote remove só bloqueios pontuais inteiramente dentro do período; os recorrentes ficam e são contados (`recurring_untouched`); período máximo de 366 dias.
- D4 = A: coluna JSON `available_weekdays` em `services` (nulo = todos os dias).
- D5 = B: tela mínima "Minha agenda" para o barbeiro, em rota própria sem `requiresOwner`, reaproveitando `StaffBlocksSection.vue`, visível só com a chave.
- D6: na página pública, dia restrito só fica sem horários (sem ajuste visual).
- Componente de DS `WeekdayChips`: extraído do inline atual de `StaffBlocksSection.vue:80-91`, com foco visível e altura de toque de pelo menos 44 px.
- A dona continua podendo tudo na própria unidade; nenhum acesso entre unidades.

## 3. Referências
- **Plano do módulo:** `docs/planos/bloqueios-e-disponibilidade/` (`01-concorrencia.md`, `02-spec.md` com os ACs, `03-tarefas.md` com T1 a T8, `00-status.md`).
- **`barber-saas`:** não se aplica.
- **Figma, telas e prints:** nenhum. Referência de design: `docs/planos/agenda-em-grade/02b-design-system.md`.

## 4. Como aplicar
Passos em ordem, um por tarefa de `03-tarefas.md` (os ACs literais estão lá e em `02-spec.md`, seção 4).

- [x] **P1 — Base: migrações, models, Data e permissão (T1).** Colunas `staff_permissions.manage_own_blocks` e `services.available_weekdays`; models, `StaffPermissionsData`, mapeadores e atualização de permissões.
  - **Aceite:** AC1 e AC2 (`ManageOwnBlocksPermissionTest`); `php artisan test` e `vendor/bin/pint --test` verdes.
- [x] **P2 — Autorização dos bloqueios e isolamento (T2).** `authorizeBlocks` em listar, criar e remover; busca do staff do usuário pela unidade atual.
  - **Aceite:** AC3 a AC10b (`StaffBlocksAuthorizationTest`, `StaffBlocksIsolationTest`), com os testes de negação provando que nada mudou no banco; `ArchitectureTest` verde.
- [x] **P3 — Aviso de conflito (T3).** `CreatedStaffTimeBlockData` com `conflicting_bookings`.
  - **Aceite:** AC11 a AC13 (`CreateBlockConflictTest`).
- [x] **P4 — Desbloqueio em lote (T4).** `POST team/staff/{id}/blocks/clear`, período máximo de 366 dias.
  - **Aceite:** AC14 a AC21 e AC19b (`ClearStaffTimeBlocksTest`, `ClearBlocksFreesAvailabilityTest`); chamada de lote incluída nos testes de AC3, AC6, AC8 e AC17.
- [x] **P5 — Serviço por dia da semana, backend (T5).** `available_weekdays` em Data, `syncServices`, `AvailableTimes`, `ShowAvailability`, `RequestBooking` e clonagem.
  - **Aceite:** AC22 a AC32 (`ServiceWeekdaysTest`, `ServiceAvailabilityWeekdaysTest`, `CloneUnitSettingsTest`); k6 `loadtest/public.js` sem piora acima de 50% no p95 (ou fechamento com ressalva se a stack estiver fora).
- [x] **P6 — `WeekdayChips` e dias no serviço, front (T6).** Componente novo, `ServiceRow`, `StaffBlocksSection` usando o componente.
  - **Aceite:** AC34, AC36, AC37 (`WeekdayChips.test.ts`, `ServiceRow.test.ts`, `StaffBlocksSection.test.ts`); `npx vitest run`, `npm run typecheck` e build verdes; passos de tela no celular e no desktop.
- [x] **P7 — Toggle da permissão na equipe, front (T7).**
  - **Aceite:** AC33 (`TeamView.test.ts`, `team.api.test.ts`); passo de tela: a dona liga o toggle e o valor persiste ao recarregar.
- [x] **P8 — Tela "Minha agenda" do barbeiro (T8).** Rota `/painel/minha-agenda`, `MyAgendaView.vue`, `loadBlocks`, aviso de conflito, link no painel só com a chave.
  - **Aceite:** AC38 a AC40 (`MyAgendaView.test.ts`, `staffSchedule.store.test.ts`, `StaffBlocksSection.test.ts`, `DashboardTeam.test.ts`); passo de tela com `barbeiro@cortefino.app` (com e sem a chave); `docs/proximos-passos.md` atualizado.

## 5. Fora do escopo
- Tela de grade (clique/arrasto) para bloquear: módulo "Agenda em grade".
- Tela de desbloqueio em lote (só a API e a função no front).
- Horários de trabalho e serviços do barbeiro na "Minha agenda" (continuam só da dona).
- Cancelar ou remanejar agendamentos que caem num bloqueio; notificar cliente.
- Bloqueio de dia inteiro com um clique ou de todos os profissionais de uma vez.
- Restrição de dia por profissional; ajuste visual da página pública para dia restrito.
- Lote sobre bloqueios recorrentes; recortar bloqueios que cruzam a borda.
- Mexer em `see_unit_agenda` e na privacidade da agenda (outro módulo, `docs/planos/privacidade-agenda-barbeiro/`).

## 6. Perguntas abertas
- nenhuma

## 7. Execução
<!-- Preenchido pelo executor. Uma entrada por execução, a mais nova em cima. -->

### 2026-12-11 (rotina 13:45) — P8 (decisão aplicada)
- **Feito:** P8 (T8) `4283d5f`: tela "Minha agenda" (`/painel/minha-agenda`, sem `requiresOwner`) para o barbeiro com a chave, só com os próprios bloqueios (`loadBlocks`, sem horários nem serviços); dona e barbeiro sem a chave voltam ao painel; link no painel só com a chave; aviso de conflito com a contagem também na tela da dona; `clearStaffBlocks` na API do front, sem tela.
- **Gates:** G3 ✅ (98 arquivos, 534 testes, typecheck e build ok) G5 ✅ G6 ✅ G9 ✅ G10 ✅ (ciclo 0, 2 MENOR) · G1/G2/G4/G7/G8 n.a.
- **Evidência:** `docs/planos/bloqueios-e-disponibilidade/06-gates-tarefa-8.md`, `07-revisao-tarefa-8.md`, `09-relatorio.md`.
- **Pendências:** smoke no navegador (dono, roteiros em `00-status.md`); k6 da T5; perguntas I3 e texto da spec (painel).
- **Próximo:** nenhum nesta decisão. A rotina segue para a 0010.

### 2026-12-11 (rotina 08:45) — P6
- **Feito:** P6 (T6) `cd4c927` (wip) + `6586d75`: componente `WeekdayChips` (acessível, toque de 44 px, foco visível, emite 0-6 ordenado); dias do serviço no `ServiceRow` (`available_weekdays` ordenado ou `null` = todos os dias, ida e volta na API); bloqueio semanal da `StaffBlocksSection` usando o componente.
- **Gates:** G3 ✅ (96 arquivos, 517 testes, typecheck e build ok) G5 ✅ G6 ✅ G9 ✅ G10 ✅ (ciclo 0, 5 MENOR) · G1/G2/G4/G7/G8 n.a.
- **Evidência:** `docs/planos/bloqueios-e-disponibilidade/06-gates-tarefa-6.md`, `07-revisao-tarefa-6.md`.
- **Pendências:** smoke no navegador (dono, roteiro em `00-status.md`).
- **Próximo:** P8 (tela "Minha agenda" do barbeiro), que fecha a decisão.

### 2026-12-10 (rotina 18:45) — P5
- **Feito:** P5 (T5) `fa136c6`, `e95f290`, `bdbf824`, `43a805a` (wip) + `6c7a2d2`: `available_weekdays` no serviço (salvar, ler, validar 0-6 sem repetidos e não vazio, clonar); disponibilidade pública com dias vetados vazios e interseção de serviços; pedido público em dia vetado recusado com `SlotUnavailableException`; dia no fuso da barbearia; cache público invalidado ao salvar.
- **Gates:** G1 ✅ (1 ciclo: ordem de imports) G2 ✅ (556 testes, 2715 asserções, 0 falhas) G5 ✅ G6 ✅ G7 ✅ com ressalva (sem N+1; k6 sem stack) G10 ✅ (1 ciclo: teste de isolamento AC29 reforçado, teste de fuso novo) · G3/G4/G8 n.a.
- **Evidência:** `docs/planos/bloqueios-e-disponibilidade/06-gates-tarefa-5.md`, `07-revisao-tarefa-5.md`.
- **Pendências:** k6 de `loadtest/public.js` com a stack no ar (dono); sem orçamento de queries específico para a restrição (baixo).
- **Próximo:** P6 (componente `WeekdayChips` e dias no serviço, front).

### 2026-12-10 (rotina 13:45) — P3 e P4
- **Feito:** P3 (T3) `1897c59` + `8a6543a`: criar bloqueio devolve `conflicting_bookings` (pontual: agendamentos bloqueantes do próprio staff sobrepostos, numa consulta só; semanal: `null`), sem dados de cliente. P4 (T4) `8516607` + `e27e006`: `POST team/staff/{id}/blocks/clear` apaga só pontuais inteiramente dentro do período (≤ 366 dias), nunca semanais (`recurring_untouched`), com a autorização da P2.
- **Gates:** T3 G1 ✅ G2 ✅ (524 testes) G5 ✅ G6 ✅ G7 ✅ G10 ✅ (ciclo 0) · T4 G1 ✅ G2 ✅ (540 testes, 2660 asserções, 0 falhas) G5 ✅ G6 ✅ G7 ✅ G10 ✅ (1 ciclo: testes reforçados) · G3/G4/G8 n.a.
- **Evidência:** `docs/planos/bloqueios-e-disponibilidade/06-gates-tarefa-3.md`, `06-gates-tarefa-3-g7.md`, `07-revisao-tarefa-3.md`, `06-gates-tarefa-4.md`, `06-gates-tarefa-4-g7.md`, `07-revisao-tarefa-4.md`.
- **Pendências:** pergunta I3 ao dono (`recurring_untouched` conta só semanais cuja linha cai inteira no período); MENOR da T3 (teste de adjacência na borda).
- **Próximo:** P5 (serviço por dia da semana, backend).

### 2026-12-10 (rotina 08:45) — P2
- **Feito:** P2 (T2) `e9e6285` (com `ee19728`): `authorizeBlocks` em listar, criar e remover bloqueios. Dona: acesso total na própria unidade. Barbeiro com `manage_own_blocks` na unidade atual: só o próprio staff (colega → 403 `STAFF_FORBIDDEN`; outra unidade → 404 `STAFF_NOT_FOUND`). Sem a chave → 403 `OWNER_REQUIRED`. Horários e serviços seguem só da dona. Nova `FindStaffByUserInCurrentUnit` (escopo de tenant); `FindStaffByUser` intacto.
- **Gates:** G1 ✅ G2 ✅ (518 testes, 2588 asserções, 0 falhas) G5 ✅ G6 ✅ G7 ✅ (sem N+1) G9 ✅ G10 ✅ (1 ciclo: teste do AC7b passaria sem o escopo de tenant; conferências por ids exatos); G3/G4 n.a.; G8 n.a.
- **Evidência:** `docs/planos/bloqueios-e-disponibilidade/06-gates-tarefa-2.md`, `07-performance-tarefa-2.md`, `08-revisao-tarefa-2.md`.
- **Pendências:** texto da spec (`02-spec.md:104`) descreve a ordem inversa da implementada; rota de bloqueios fora do `QueryBudgetTest` (baixo). O lote (AC3/AC6/AC8) entra na T4 pelo mesmo provider.
- **Próximo:** P3 (aviso de conflito) ou P5 (serviço por dia, backend).

### 2026-12-09 (rotina 18:45) — P1 e P7
- **Feito:** P1 (T1) `2538547`: colunas `staff_permissions.manage_own_blocks` (default `false`) e `services.available_weekdays` (json, nula); a chave volta em `StaffData.permissions`; o PATCH de permissões mantém o valor guardado quando o campo vem omitido. P7 (T7) `45fb37c`: toggle "Pode gerenciar os próprios bloqueios" na Equipe, só para a dona.
- **Gates:** T1 G1 ✅ G2 ✅ (497 testes, 2469 asserções, 0 falhas) G5 ✅ G6 ✅ G9 ✅ G10 ✅ (1 ciclo: campo omitido revogava a chave) · T7 G3 ✅ (vitest 500/500, typecheck, build) G5 ✅ G6 ✅ G9 ✅ G10 ✅; G7 n.a.; G8 n.a. (roteiro de smoke em `docs/planos/bloqueios-e-disponibilidade/00-status.md`).
- **Evidência:** `docs/planos/bloqueios-e-disponibilidade/06-gates-tarefa-1.md`, `06-gates-tarefa-7.md`, `07-revisao-tarefa-1.md`, `07-revisao-tarefa-7.md`.
- **Pendências:** nenhuma que bloqueie. A chave ainda não tem efeito (a autorização dos bloqueios é a P2). Ao mudar o barbeiro de unidade (`PlaceStaffInUnit`), a chave não é copiada e volta a `false` (lado seguro).
- **Próximo:** P2 (autorização dos bloqueios e isolamento).
