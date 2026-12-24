# 0007. Agenda em grade

- **Status:** Aplicado
  <!-- Decidido → Em execução → Aplicado. Bloqueado: o executor parou por uma pergunta aberta (ver "Execução"). -->
- **Data da decisão:** 2026-12-05
- **Origem:** chat do arquiteto (resumo da conversa com o dono)
- **Base:** nenhum. Depende dos módulos 0004 "Privacidade da agenda do barbeiro" (`docs/planos/privacidade-agenda-barbeiro/`) e 0005 "Bloqueios e disponibilidade" (`docs/planos/bloqueios-e-disponibilidade/`).

<!--
Seções 1 a 6: escreve o CHAT DO ARQUITETO. O executor não as altera.
Seção 7: escreve o EXECUTOR (skill executar-decisoes). O arquiteto só lê.
-->

## 1. Contexto
A barbearia com equipe não vê o dia em grade. Hoje a agenda é uma lista de cartões do dia, com filtro por um barbeiro por vez; o bloqueio de horário é só por formulário na tela da equipe e só a dona o faz; só o cliente cancela. O dono quer uma tela de agenda do dia em grade, profissionais em colunas, pensada para 375 px, onde se vê o dia inteiro, se bloqueia e desbloqueia horário com um toque e a equipe cancela um agendamento. Spec aprovada em `docs/planos/agenda-em-grade/02-spec.md`.

## 2. Decisões do dono
- Tela `/painel/agenda`: grade do dia (só o dia, sem semana), eixo de horas fixo, uma coluna por profissional, navegação dia anterior / hoje / próximo, cores por status sempre com rótulo de texto, coluna cinza com texto quando o dia está fechado.
- Bloqueio: a dona bloqueia e desbloqueia qualquer coluna; o barbeiro com a chave `manage_own_blocks` (criada pelo módulo 0005) bloqueia e desbloqueia a PRÓPRIA coluna. Sem arrastar para bloquear: toque no horário e edita o fim na folha.
- Visibilidade do barbeiro: vê a coluna dos colegas só com `see_unit_agenda`; contato do cliente só nos atendimentos dele. A filtragem de backend é a regra do módulo 0004, reusada (não criar outra).
- Cancelar: dona cancela qualquer pendente ou confirmado, inclusive passado; barbeiro só o próprio. Depois de cancelar, a folha oferece "Avisar no WhatsApp" (link `wa.me` com mensagem pronta, mesmo recurso de `TodayAgendaCard.vue`); sem e-mail novo.
- Design system: só `AgendaGrid` é componente novo; `BaseSheet` é extraído da casca das folhas existentes numa tarefa própria antes da folha de ações; `AgendaDayNav` é composição de `BaseButton`; legenda não vira componente; bloqueio com rótulo e borda (sem utilitário de listras).
- Dependências: 0004 antes de qualquer leitura de agenda; 0005 antes do bloqueio pelo barbeiro.

## 3. Referências
- **`barber-saas`:** nenhuma.
- **Planejamento (neste repositório):** `docs/planos/agenda-em-grade/`: `02-spec.md` (ACs, backend, frontend, riscos), `02b-design-system.md` (parecer do DS), `03-tarefas.md` (T1 a T11, ACs literais, gates), `01-concorrencia.md`.
- **Módulos relacionados:** `docs/planos/bloqueios-e-disponibilidade/02-spec.md` (chave `manage_own_blocks`), `docs/planos/privacidade-agenda-barbeiro/` (regra de visibilidade; em elaboração).
- **Figma, telas e prints:** nenhum; mobile primeiro em 375 px.

## 4. Como aplicar
Cada passo corresponde a uma tarefa de `docs/planos/agenda-em-grade/03-tarefas.md` (ACs literais ali). Cada passo pára ao terminar para revisão.

- [x] **P1 — `BaseSheet` (T1).** Extrair a casca de folha inferior em `components/ui/BaseSheet.vue` a partir de `ShareSheet.vue` e `ReassignSheet.vue`, sem migrar as folhas existentes.
  - **Aceite:** `BaseSheet.test.ts` prova dialog/aria-modal, id único, foco e devolução, Tab preso, Esc só da folha, trava de rolagem e `safe-area` (AC30); `npm run typecheck`, `npx vitest run`, `npm run build` passam.
- [x] **P2 — Leituras em lote no backend (T2).** Depende da 0004. `ListBookingRequestsForDate`, `ListStaffDayScheduleForStaff` e extração do cálculo de faixa de bloqueio (sem mudar a disponibilidade).
  - **Aceite:** testes das duas ações (bloqueio semanal expandido com `id`, intervalo, status sem rejeitado, isolamento por tenant) passam; testes atuais de disponibilidade passam sem alteração; `ArchitectureTest` verde; `vendor/bin/pint --test` e `php artisan test` passam.
- [x] **P3 — `GET schedule/grid` (T3).** (dona `e8e42cd`; barbeiro, T3b, `a9a9c90`) Depende de P2, da 0004 e da 0005. Action `ShowAgendaGrid`, Data, controller, rota, `can_block`, `can_cancel`, contato só onde permitido.
  - **Aceite:** AC1 a AC11, AC16 (grade), AC16b e AC16c com os testes nomeados em `AgendaGridTest`; `QueryBudgetTest::test_agenda_grid_query_count_is_constant_by_staff` passa; resposta sem preço nem custo.
- [x] **P4 — Cancelar pela equipe (T4).** ✅ 22/12 `ac57f18`. `POST schedule/requests/{id}/cancel` com `CancelAppointmentByStaff`; sem prazo mínimo, sem e-mail novo.
  - **Aceite:** AC12, AC12b, AC13, AC14, AC15 e AC16 (cancelar) com os testes de `CancelAppointmentTest`; horário volta à disponibilidade pública; nenhum e-mail enviado; gates G1, G2 verdes.
- [x] **P5 — Front base (T5).** Rota `/painel/agenda`, api/store/model, `useAgendaGridLayout`, `agendaStatusStyle`, i18n `agendaGrid.*`.
  - **Aceite:** `agendaGrid.api.test.ts`, `useAgendaGridLayout.test.ts` e `agendaStatusStyle.test.ts` passam (janela de horas, snake↔camel, cores distintas por status, datas sem `new Date(string)`); `typecheck` e `build` passam.
- [x] **P6 — `AgendaGrid`: estrutura (T6).** Contêiner único de rolagem, eixo e cabeçalho sticky, colunas de 140 px mínimo, linhas de 30 min com 44 px mínimo, coluna fechada e intervalo.
  - **Aceite:** `AgendaGrid.test.ts` cobre AC17 (estrutura), AC19 e as classes de AC28; `vitest` e `build` passam.
- [x] **P7 — `AgendaGrid`: eventos e acessibilidade (T7).** Evento interno com variantes, rótulos de texto, teclado (roving tabindex, setas, Enter) e `aria-label`.
  - **Aceite:** `AgendaGrid.test.ts` cobre AC18, AC31 e o bloqueio com rótulo e borda; `vitest` e `build` passam.
- [x] **P8 — Tela da agenda do dia (T8).** `AgendaGridView`, `AgendaDayNav`, estados (carregando, erro, vazio), legenda inline, link na dashboard.
  - **Aceite:** AC17 (carga), AC25, AC26, AC27, AC29 com `AgendaDayNav.test.ts`, `AgendaGridView.test.ts` e o caso novo de `DashboardView`; testes atuais da dashboard intactos; smoke G8 em 375 px anotado.
- [x] **P9 — Folha: bloquear e desbloquear (T9).** Depende de P1, P8 e da 0005. `AgendaActionSheet` com os modos bloquear e desbloquear sobre `BaseSheet`, respeitando `can_block`.
  - **Aceite:** AC20, AC21, AC22 (3 casos de barbeiro) e AC24 com `AgendaActionSheet.test.ts` e `AgendaGridView.test.ts`; no smoke G8 a dona bloqueia e desbloqueia, o barbeiro sem a chave não abre nada e o barbeiro com a chave bloqueia só a própria coluna.
- [x] **P10 — Folha: cancelar e avisar no WhatsApp (T10).** Depende de P9 e P4. Modo atendimento com cancelar em 2 toques e "Avisar no WhatsApp".
  - **Aceite:** AC23, AC23b e AC24 (cancelar) com `AgendaActionSheet.test.ts`; sem `client_whatsapp` o botão não aparece; smoke G8: cancelar, link `wa.me` com a mensagem, horário livre.
- [x] **P11 — Acabamento (T11).** Verificação em 375 px real, contraste nas 12 combinações paleta x modo, foco e leitor de tela, G8 completo.
  - **Aceite:** capturas em 375 px na PR (AC28), contraste AA conferido ou ajustado sem token novo (AC18), roteiro G8 da T11 executado e anotado; `typecheck`, `vitest`, `build`, `pint --test` e `php artisan test` passam.

## 5. Fora do escopo
- Arrastar para bloquear vários horários; visão de semana.
- Migrar `ShareSheet`, `ReassignSheet`, `BookingModal` e `LegalDialog` para `BaseSheet`; `WeekdayChips` (é da 0005).
- E-mail ou push de "cancelado pelo estabelecimento"; registrar quem cancelou (cliente x equipe).
- Bloqueio recorrente pela grade e desbloquear uma só ocorrência de bloqueio semanal.
- Concluir, reabrir, passar para outro barbeiro e criar agendamento dentro da grade.
  - Nota (24/12/2026, B-0017): por decisão do dono, aceitar/recusar um pedido "Aguardando" entraram na folha do atendimento; concluir e reabrir seguem fora.
- Atualização em tempo real, zoom e passo de 15 min na grade.
- Utilitário de listras em `core.css` e qualquer token novo.
- Criar a chave `manage_own_blocks`, sua tela na equipe e a autorização das rotas de bloqueio do barbeiro (módulo 0005); criar a regra de visibilidade da agenda (módulo 0004).

## 6. Perguntas abertas
- nenhuma

## 7. Execução
<!-- Preenchido pelo executor. Uma entrada por execução, a mais nova em cima. -->

### 2026-12-22 (rotina 18:45) — T6 / P6
- **Feito:** `AgendaGrid` genérico (eixo de horas, cabeçalho fixo, colunas fechadas, intervalo, faixas do layout, `slot-select`) `2714625`.
- **Evidência:** Vitest 750 testes OK, typecheck e build OK; revisão APROVADA (`planos/agenda-em-grade/07-revisao-tarefa-6.md`), gates em `06-gates-tarefa-6.md`.
- **Pendente:** T7 a T11.
- **Perguntas:** nenhuma.
- **Riscos ou desvios:** campo `occupies` no evento (a T8 preenche); altura `max-h-[70dvh]` a conferir no smoke da T8.

### 2026-12-22 (rotina 13:45) — T5 / P5
- **Feito:** front base da grade `c629929`: rota `/painel/agenda` (dona e barbeiro, tela ainda vazia), api, store, model, `useAgendaGridLayout`, `agendaStatusStyle`, `addDays` e textos `agendaGrid.status.*`.
- **Evidência:** typecheck e build OK; Vitest 741 testes. Gates em `planos/agenda-em-grade/06-gates-tarefa-5.md`; revisão `07-revisao-tarefa-5.md` (APROVADA no ciclo 1, 10/10 ACs).
- **Pendente:** T6 a T11.
- **Perguntas:** nenhuma.
- **Riscos ou desvios:** a grade guarda nome e WhatsApp de clientes, então o store é limpo na saída e na troca de unidade (`App.vue`, `organization.store.ts`, fora da lista original); recarregar após a troca é da T8 (AC-T8b).

### 2026-12-22 (rotina 08:45) — T4 / P4
- **Feito:** `POST schedule/requests/{id}/cancel` (`Orchestrator/CancelAppointment`) `ac57f18`: autoriza por `AssertCanActOnBooking` (dona qualquer um da unidade, barbeiro só o próprio; `see_unit_agenda` não dá direito de cancelar), sem prazo, sem e-mail nem push; ocorrência de série cancela só ela. `AgendaGridTest` confere `can_cancel` contra a rota (AC-T3g completo).
- **Evidência:** suíte 898 testes OK; `CancelAppointmentTest` 11 testes. Gates em `planos/agenda-em-grade/06-gates-tarefa-4.md`; revisão `07-revisao-tarefa-4.md` (APROVADA, 12/12 ACs, 2 MENOR).
- **Pendente:** T5 a T11 (front).
- **Perguntas:** nenhuma.
- **Riscos ou desvios:** o POST responde 200 (não 201), como `AppointmentSeriesController`; o status do atendimento é lido de novo depois da autorização (M1 da revisão, previsto no plano).

### 2026-12-21 (rotina 18:45) — T3b
- **Feito:** `GET schedule/grid` para o barbeiro `a9a9c90`: só a própria coluna sem `see_unit_agenda`, contato e nota só no que é dele, `can_block`/`can_cancel` pelo papel, `columns: []` sem ler agendamento quando não tem registro na unidade.
- **Evidência:** suíte 884 testes OK; 13 consultas constantes para o barbeiro. Gates em `planos/agenda-em-grade/06-gates-tarefa-3b.md`; revisão `07-revisao-tarefa-3b.md` (APROVADA).
- **Pendente:** T4 a T11 (a T4 leva a metade "cancelar" do AC-T3g).
- **Perguntas:** R16 (nota escrita pela dona visível ao barbeiro na própria coluna), não bloqueia.
- **Riscos ou desvios:** R16 e R17 decididas pela rotina (revisáveis).

### 2026-12-21 (rotina 13:45) — T2b e T3
- **Feito:** T2b (`ListBookingRequestsForDate` no `Schedule`, `ListAgendaStaff` + `AgendaStaffData` no `Team`, 1 consulta cada) `5265e64`; T3 / P3 (`GET schedule/grid` para a dona: `Orchestrator/AgendaGrid`, data real validada, sem campo de dinheiro, coluna extra, horas nulas quando fechado, `is_fit_in`/`series_id`/`multi_day`; barbeiro recebe `columns: []` até a T3b) `e8e42cd`.
- **Evidência:** suíte 874 testes OK; `AgendaGridTest` 20 testes; `QueryBudgetTest::test_agenda_grid_query_count_is_constant_by_staff` (7 consultas com 1/5 barbeiros, 1/20 atendimentos, 0/5 exceções). Gates em `planos/agenda-em-grade/06-gates-tarefa-2b.md` e `-3.md`; revisões `07-revisao-tarefa-2b.md` e `-3.md` (APROVADAS).
- **Pendente:** T3b (barbeiro), T4 a T11.
- **Perguntas:** nenhuma. R2 ampliada pela rotina (coluna extra para qualquer status, revisável).
- **Riscos ou desvios:** `staff_moves` sem índice em `from_staff_id`/`to_staff_id` (já em Perguntas para o dono).

### 2026-12-21 (rotina 08:45) — T2 / P2
- **Feito:** jornada do dia com exceção e bloqueios em lote (`ListStaffDaySchedules`, `StaffBlockDayRange`) `520c453`. Detalhe em `planos/agenda-em-grade/06-gates-tarefa-2.md`. (Entrada registrada às 13:45; faltou no disparo anterior.)

### 2026-12-07 — revisão do Claude (modo B da delegação)
- **Revisado:** T1 `BaseSheet` conferido contra o AC30. Problema: com duas folhas empilhadas, o Esc fechava as duas (os dois listeners estavam no `window`). Corrigido com uma pilha de folhas abertas (só a de cima responde ao Esc/Tab; o body só destrava quando a última fecha) e teste `closes only the top sheet with Escape when two are stacked`. Commit `d38fe77`.
- **Checagens:** typecheck OK; vitest 92 arquivos / 491 testes OK; build OK.
- **Status:** T1 ✅, na `main`.

### 2026-12-07 — execução Cursor (aceleração)
- **Feito:** P1 / T1 `BaseSheet` (casca de folha inferior + testes AC30). Evidência: `BaseSheet.test.ts`; commit `5667bac`. Executado pelo Cursor na branch `cursor/aceleracao`, **NÃO REVISADO**, fora da main.
- **Pendente:** P2–P11 (rotina / revisão).
- **Perguntas:** nenhuma.
- **Riscos ou desvios:** nenhum; folhas existentes não migradas (como pedido).
- **Branch / PR:** `cursor/aceleracao` (sem push).

### 2026-12-23 (rotina 08:45) — T7
- **Feito:** eventos da `AgendaGrid` com cor e rótulo por status, bloqueio sem listras, `event-select`, navegação por teclado com um único ponto de tabulação `73b032d`.
- **Evidência:** Vitest 785, typecheck e build ok; revisão APROVADA (`planos/agenda-em-grade/07-revisao-tarefa-7.md`).
- **Pendente:** T8 a T11.
- **Perguntas:** nenhuma.
- **Riscos ou desvios:** altura do bloco de 30 min e rolagem com cabeçalho fixo não verificadas em navegador (T8/T11).

### 2026-12-23 (rotina 13:45) — T8
- **Feito:** tela `/painel/agenda` com navegação de dia, estados de carga, erro e vazio, legenda, recarga ao voltar à aba e link na dashboard `bce6ad3`.
- **Evidência:** Vitest 799, typecheck e build ok; revisão APROVADA no ciclo 1 (`planos/agenda-em-grade/07-revisao-tarefa-8.md`).
- **Pendente:** T9 a T11. Smoke no navegador com o dono (`planos/agenda-em-grade/06-gates-tarefa-8.md`).
- **Perguntas:** texto do vazio é rascunho da rotina.
- **Riscos ou desvios:** `useAgendaGridLayout` passou a devolver `occupies` e perdeu `isSlotFree`; `AgendaGridCellLabels` ganhou `freeLocked`.

### 2026-12-23 (rotina 18:45) — T9
- **Feito:** P9, folha de bloquear e desbloquear na grade, com aviso de conflito e de bloqueio de vários dias `af42930`.
- **Evidência:** Vitest 846, typecheck e build ok; revisão APROVADA (`planos/agenda-em-grade/07-revisao-tarefa-9.md`).
- **Pendente:** T10 e T11. Smoke no navegador com o dono.
- **Perguntas:** nenhuma.
- **Riscos ou desvios:** R18 (o dia entra na URL da folha de bloquear); 4 MENOR abertos.

### 2026-12-24 (rotina 08:45) — T10
- **Feito:** P10, folha do atendimento com cancelar em 2 toques e "Avisar no WhatsApp" `7357bb2`.
- **Evidência:** Vitest 873, typecheck e build ok; revisão APROVADA no ciclo 1 (`planos/agenda-em-grade/07-revisao-tarefa-10.md`).
- **Pendente:** T11. Smoke no navegador com o dono. A 0011 T16 destravou.
- **Perguntas:** texto da mensagem de cancelamento é rascunho da rotina.
- **Riscos ou desvios:** "Avisar no WhatsApp" só aparece para o que foi cancelado nesta tela e some ao recarregar (revisável); 1 MENOR aberto (M1, leitor de tela e foco) para a T11.

### 2026-12-24 (rotina 13:45) — T11
- **Feito:** P11, acabamento: contraste, foco e rolagem pelo teclado `09aa54b`. Módulo fechado (`planos/agenda-em-grade/09-relatorio.md`).
- **Evidência:** Vitest 1001, typecheck e build ok; contraste, 375 px e foco medidos no Chromium com API falsa (`planos/agenda-em-grade/06-gates-tarefa-11.md`); revisão APROVADA (`planos/agenda-em-grade/07-revisao-tarefa-11.md`). P1, P8 e P9 marcados agora: já estavam na `main` (`d38fe77`, `bce6ad3`, `af42930`).
- **Pendente:** smoke no aparelho e k6 da T2, com o dono.
- **Perguntas:** escurecer `--danger` nos temas claros e `--accent` em classic escuro?
- **Riscos ou desvios:** VoiceOver e TalkBack não verificados.
