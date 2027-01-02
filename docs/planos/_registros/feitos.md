# Entregas (a mais nova em cima)

<!-- uma entrada por rodada fechada; modelo em .claude/skills/linkcut-orquestrador/references/registros.md -->

### 2026-12-31 — caixa diário (0015) — T12, **Fase B fechada** (rotina 18:45, branch `claude/rotina-linkcut-g4g5uc`)
- **Executor:** `linkcut-implementador` (sonnet, complexidade média; 1 ciclo de correção + 1 complemento). Decisão dos
  dois achados IMPORTANTES: `linkcut-projetista` em fable. Revisão: `linkcut-revisor` em opus, duas vezes.
- **Commit:** `59388c0`, só frontend — **nenhum arquivo de `backend/` mudou**, então nenhuma consulta se moveu.
- **ACs provados:** AC46 nas duas metades (aviso com total e botão na tela do caixa; `CASH_SESSION_CLOSED` traduzido com a
  data na tela da comanda), mais a parte de tela do AC44 (inclusão) e do AC45 (lista de vendas em dinheiro no detalhe).
- **O que mudou para a dona:** o dinheiro em espécie recebido **sem caixa aberto** deixou de ser invisível na tela — ela vê
  o total e puxa para o caixa aberto com um toque. O detalhe do caixa lista as vendas em dinheiro (comanda, cliente, valor,
  hora). Na comanda, tentar mexer no dinheiro de um caixa já fechado explica **qual** caixa, pela data.
- **Duas decisões nascidas da revisão (D26 e D27, revisáveis):** o aviso de "nenhuma venda em dinheiro" não convive mais
  com o de "fora do caixa" (se desmentiam); e no fechamento o aviso **continua** visível, sem o botão, para o caixa não
  acusar "Sobra" sem explicação. Fundamento: `planos/caixa-diario/09-decisao-aviso-fora-do-caixa-t12.md`.
- **Gates:** G2 ✅ (suíte inteira: 145 arquivos, **1224 testes**, 0 falhas), G3 ✅, G4 ✅, G5 ✅, G6 ✅, G10 ✅; G1 n.a. (o
  front não tem lint, provado), G7 n.a. (backend intocado), G8 n.a. (sem navegador na nuvem).
- **Revisão:** APROVADA COM MENORES (0 bloqueante, 2 IMPORTANTES, 9 menores) e, depois da correção, adendo **CONFIRMADA
  COM MENORES** (0 bloqueante, 0 importante). **6 testes novos, cada um provado caindo**; duas linhas que não tinham teste
  nenhum passaram a ter (o reset de `unassigned` no `clear()` do store e a guarda `!isClosing`).
- **Fecha a Fase B do caixa:** 14 de 16 tarefas. Resta a Fase C (T13, T14), e a T13 espera o dono.

### 2026-12-18 — agenda pelo painel (0011) — T7a e T7 (rotina 18:45, branch `claude/rotina-linkcut-611uk5`)
- **Executor:** `linkcut-implementador` (T7a opus; T7 sonnet + 1 ciclo de correção). Antes: `linkcut-projetista` (fable) decidiu P2-P5 e criou a T7a.
- **ACs provados:** T7a: AC-P2a..d, AC-P3a..b, AC-P4a..d em `PanelFreeTimesTest`, `FitInAppointmentTest`, `SearchBookingClientsTest`. T7: AC77-AC83, AC87 (parte), AC-T7b, AC-T7c em `frontend/src/Domain/Schedule/__tests__/AppointmentNewView.test.ts` e `appointmentMessage.test.ts`.
- **Gates:** T7a: G1 ✅ · G2 ✅ (732, 0 falhas) · G3/G4 n.a. · G5 ✅ · G6 ✅ · G7 ✅ com ressalva (índice) · G8 n.a. · G9 ✅ · G10 ✅ (opus, ciclo 0, 0 achados). T7: G1/G2 n.a. · G3 ✅ (646) · G4 sem novo · G5 ✅ · G6 ✅ · G7 n.a. · G8 n.a. (roteiro com o dono) · G9 ✅ · G10 ✅ (opus, ciclo 1; 2 MENOR para a T17)

### 2026-12-18 — agenda pelo painel (0011) — T4 e T5 (rotina 08:45, branch `claude/rotina-linkcut-7r85eh`)
- **Executor:** `linkcut-implementador` (3 chamadas: T4, T5 e 1 correção de 2 MENOR da T5).
- **ACs provados:** T4: AC32-AC37 e AC4 (encaixe) em `backend/src/Domain/Orchestrator/CreateAppointment/Tests/Feature/FitInAppointmentTest.php` (11 testes, 54 asserções). T5: AC21-AC25 e AC15 (parte) em `.../Tests/Feature/SearchBookingClientsTest.php` e `backend/tests/Feature/QueryBudgetTest.php`.
- **Gates:** T4: G1 ✅ · G2 ✅ (712) · G3/G4 n.a. · G5 ✅ · G6 ✅ · G7 n.a. · G8 n.a. · G9 ✅ (1 arquivo fora da lista, justificado) · G10 ✅ (sonnet, ciclo 0). T5: G1 ✅ · G2 ✅ (721, 0 falhas) · G3/G4 n.a. · G5 ✅ · G6 ✅ · G7 ✅ com ressalva (índice) · G8 n.a. · G9 ✅ · G10 ✅ (opus, ciclo 0; 2 MENOR corrigidos)
- **Commits:** `26846f6`, `bf5f279`, mais o commit de registros e o merge na `main`.
- **Alucinações:** nenhuma.
- **Dias:** estimado 0,5 + 0,5 · real: 1 disparo.

### 2026-12-17 — agenda pelo painel (0011) — T3 (rotina 18:45, branch `claude/rotina-linkcut-zhr5ks`)
- **Executor:** `linkcut-implementador` (2 chamadas: implementação e 1 ciclo de correção).
- **ACs provados:** AC1-AC20, AC26-AC31 e AC30b em `backend/src/Domain/Orchestrator/CreateAppointment/Tests/Feature/CreateAppointmentByStaffTest.php` (37 testes, 159 asserções).
- **Gates:** G1 ✅ · G2 ✅ (701 testes, 0 falhas) · G3 n.a. · G4 n.a. · G5 ✅ · G6 ✅ · G7 n.a. (rota de escrita) · G8 n.a. (sem tela) · G9 ✅ · G10 ✅ (sonnet, ciclo 0 CORRIGIR → ciclo 1 APROVADA)
- **Commits:** `577663f`, mais o commit de registros e o merge na `main`.
- **Alucinações:** nenhuma.
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-17 — agenda pelo painel (0011) — T2 (rotina 13:45, branch `claude/rotina-linkcut-7s8eci`)
- **Executor:** `linkcut-implementador` (1 chamada, sem ciclo de correção).
- **ACs provados:** AC39-AC42, AC6/AC7 (base), AC15 (parte) em `backend/src/Domain/Orchestrator/CreateAppointment/Tests/Feature/PanelFreeTimesTest.php`; AC43 em `backend/tests/Feature/QueryBudgetTest.php:177-198`; AC-T2a (`--filter=PublicBooking` 49/212 antes e depois).
- **Gates:** G1 ✅ · G2 ✅ (664 testes, 0 falhas) · G3 n.a. · G4 n.a. · G5 ✅ · G6 ✅ · G7 com ressalva (k6 com o dono) · G8 n.a. · G9 ✅ · G10 ✅ (sonnet, ciclo 0)
- **Commits:** `e71ee84`, mais o commit de registros e o merge na `main`.
- **Alucinações:** nenhuma.
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-17 — agenda pelo painel (0011) — T1 (rotina 08:45, branch `claude/rotina-linkcut-2x3nnt`)
- **Executor:** `linkcut-implementador` (1 chamada, sem ciclo de correção).
- **ACs provados:** AC-T1a, AC-T1b em `backend/src/Domain/Schedule/Tests/Feature/CreateBookingRequestTest.php`; AC37 (dados) em `BookingRequestDataTest.php`; AC-T1c em `BookingSeriesTest.php`.
- **Gates:** G1 ✅ · G2 ✅ (655 testes, 0 falhas) · G3 n.a. · G4 ✅ · G5 ✅ · G6 ✅ · G7 n.a. · G8 n.a. · G9 ✅ · G10 ✅ (opus, ciclo 0)
- **Commits:** `979c063`, mais o commit de registros e o merge na `main`.
- **Alucinações:** nenhuma.
- **Dias:** estimado 0,75 · real: 1 disparo.

### 2026-12-16 — serviço exclusivo de barbeiro (0006) — T4 e T5, módulo Aplicado (rotina 18:45, branch `claude/rotina-linkcut-o1dxkg`)
- **Executor:** `linkcut-implementador` (T4: 1 chamada + ajuste de fixture + 1 ciclo de correção da revisão); T5 orquestrador + `linkcut-verificador`.
- **ACs provados:** AC27-AC32 em `frontend/src/Domain/Schedule/__tests__/BookingModalStaff.test.ts` e `staffSelection.test.ts`; AC33 na passada final (651 + 608 testes, 0 falhas). AC34 (navegador) com o dono.
- **Gates:** T4: G1 n.a. · G2 n.a. · G3 ✅ · G4 ✅ · G5 ✅ · G6 ✅ · G7 ✅ (estático) · G8 n.a. · G9 ✅ · G10 ✅ (sonnet, ciclo 1). T5: G1-G4 ✅, G7 com ressalva, G8 n.a.
- **Commits:** `306ff77`, `af98b5a`, `9bfdbc1` (wip com o código), merge `b231be6`; registros e merge de fechamento.
- **Alucinações:** nenhuma.
- **Dias:** estimado 1 (0,5 + 0,5) · real: 1 disparo.

### 2026-12-16 — serviço exclusivo de barbeiro (0006) — T3 (rotina 13:45, branch `claude/rotina-linkcut-h1i136`)
- **Executor:** `linkcut-implementador` (1 chamada + 1 ciclo para os MENOR da revisão).
- **ACs provados:** AC19-AC25 em `frontend/src/Domain/Settings/__tests__/ServiceStaffPicker.test.ts`; AC26 typecheck + grep.
- **Gates:** G1 n.a. · G2 n.a. · G3 ✅ (591 testes, 0 falhas) · G4 ✅ · G5 ✅ · G6 ✅ · G7 n.a. · G8 n.a. (roteiro com o dono) · G9 ✅ · G10 ✅ (sonnet, ciclo 0)
- **Commits:** `996c5a2` (wip), `b8ef1f5`, mais o commit de registros e o merge na `main`.
- **Alucinações:** 1 leve (`linkcut-verificador`).
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-16 — serviço exclusivo de barbeiro (0006) — T2 (rotina 08:45, branch `claude/rotina-linkcut-312xb9`)
- **Executor:** `linkcut-implementador` (1 chamada + 1 ciclo para os MENOR de teste da revisão).
- **ACs provados:** AC10-AC17 em `backend/src/Domain/Orchestrator/ServiceStaff/Tests/Feature/ServiceStaffTest.php`; AC18 em `backend/tests/Feature/QueryBudgetTest.php`.
- **Gates:** G1 ✅ · G2 ✅ (651 testes, 0 falhas) · G3 n.a. · G4 ✅ · G5 ✅ · G6 ✅ · G7 ✅ · G8 n.a. · G9 ✅ · G10 ✅ (sonnet, ciclo 0)
- **Commits:** `8852b29`, `248a179` (wip), `5532051`, mais o commit de registros e o merge na `main`.
- **Alucinações:** nenhuma.
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-15 — serviço exclusivo de barbeiro (0006) — T1 (rotina 18:45, branch `claude/rotina-linkcut-x7l1xk`)
- **Executor:** `linkcut-implementador` (1 chamada + 2 ciclos para o IMPORTANTE de isolamento da revisão).
- **ACs provados:** AC1-AC5 e AC9 em `backend/src/Domain/Orchestrator/PublicBooking/Tests/Feature/StaffAgendaTest.php`; AC6-AC7 em `backend/src/Domain/Team/Tests/Feature/NewStaffServicesTest.php`; AC8 em `backend/src/Domain/Orchestrator/StaffSchedule/Tests/Feature/StaffServicesTest.php`.
- **Gates:** G1 ✅ · G2 ✅ (640 testes, 0 falhas) · G3 n.a. · G4 ✅ · G5 ✅ · G6 ✅ · G7 n.a. com ressalva (k6 com o dono) · G8 n.a. · G9 ✅ · G10 ✅ (sonnet, ciclo 2)
- **Commits:** `f6c3017`, `f17ae1b`, `6708b83`, `41e6015` (wip), mais o commit de registros e o merge na `main`.
- **Alucinações:** nenhuma.
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-15 — conta e acesso (0010) — T11, módulo fechado (rotina 13:45, branch `claude/rotina-linkcut-nlrgyj`)
- **Executor:** `linkcut-implementador` (1 chamada + 1 ciclo para 1 IMPORTANTE e 3 MENOR da revisão).
- **ACs provados:** AC48 em `frontend/src/Domain/Settings/__tests__/OwnershipCard.test.ts` (15 testes).
- **Gates:** G1 ✅ · G2 ✅ (629 testes, 0 falhas) · G3 ✅ (vitest 581, typecheck, build) · G4 ✅ · G5 ✅ · G6 ✅ · G7 n.a. · G8 n.a. (roteiro com o dono) · G9 ✅ · G10 ✅ (sonnet, ciclo 1)
- **Commits:** `441e055`, `8908ff5` (wip), `8889770`, mais o commit de registros e o merge na `main`.
- **Alucinações:** nenhuma.
- **Dias:** estimado 1 · real: 1 disparo. Módulo 0010: estimado 11 · real 14 disparos (11/12 18:45 a 15/12 13:45).

### 2026-12-15 — conta e acesso (0010) — T10 (rotina 08:45, branch `claude/rotina-linkcut-0xluyf`)
- **Executor:** `linkcut-implementador` (1 chamada + 1 ciclo para 4 MENOR da revisão).
- **ACs provados:** AC33-AC37, AC39, AC40 (sequencial), AC42 e o recusar do AC38 em `backend/src/Domain/Orchestrator/OwnershipTransfer/Tests/Feature/AcceptOwnershipTransferTest.php` (13 testes) e `RequestOwnershipTransferTest.php`.
- **Gates:** G1 ✅ · G2 ✅ (629 testes, 0 falhas, 3268 assertions) · G3 ✅ · G4 ✅ · G5 ✅ · G6 ✅ · G7 n.a. · G8 n.a. · G9 ✅ · G10 ✅ (opus, ciclo 0: 0 IMPORTANTE, 6 MENOR; 4 corrigidos)
- **Commits:** `4acc1ec` (wip), `ebcea87`, mais o commit de registros e o merge na `main`.
- **Alucinações:** nenhuma.
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-14 — conta e acesso (0010) — T9 (rotina 18:45, branch `claude/rotina-linkcut-sgfc5c`)
- **Executor:** `linkcut-implementador` (1 chamada + 1 ciclo para 3 MENOR da revisão).
- **ACs provados:** AC28-AC32, AC41, AC43, AC44 e o cancelar do AC38 em `backend/src/Domain/Orchestrator/OwnershipTransfer/Tests/Feature/RequestOwnershipTransferTest.php` (15 testes).
- **Gates:** G1 ✅ · G2 ✅ (0 falhas, 3139 assertions) · G3 ✅ · G4 ✅ · G5 ✅ · G6 ✅ · G7 ✅ (5 queries constantes) · G8 n.a. · G9 ✅ · G10 ✅ (ciclo 0: 0 IMPORTANTE, 6 MENOR; 3 corrigidos)
- **Commits:** `1565035` (wip), `6235921`, mais o commit de registros e o merge na `main`.
- **Alucinações:** nenhuma.
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-14 — conta e acesso (0010) — T8 (rotina 13:45, branch `claude/rotina-linkcut-9w9i6a`)
- **Executor:** `linkcut-implementador` (1 chamada + 1 ciclo para 3 MENOR da revisão, só testes).
- **ACs provados:** AC46 em `frontend/src/Domain/Team/__tests__/TeamView.test.ts` (bloco "staff profile (phone, birthday)").
- **Gates:** G1 n.a. · G2 n.a. · G3 ✅ (562 testes, 0 falhas) · G4 ✅ · G5 ✅ · G6 ✅ · G7 n.a. · G8 n.a. (roteiro para o dono) · G9 ✅ · G10 ✅ (ciclo 0: 0 IMPORTANTE, 4 MENOR; 3 corrigidos)
- **Commits:** `f46a22a`, mais o commit de registros e o merge na `main`.
- **Alucinações:** nenhuma.
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-13 — conta e acesso (0010) — T7 (rotina 18:46, 2º disparo, branch `claude/rotina-linkcut-qbq244`)
- **Executor:** `linkcut-implementador` (1 chamada, sem ciclo de correção).
- **ACs provados:** AC9-AC15 em `backend/src/Domain/Team/Tests/Feature/UpdateStaffProfileTest.php` (7 testes); AC16 em `backend/src/Domain/Orchestrator/BarbershopAccount/Tests/Feature/BarbershopAccountTest.php`.
- **Gates:** G1 ✅ · G2 ✅ (600 testes, 0 falhas) · G3 n.a. · G4 ✅ · G5 ✅ · G6 ✅ · G7 ✅ (QueryBudget) · G8 n.a. · G9 ✅ · G10 ✅ (ciclo 0: 0 IMPORTANTE, 4 MENOR)
- **Commits:** `13c8452`, mais o commit de registros e o merge na `main`.
- **Alucinações:** nenhuma.
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-13 — conta e acesso (0010) — T6 (rotina 18:45, branch `claude/rotina-linkcut-ucsekd`)
- **Executor:** `linkcut-implementador` (1 chamada + 2 ciclos de correção pedidos pela revisão).
- **ACs provados:** AC45 em `frontend/src/Domain/Settings/__tests__/SecuritySettingsTab.test.ts`; sessão nova e aba antiga em `frontend/src/Domain/Identity/__tests__/auth.store.test.ts`.
- **Gates:** G1 n.a. · G2 n.a. · G3 ✅ (557 testes, 0 falhas) · G4 ✅ · G5 ✅ · G6 ✅ · G7 n.a. · G8 n.a. (roteiro para o dono) · G9 ✅ · G10 ✅ (ciclo 2: 0 IMPORTANTE, 0 MENOR)
- **Commits:** `038b8ef`, `c5ae21d`, mais os commits de registros e o merge na `main`.
- **Alucinações:** nenhuma.
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-13 — conta e acesso (0010) — T5 (rotina 08:45, branch `claude/rotina-linkcut-iq5cgz`)
- **Executor:** `linkcut-implementador` (1 chamada, sem ciclo de correção).
- **ACs provados:** AC1-AC8 em `backend/src/Domain/Identity/Tests/Feature/ChangeUserPasswordTest.php` (8 testes).
- **Gates:** G1 ✅ · G2 ✅ (592 testes, 0 falhas) · G3 n.a. · G4 ✅ · G5 ✅ · G6 ✅ · G7 n.a. · G8 n.a. · G9 ✅ · G10 ✅ (0 IMPORTANTE, 3 MENOR)
- **Commits:** `abc69bb`, mais o commit de registros e o merge na `main`.
- **Alucinações:** nenhuma.
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-12 — conta e acesso (0010) — T4 (rotina 18:45, branch `claude/rotina-linkcut-murrea`)
- **Executor:** `linkcut-implementador` (1 chamada, sem ciclo de correção).
- **ACs provados:** AC47 em `frontend/src/Domain/Team/__tests__/TeamView.test.ts` (9 testes novos).
- **Gates:** G1 n.a. · G2 n.a. (backend intocado) · G3 ✅ (543 testes vitest, typecheck, build) · G4 ✅ · G5 ✅ · G6 ✅ · G7 n.a. · G8 n.a. (roteiro para o dono) · G9 ✅ · G10 ✅ (0 IMPORTANTE, 4 MENOR)
- **Commits:** `29bfa14`, mais o commit de registros e o merge na `main`.
- **Alucinações:** nenhuma.
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-12 — conta e acesso (0010) — T3 (rotina 13:45, branch `claude/rotina-linkcut-uqeio1`)
- **Executor:** `linkcut-implementador` (1 chamada, sem ciclo de correção).
- **ACs provados:** AC21, AC25 (e AC20 mantido) em `Team/Tests/Feature/RemoveStaffTest.php`.
- **Gates:** G1 ✅ · G2 ✅ (584 testes, 0 falhas) · G3 ✅ · G4 ✅ · G5 ✅ · G6 ✅ · G7 ✅ · G8 n.a. · G9 ✅ · G10 ✅ (0 IMPORTANTE, 4 MENOR)
- **Commits:** `a32d045`, mais o commit de registros e o merge na `main`.
- **Alucinações:** 1 leve (performance: linhas citadas erradas).
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-12 — conta e acesso (0010) — T2 (rotina 08:45, branch `claude/rotina-linkcut-4uxcjr`)
- **Executor:** `linkcut-implementador` (3 chamadas: tarefa + 2 ciclos de correção).
- **ACs provados:** AC17-AC20, AC23, AC24, AC26, AC27 em `Team/Tests/Feature/RemoveStaffTest.php`; G7 em `QueryBudgetTest`.
- **Gates:** G1 ✅ · G2 ✅ (579 testes, 0 falhas) · G3 n.a. · G4 ✅ · G5 ✅ · G6 ✅ · G7 ✅ · G8 n.a. · G9 ✅ · G10 ✅ (ciclo 2: 2 IMPORTANTE corrigidos, 4 MENOR abertos)
- **Commits:** `34fd3ac`, `f4ecb20`, `4710eee`, mais o commit de registros e o merge na `main`.
- **Alucinações:** 1 leve (implementador, ciclo 1).
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-11 — conta e acesso (0010) — T1 (rotina 18:45, branch `claude/rotina-linkcut-wsayv8`)
- **Executor:** `linkcut-implementador` (2 chamadas: tarefa + 1 ciclo de correção).
- **ACs provados:** AC22 (`StaffInactiveAccessTest::test_removed_barber_cannot_sign_in_and_can_after_restore`) e os 3 testes exigidos (movido de filial, dona, unidade B), mais login começado antes da remoção.
- **Gates:** G1 ✅ · G2 ✅ (564 testes, 0 falhas) · G3 ✅ (534 testes) · G4 ✅ · G5 ✅ · G6 ✅ · G9 ✅ · G10 ✅ (ciclo 1: 1 MAIOR corrigido, 4 MENOR aceitos) · G7/G8 n.a.
- **Commits:** `2ee35d4` (wip), `2489657`, mais o commit de registros e o merge na `main`.
- **Alucinações:** nenhuma.
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-11 — bloqueios e disponibilidade (0005) — T8, módulo aplicado (rotina 13:45, branch `claude/rotina-linkcut-gip81b`)
- **Executor:** `linkcut-implementador` (1 chamada, sem correção).
- **ACs provados:** AC38 (`MyAgendaView.test.ts`, `staffSchedule.store.test.ts`), AC39 (`MyAgendaView.test.ts`, `DashboardTeam.test.ts`), AC40 (`StaffBlocksSection.test.ts`, `staffSchedule.store.test.ts`), AC35 parte (`pt-BR.ts`).
- **Gates:** G3 ✅ (98 arquivos, 534 testes) · G5 ✅ · G6 ✅ · G9 ✅ · G10 ✅ (ciclo 0, 2 MENOR) · G1/G2/G4/G7/G8 n.a.
- **Commits:** `4283d5f`, mais o commit de registros e o merge na `main`. Relatório do módulo: `bloqueios-e-disponibilidade/09-relatorio.md`.
- **Alucinações:** nenhuma.
- **Dias:** estimado 1 · real: 1 disparo. Módulo: estimado 6,5 · real 6 disparos.

### 2026-12-11 — bloqueios e disponibilidade (0005) — T6 (rotina 08:45, branch `claude/rotina-linkcut-m4weun`)
- **Executor:** `linkcut-implementador` (1 chamada, sem correção).
- **ACs provados:** AC34 (`ServiceRow.test.ts`, `settings.api.test.ts`), AC36 (`WeekdayChips.test.ts`), AC37 (`StaffBlocksSection.test.ts`), AC35 parte (`pt-BR.ts`).
- **Gates:** G3 ✅ (96 arquivos, 517 testes) · G5 ✅ · G6 ✅ · G9 ✅ · G10 ✅ (ciclo 0) · G1/G2/G4/G7/G8 n.a.
- **Commits:** `cd4c927` (wip), `6586d75`, mais o commit de registros e o merge na `main`.
- **Alucinações:** 1 leve (implementador: "T5 não está aplicada", por buscar no caminho errado que o orquestrador passou).
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-10 — bloqueios e disponibilidade (0005) — T5 (rotina 18:45, branch `claude/rotina-linkcut-xgzkwg`)
- **Executor:** `linkcut-implementador` (tarefa + correção do pint + correção da revisão).
- **ACs provados:** AC22-AC32 (`ServiceWeekdaysTest`, `ServiceAvailabilityWeekdaysTest`, `CloneUnitSettingsTest`), mais teste de fuso (`test_weekday_uses_the_barbershop_timezone`).
- **Gates:** G1 ✅ (1 ciclo) · G2 ✅ (556 testes, 2715 asserções, 0 falhas) · G5 ✅ · G6 ✅ · G7 ✅ com ressalva (k6 sem stack) · G10 ✅ (1 ciclo) · G3/G4/G8 n.a.
- **Commits:** `fa136c6`, `e95f290`, `bdbf824`, `43a805a` (wip), `6c7a2d2`, mais o commit de registros e o merge na `main`.
- **Alucinações:** 1 leve (implementador: "pint passou") e 1 quebra de limite sem efeito (revisor rodou `git checkout` sem caminho).
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-10 — bloqueios e disponibilidade (0005) — T3 e T4 (rotina 13:45, branch `claude/rotina-linkcut-bwzdxi`)
- **Executor:** `linkcut-implementador` (2 tarefas + 1 correção de testes da T4 pedida pelo `linkcut-revisor`).
- **ACs provados:** T3 AC11-AC13 (`CreateBlockConflictTest`, 6 testes); T4 AC14-AC21 e AC3/AC6/AC8 no lote (`ClearStaffTimeBlocksTest`, `ClearBlocksFreesAvailabilityTest`, providers da T2).
- **Gates:** G1 ✅ · G2 ✅ (540 testes, 2660 asserções, 0 falhas) · G5 ✅ · G6 ✅ · G7 ✅ · G9 ✅ · G10 ✅ (T3 ciclo 0; T4 1 ciclo) · G3/G4/G8 n.a.
- **Commits:** `1897c59` (wip), `8a6543a`, merge `d8a2eaa` (T3); `8516607` (wip), `e27e006` (T4), mais o commit de registros e o merge na `main`.
- **Alucinações:** 1 leve (implementador da T4, escopo de arquivos).
- **Dias:** estimado 1,5 · real: 1 disparo.

### 2026-12-10 — bloqueios e disponibilidade (0005) — T2 (rotina 08:45, branch `claude/rotina-linkcut-qkas0w`)
- **Executor:** `linkcut-implementador` (1 tarefa + 1 correção de testes pedida pelo `linkcut-revisor`).
- **ACs provados:** T2 AC3-AC10b (`StaffBlocksAuthorizationTest`, `StaffBlocksIsolationTest`, 12 testes); lote na T4.
- **Gates:** G1 ✅ · G2 ✅ (518 testes, 2588 asserções, 0 falhas) · G5 ✅ · G6 ✅ · G7 ✅ · G9 ✅ · G10 ✅ (1 ciclo) · G3/G4/G8 n.a.
- **Commits:** `ee19728` (wip), `e9e6285`, mais o commit de registros e o merge na `main`.
- **Alucinações:** nenhuma nova neste disparo.
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-09 — bloqueios e disponibilidade (0005) — T1 e T7 (rotina 18:45, branch `claude/rotina-linkcut-d2sdq2`)
- **Executor:** `linkcut-implementador` (2 tarefas + 1 correção).
- **ACs provados:** T1 AC1, AC2 e isolamento da atualização de permissões; T7 AC33 e AC35 (parte).
- **Gates:** T1 G1 ✅ · G2 ✅ (497 testes, 2469 asserções, 0 falhas) · G5 ✅ · G6 ✅ · G9 ✅ · G10 ✅ (1 ciclo) · T7 G3 ✅ (500/500, typecheck, build) · G5 ✅ · G6 ✅ · G9 ✅ · G10 ✅ · G7/G8 n.a.
- **Commits:** `2538547` (T1), `45fb37c` (T7), mais o commit de registros e o merge na `main`.
- **Alucinações:** nenhuma nova neste disparo.
- **Dias:** estimado 1 (0,5 + 0,5) · real: 1 disparo.

### 2026-12-09 — agendar na origem (0009) — T4, módulo aplicado (rotina 13:45, branch `claude/rotina-linkcut-hb1j44`)
- **Executor:** orquestrador (só docs); regressão pelo `linkcut-verificador`.
- **ACs provados:** T4 AC1 (regressão completa), AC2 (`09-relatorio.md` e roteiro), AC3 (registros).
- **Gates:** G1 ✅ · G2 ✅ (493 testes, 2457 asserções, 0 falhas) · G3 ✅ (498/498, typecheck, build) · G4/G6/G7 n.a. · G8 n.a. (smoke com o dono) · G9 ✅ · G5 ✅ · G10 ✅ (revisor sonnet, 4 MENOR corrigidos).
- **Commits:** commit `docs(decisions): 0009 T4 applied...` desta rotina (merge na `main`).
- **Alucinações:** nenhuma nova neste disparo.
- **Dias:** estimado 0,25 · real: 1 disparo. Módulo: estimado 2,25 dias · real 3 disparos.

### 2026-12-09 — agendar na origem (0009) — T2 e T3 (rotina 08:45, branch `claude/rotina-linkcut-f0t0c2`)
- **Executor:** `linkcut-implementador` (1 correção pedida pelo `linkcut-revisor` na T2: testes da borda inclusiva e da ordem 422 → 409).
- **ACs provados:** T2 AC1-AC7 (`LoanOriginGuardTest`, 8 testes); T3 AC1-AC6 (`MoveStaff.test.ts`).
- **Gates:** T2 G1 ✅ · G2 ✅ (493 testes, 0 falhas) · G3/G4/G7/G8 n.a. · G5/G6/G9/G10 ✅ · T3 G3 ✅ (498/498, typecheck, build) · G1/G2/G4/G7/G8 n.a. · G5/G6/G9/G10 ✅.
- **Commits:** `6c69d60`, `0c3165e`.
- **Dias:** estimado 1 (0,5 + 0,5) · real: 1 disparo.

### 2026-12-08 — agendar na origem (0009) — plano e T1 (rotina 18:45, branch `claude/rotina-linkcut-e757xy`)
- **Plano:** `linkcut-projetista` gerou `agendar-na-origem/03-tarefas.md` (T1-T4, ~2,25 dias) e `00-status.md` (`45bfae6`).
- **Executor:** `linkcut-implementador` (1 correção pedida pelo `linkcut-revisor`: faltava o teste do "tornado definitivo").
- **ACs provados:** AC1-AC9 (`LoanReturnAvailabilityTest`, `QueryBudgetTest` novo, `ArchitectureTest`); AC7 "definitivo" com ressalva pelo `staff_id` (Q2, anterior).
- **Gates:** G1 ✅ · G2 ✅ (485 testes, 0 falhas) · G3/G4 n.a. · G5/G6/G10 ✅ · G7 ⚠️ (sem N+1; sem índice em `staff_moves.from_staff_id`; k6 n.a.) · G8 n.a. · G9 ✅.
- **Commits:** `1507c08`.
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-08 — telas da dona (0008) — T3 e T4, módulo aplicado (rotina 13:45, branch `claude/rotina-linkcut-rx46tn`)
- **Executor:** `linkcut-implementador` (T3, sem ciclo de correção).
- **ACs provados:** AC18-AC24 (T3, vitest); AC25 (regressão completa), AC26-AC27 (registros); AC28 n.a. (cobertura por rota em T1/T2, conferida pelo `linkcut-explorador`).
- **Gates:** G1 ✅ · G2 ✅ (2349 asserções, 0 falhas) · G3 ✅ (496 testes, typecheck, build) · G4 n.a. · G5/G6/G10 ✅ (revisor sonnet, 2 MENOR) · G7 n.a. · G8 n.a. (smoke com o dono) · G9 ✅.
- **Commits:** `6aa678b` (merge `b7cc0d4`).
- **Dias:** estimado 0,75 · real: 1 disparo. Módulo inteiro: estimado 2,25 · real 2 disparos.

### 2026-12-08 — telas da dona (0008) — plano, T1 e T2 (rotina 08:45, branch `claude/rotina-linkcut-xt5fg1`)
- **Plano:** `linkcut-projetista` gerou `telas-da-dona/03-tarefas.md` (T1-T4, ~2,25 dias) e `00-status.md` a partir da decisão (`5f156b7`).
- **Executor:** `linkcut-implementador` (1 correção na T1, pedida pelo `linkcut-revisor`: faltava o teste do AC7 sem sessão, status exato da dona, snapshot completo; AC5 corrigido para 201).
- **ACs provados:** AC1-AC7 (T1, `SettingsOwnerOnlyTest`, `OnboardingOwnerOnlyTest`); AC8-AC17 (T2, `ProductsOwnerOnlyTest`, `ReviewsOwnerOnlyTest`, `ExpensesOwnerOnlyTest`).
- **Gates:** G1 ✅ · G2 ✅ (suíte completa, 0 falhas, `ArchitectureTest` e `QueryBudgetTest`) · G3/G4 n.a. · G5/G6/G10 ✅ · G7 n.a. · G8 n.a. (smoke na T4) · G9 ✅.
- **Commits:** `dcbab5e` (merge `5f45a56`), `b64fa93` (merge `88d26c0`).
- **Dias:** estimado 1,5 · real: 1 disparo.

### 2026-12-07 — privacidade da agenda (0004) — T4 e T3, módulo aplicado (rotina 18:45, branch `claude/rotina-linkcut`)
- **Executor:** `linkcut-implementador` (1 correção na T4, pedida pelo `linkcut-revisor`: o teste do AC21 não conferia no banco que nada mudou; também o colega virou um segundo barbeiro).
- **ACs provados:** AC14-AC22 (T4, `BookingOwnershipTest`); AC6, AC10 (T3, `StaffAgendaTest:249-301`).
- **Gates:** G1 ✅ · G2 ✅ (412 testes, 0 falhas, `ArchitectureTest` e `QueryBudgetTest`) · G3/G4 n.a. · G5/G6/G10 ✅ (T4 após 1 ciclo) · G7 n.a. · G8 n.a. (smoke com o dono) · G9 ✅.
- **Commits:** `d3a9b65` (merge `9ab7933`), `f5e7a6e`. Relatório: `privacidade-agenda-barbeiro/09-relatorio.md`.
- **Dias:** estimado 1 · real: 1 disparo.

### 2026-12-07 — privacidade da agenda (0004) — T1 e T2 (rotina 13:45, branch `claude/rotina-linkcut`)
- **Executor:** `linkcut-implementador` (1 correção por tarefa, pedida pelo `linkcut-revisor`: faltava provar teto/ordem na T1; na T2, o caso "staff de outra unidade" não provava a checagem de tenant e faltava o AC9 em `/today`).
- **ACs provados:** AC11, AC12 (T1, `AgendaScopeTest`); AC1-AC5, AC7-AC9, AC12, AC13 (T2, `Orchestrator/StaffAgenda/.../StaffAgendaTest`).
- **Gates:** G1 ✅ · G2 ✅ (385 testes, `ArchitectureTest` e `QueryBudgetTest`) · G3/G4 n.a. · G5/G6/G10 ✅ após 1 ciclo · G7 n.a. (T1) / ✅ (T2, consultas constantes) · G8 n.a. (smoke na T3) · G9 ✅.
- **Commits:** `ad23053` (merge `7e6ccba`), `c57daa9`.
- **Dias:** estimado 1,5 · real: 1 disparo.

### 2026-12-06 — transferência e empréstimo (0003) — integração com a main (branch `claude/rotina-linkcut`)
- **Executor:** orquestrador (rotina). A 0003 já estava pronta e verde na PR #72 (`claude/charming-euler-dh3nfa`, execuções 1 a 6 da seção 7); faltava entrar na `main`. Merge feito na branch; o push da `main` foi recusado pelo ambiente e espera o dono.
- **ACs provados:** os da 0003, pelos testes `MoveStaffTest`, `LoanTest`, `MoveOptionsTest`, `EarningsAcrossUnitsTest`, `CommissionViewTest`, `StaffMovePrivacyTest`, `MoveStaff.test.ts`, `TeamView.test.ts`.
- **Conflitos resolvidos com a main:** redação de valores (lista por rota da `main` + "Comissão que ele vê"), exportação/exclusão da conta (versão da `main` + `team_moves`), nome `OrganizationUnitData` (o da `main` fica; o movimento usa `UnitOfOrganizationData`).
- **Gates:** G1 pint ✅ · G2 backend 370 testes ✅ (inclui `ArchitectureTest` e `QueryBudgetTest`, G7) · G3 typecheck ✅ · G4 vitest 484 ✅, build ✅, `composer audit` ✅ depois de subir o Laravel 12.72 → 12.75 (17 alertas novos) · G8 n.a. (nuvem; roteiro no relatório da rotina) · G5/G6/G10 n.a. por subagente: os `linkcut-*` não estavam carregados nesta sessão; revisão do próprio orquestrador nos arquivos em conflito.
- **Commit:** `8ec8058 Merge decision 0003 ...`
- **Dias:** estimado M 4 · real: integração em 1 disparo (o código já existia)

## 2026-12-07 · decisões 0010 a 0012
Projetistas fecharam as specs dos módulos 5, 6 e 7 com as respostas do dono ("Aceito todas"): 0010 Conta e acesso (11 tarefas), 0011 Agenda pelo painel (17), 0012 Comanda (15, ADR 0004 aceito). Abertas para o dono: AC30b (antes da T3 da 0011) e D10-D12 (antes da T7 da 0012).

## 2026-12-07 · Concorrência ampliada com os relatórios por módulo do AppBarber
- **Fonte:** 21 relatórios do dono em `~/Documentos/linkcut-plans/concorrencias/Modulos App Barber/` (cópia idêntica no Drive do dono).
- **Catálogo:** F59-F232 (174 novas, 22 fusões entre lotes), 5 `linkcut-analista-concorrencia` em paralelo + 1 consolidação; conferência de 8 linhas sorteadas: 8 conferem.
- **Lacunas:** 6 `linkcut-explorador`; F59-F232: tem 3 · parcial 29 · falta 119 · fora 18 · fora? 4 · fora do foco 1.
- **Backlog:** `concorrencia/02-modulos.md` (19 módulos em 3 ondas, toda lacuna aberta em exatamente um módulo) e painel atualizado; perguntas Q1 (clube/pacote sem cobrança online) e Q2 (prazo das ondas) para o dono.

## 2026-12-07 · Specs rascunho dos módulos 5, 6 e 7
- **Conta e acesso:** `conta-e-acesso/02-spec.md`, 9 tarefas, D1-D13 (`linkcut-explorador` + `linkcut-projetista`).
- **Agenda (criar pelo painel, recorrente, encaixe, exceções):** `agenda-recorrente-e-encaixe/02-spec.md`, 17 tarefas em 3 cortes, D1-D10. Achado: a dona não cria agendamento pelo painel hoje.
- **Comanda:** `comanda/05-atam.md`, `06-cbam.md`, `07-adr-rascunho.md` (domínio novo `Sales`, ADR 0004 proposto), D1-D9; spec depois do ADR.

## 2026-12-18 · 0011 T6 (front base da tela de agendamento)
- Rota `/painel/agenda/novo`, api/store/model e textos da tela nova (`27dc893`); G3 verde (626 testes); revisão APROVADA. Antes, a revisão do Fable sobre as tarefas T6 a T17 (16 ajustes em `03-tarefas.md`).

## 2026-12-19 · B-0001 (auditoria de dependências do front)
- `npm audit --omit=dev --audit-level=high` volta a sair 0: vue-i18n 11.4.15→11.5.2 e vite 8.3.4→8.4.4 (`cb36f89`); revisão APROVADA no ciclo 1 (`bugs/B-0001-revisao.md`).

## 2026-12-19 · 0011 T8 (entrada no painel e rótulo "Encaixe")
- Botão "Novo agendamento" no painel, rótulo "Encaixe" no cartão de hoje, `isFitIn`/`seriesId` no modelo (`9bb9be0`); Vitest 652; revisão APROVADA, 0 achados. Corte 1 da 0011 completo.

## 2026-12-19 · 0011 T9 (série de agendamentos)
- `POST schedule/appointments/series`: semanal/quinzenal, 2-12, atômica, pula e relata ocupadas, push resumo (`9647fc1`); suíte 755, 0 falhas; revisão APROVADA no ciclo 1 (Action `CreateBookingSeries` no Schedule).

## 2026-12-19 · 0011 T10 (cancelar série)
- `POST schedule/series/{id}/cancel`: total ou por intervalo, sem e-mail, idempotente, barbeiro só nas ocorrências dele (`a63e742`); suíte 770, 0 falhas; revisão APROVADA no ciclo 1; MENOR 2 e 4 da T9 resolvidos.

## 2026-12-19 · 0011 T11 (front da série)
- Tela de série em `/painel/agenda/novo`: Repetir, criadas e puladas com motivo, WhatsApp (`cf511cd`); 664 testes; revisão APROVADA; corte 2 completo.

## 2026-12-20 · 0011 T12 (exceção de jornada, backend)
- CRUD de exceção de jornada por período (só dona), sobreposição 422 e `conflicting_bookings` (`8b26ed6`); suíte 792, 0 falhas; revisão APROVADA.

## 2026-12-20 · 0011 T13 (HoursForDate na disponibilidade)
- Exceção de jornada vale na disponibilidade pública, no pedido público, nos horários livres e na criação do painel e da série (`8728e57`); suíte 809, 0 falhas; revisão APROVADA; k6 pendente.
## 2026-12-20 · 0011 T14 (seção Horário por período)
- Seção na agenda da equipe: lista, cria, remove exceções, aviso de conflitos (`bcceebd`); Vitest 677, 0 falhas; revisão APROVADA; G8 com o dono.
## 2026-12-21 · 0011 T15 (services_off_grid e aviso)
- Aba Agenda avisa serviços cuja duração não é múltiplo do intervalo (`3b6d41c`); suíte 811, Vitest 681, 0 falhas; revisão APROVADA (ciclo 1); G8 com o dono.
## 2026-12-21 · 0007 T2 (jornada do dia e bloqueios em lote)
- `ListStaffDaySchedules` (3 consultas, com exceção de jornada) e `StaffBlockDayRange` extraído sem mudar a rota pública (`520c453`); suíte 837, 0 falhas; revisão APROVADA (ciclo 1); k6 pendente.
## 2026-12-21 · 0007 T2b (agendamentos e colunas do dia)
- `ListBookingRequestsForDate` e `ListAgendaStaff` (1 consulta cada, `works_on_day` na mesma consulta) (`5265e64`); suíte 853, 0 falhas; revisão APROVADA, 2 MENOR aplicados.
## 2026-12-21 · 0007 T3 (`GET schedule/grid` para a dona)
- Endpoint da grade, 7 consultas constantes, barbeiro com `columns: []` até a T3b (`e8e42cd`); suíte 874, 0 falhas; revisão APROVADA (2 MENOR para a T3b).
## 2026-12-21 · 0007 T3b (`GET schedule/grid` para o barbeiro)
- Visibilidade por `see_unit_agenda`, contato e nota só do próprio, 13 consultas constantes (`a9a9c90`); suíte 884, 0 falhas; revisão APROVADA, 3 MENOR tratados.
## 2026-12-22 · 0007 T4 (cancelar pela equipe)
- `POST schedule/requests/{id}/cancel` com `AssertCanActOnBooking`, sem aviso automático (`ac57f18`); suíte 898, 0 falhas; revisão APROVADA, 2 MENOR (leitura repetida prevista no plano; volta do horário provada só no atendimento da dona).
## 2026-12-22 · 0007 T5 (front base da grade)
- Rota, api, store, model, layout puro e estilos por status (`c629929`); Vitest 741, 0 falhas; revisão APROVADA no ciclo 1 (I1 de privacidade corrigido: store limpo na saída e na troca de unidade); M2 e M5 passados para a T8.
## 2026-12-22 · 0007 T6 (AgendaGrid, estrutura)
- Componente genérico da grade (`2714625`); Vitest 750, 0 falhas; revisão APROVADA, 4 MENOR (M1/M2 para a T8).
## 2026-12-23 · B-0009, B-0002 e 0007 T7
- B-0009: barbeiro de filial mantém a própria unidade e id antigo é descartado (`f213c08`). B-0002: `composer audit --no-dev` sai 0 (`f4587d9`). 0007 T7: eventos e teclado da grade (`73b032d`). Suíte backend 0 falhas; Vitest 785; revisões APROVADAS.

## 2026-12-23 · 0007 T8 (tela da grade)
- `/painel/agenda` com navegação de dia, estados e legenda (`bce6ad3`); Vitest 799; revisão APROVADA no ciclo 1; G8 com o dono.

## 2026-12-23 · 0007 T9 (bloquear e desbloquear pela grade)
- Folha na grade para bloquear e desbloquear (`af42930`); Vitest 846; revisão APROVADA; G8 com o dono.

## 2026-12-24 · 0007 T10 (cancelar pela grade e avisar no WhatsApp)
- Folha do atendimento com cancelar em 2 toques e link do WhatsApp (`7357bb2`); Vitest 873; revisão APROVADA no ciclo 1; G8 com o dono.

## 2026-12-24 · B-0014 a B-0017 (achados pelo dono no ambiente local)
- Aviso no aparelho (`a50fe79`), admin com acesso total (`54b8f97`), cores em `/account` (`65fb7cf`), Confirmar/Recusar na agenda (`00db745`), ajustes da revisão (`6f273dc`). Backend 905, Vitest 932; revisão APROVADA na 2ª rodada; G8 feito no Firefox pelo Playwright. Novos no quadro: B-0018 a B-0021.

## 2026-12-24 · B-0018 (gravação na unidade errada após renovar a sessão)
- Cada pedido guarda a unidade e a conta em que nasceu (`19f866b`), e a renovação atrasada não mexe na sessão de outra conta (`0b81d2b`). Vitest 950; revisão APROVADA na 2ª rodada; reproduzido e provado no Firefox. Novos no quadro: B-0022 a B-0024.

## 2026-12-24 · 0007 T11 (acabamento da grade; módulo fechado)
- Contraste, foco e rolagem pelo teclado (`09aa54b`); Vitest 1001; revisão APROVADA; medido no Chromium com API falsa; G8 no aparelho com o dono.

## 2026-12-24 · 0011 T16 (agendar e cancelar série pela grade)
- "Agendar aqui", rótulo "Encaixe" e cancelar a série (`698d1df`); Vitest 1039; revisão APROVADA no ciclo 1; G8 com o dono.

## 2026-12-24 · 0011 T17 (acabamento; módulo fechado)
- Acessibilidade e alvos de 44 px (`ecdaca3`); Vitest 1058; revisão APROVADA no ciclo 1; G8 com o dono.

## 2026-12-24 · 0012 T4 ("Concluir" e "Reabrir" pela comanda)
- 26 cenários de paridade (`4a4c269`); suíte 949; revisão APROVADA no ciclo 1; conferência em produção com o dono antes da T6.

## 2026-12-25 · 0012 T4b (paridade de quem lê receita e comissão)
- Só testes (`1d442e7`): histórico, mês, CSV, marca e comissão iguais nos dois caminhos; 3 mutações derrubam o teste; revisão APROVADA no ciclo 1.

## 2026-12-25 · 0012 T5 e B-0029 (F1 completa)
- Nome do cliente sai das comandas na exclusão da conta, `CloseTab` de 19 para 15 consultas (`7baa03c`); suíte 960; revisão APROVADA.

## 2026-12-25 · Caixa diário projetado (0015, só documentos)
- Spec com 49 ACs, parecer de design system, 12 tarefas e decisão 0015. Nenhum código mudou; nenhum gate de código rodou.

## 2026-12-25 · 0015 T1 (domínio do caixa)
- `Cashier` com um caixa aberto por unidade, movimentos, fechar e reabrir, sem API nem tela (`1a26899`); suíte 981; revisão APROVADA no ciclo 1.

## 2026-12-26 · 0015 T2 e T3 (caixa: pagamento ligado ao caixa e API de abertura)
- T2 `e001ccc`: `tab_payments.cash_session_id` e soma do dinheiro por caixa. T3 `2ddf4d6`: `GET cashier/current` e `POST cashier/sessions`, só para a dona. Suíte 999; as duas revisões APROVADAS na 1ª rodada.

## 2026-12-26 · 0015 T3b (movimentos do caixa)
- `18f5a8e`: `POST cashier/current/movements` e `DELETE cashier/current/movements/{id}` (reposição, sangria, vale, despesa), só para a dona. Suíte 1039; revisão APROVADA na 1ª rodada.

## 2026-12-26 · 0015 T4 (fechar, reabrir e histórico do caixa)
- `43dbde8`: `POST cashier/current/close`, `POST cashier/sessions/{id}/reopen`, `GET cashier/sessions`, `GET cashier/sessions/{id}` e `GET cashier/movements`, só para a dona. Suíte 1085; revisão APROVADA na 1ª rodada, 2 achados menores levados para a T5.

## 2026-12-26 · B-0022 (chat): sessão com duas abas abertas
- `df60378`: a renovação da sessão é uma só entre as abas, para barbeiro e cliente. Backend sem mudança. Frontend com 1.088 testes; revisão APROVADA nas duas rodadas. Abertos B-0033 e B-0034.

## 2026-12-27 · rotina 08:45 · 0012: ensaio local da conferência da F1 (pedido 1 do dono)
- Sem commit de código. Banco SQLite no commit `5667bac6` (antes das tabelas de `Sales`), comissão gerada pelas rotas do app antigo, depois `migrate` com a `main`: diferença 0 em receita, comissão, histórico, mês e relatório de comissão, em 4 tenants. T6 da 0012 aberta. Evidência em `comanda/08-ensaio-conferencia-f1.md`. Não é produção; `PerformanceSeeder` não roda em SQLite.

## 2026-12-27 · rotina 13:45 · pedidos do dono 1 e 2 e 0015 T5
- `b906674`: ADR 0005 aceito (o dinheiro entra no caixa quando o pagamento é registrado); spec e T10 a T12 do caixa sem a espera da P1. Só documentação, pelo `linkcut-projetista` (fable); a cópia para `docs/adr/` foi do orquestrador.
- `b3142bb`: `nesbot/carbon` 3.17.0 e `spomky-labs/pki-framework` 1.7.0, fecha o B-0010. `composer audit --no-dev` sai 0; suíte 1085, 0 falhas; revisão APROVADA (`bugs/B-0010-revisao.md`).
- `f4eacef`: 0015 T5. AC22 a AC24 em `BarbershopAccountTest` e `QueryBudgetTest`; M1 e M2 da revisão da T4 em `CashierHistoryTest` e `CashMovementReportTest`. Suíte 1114, 0 falhas; G1 ✅ G2 ✅ G3/G4 n.a. G5 ✅ G6 ✅ G7 ✅ G8 n.a. G10 ✅ (opus, 1ª rodada, 2 MENOR para a T9).

## 2026-12-27 · rotina 18:45 · 0015 T6
- `2a5045a`: 0015 T6, primeira tela do caixa (`frontend/src/Domain/Cashier/`, rota `/painel/caixa`, item "Caixa" no menu "Mais", só da dona). AC27, AC28, AC31 (resumo), AC33, AC34 e AC49 (parte) em `CashierView.test.ts`, `cashier.store.test.ts`, `usePanelAccess.test.ts` e `PanelNav.test.ts`. Vitest 1112, 0 falhas; G3 ✅ G5 ✅ G6 ✅ G10 ✅ (opus, 2ª rodada; a 1ª reprovou com 3 IMPORTANTE) · G1/G2/G4/G7/G8 n.a.

## 2026-12-28 · rotina 08:45 · 0015 T7
- `6bd6ff5`: 0015 T7, lançar movimento, remover e fechar o caixa pela tela (`frontend/src/Domain/Cashier/CashMovementSheet.vue`, `CashierCloseForm.vue`), e Esc do `BaseSheet` que fecha primeiro a lista aberta. AC47 em `BaseSheet.test.ts`; AC29 em `CashMovementSheet.test.ts`; AC30 e AC31 em `CashierCloseForm.test.ts`; remoção e pendências da T6 em `CashierView.test.ts` e `cashier.store.test.ts`. Vitest 1149, 0 falhas; G3 ✅ G4 ✅ G5 ✅ G6 ✅ G7 n.a. G8 n.a. G9 ✅ G10 ✅ (opus, 2ª rodada; a 1ª reprovou com 2 IMPORTANTE).

## 2026-12-28 · rotina 13:45 · 0015 T8
- `9ec1747`: histórico de caixas e movimentos, detalhe e reabrir pela tela, e texto de Despesas. Vitest 1164, 0 falhas; G3 ✅ G4 ✅ G5 ✅ G6 ✅ G10 ✅ (opus, 2ª rodada; a 1ª reprovou por teste que faltava no resumo do detalhe).

## 2026-12-28 · rotina 18:45 · 0015 T9
- `2943de9`: fechamento da Fase A do caixa (cursor fora do período recusado, unidade recusada no detalhe, spec, orçamento da exportação). Vitest 1165 e backend com 0 falhas; G1-G7, G9, G10 ✅; G8 n.a.

## 2026-12-28 · rotina 18:45 · B-0040
- `5c8f1e4`: dependências do backend com aviso de segurança atualizadas (`composer audit --no-dev` sai 0). Suíte com 0 falhas; revisão APROVADA; abre o B-0041 (baixa).

## 2026-12-28 · rotina 18:45 · pedido 3 do dono
- Pedido 3 projetado: Fase C da 0015, T13 e T14 (só planos, sem código).

## 2026-12-29 · rotina 08:45 · B-0042
- `0049a69`: `livewire/livewire` v4.4.13 → v4.4.14 (aviso critical GHSA-cj62-77f8-5j8p); `composer audit --no-dev` sai 0, só o `composer.lock`. Suíte com 0 falhas; revisão APROVADA; abre o B-0043 (baixa).

## 2026-12-29 · rotina 08:45 · 0012 T6
- `72ac5f8`: venda avulsa e itens da comanda (produto e serviço), fechamento sem agendamento, comissão só dos serviços, reatribuído paga o barbeiro atual. Suíte com 0 falhas (5923 asserções); G1, G2, G4 a G7, G9, G10 ✅; G3 e G8 n.a. Dois ciclos de correção (teto de consultas; itens lidos sob trava).

## 2026-12-29 · rotina 13:45 · 0012 T7
- `476d418`: rotas `sales/tabs` (lista, detalhe, venda avulsa, abrir pela agenda, itens, fechar, reabrir), permissões da dona e do barbeiro pelo barbeiro atual do agendamento, travas de itens só no fechamento. Suíte com 1185 testes e 0 falhas; G1, G2, G4 a G7, G9, G10 ✅; G3 e G8 n.a. Um ciclo de correção (teste de isolamento do item).

## 2026-12-29 · rotina 18:45 · 0012 T7b
- `bc37ce7`: pagamentos da comanda (registrar e remover), descarte de comanda aberta pela dona, comandas na exportação da barbearia; `Orchestrator/Tab` sem leitura direta do model `Tab`. Suíte com 1208 testes e 0 falhas; G1, G2, G4 a G7, G9, G10 ✅; G3 e G8 n.a. Um ciclo de correção no G7 (lista do barbeiro).

## 2026-12-30 · rotina 08:45 · 0012 T8
- `6c4b671`: lista de comandas (abas, total, "Nova venda"), item "Comandas" no menu só da dona, tela provisória da comanda, comissão de venda avulsa no relatório. Front com 1184 testes e 0 falhas; G3 a G6, G9, G10 ✅; G1, G2, G7 e G8 n.a. Um ciclo de correção (largura em 375 px, "Nova venda" na troca de unidade, testes de troca de unidade).

## 2026-12-30 · rotina 13:45 · 0012 T9
- `5c96d0d`: tela da comanda em `/painel/comandas/:id` (produtos do catálogo, remover item, pagamento em dinheiro, Pix ou cartão, total e restante, fechar, reabrir e descartar), no lugar da provisória. Front com 1203 testes e 0 falhas; G3 a G6, G9, G10 ✅; G1, G2, G7 e G8 n.a. Dois ciclos de correção: os 4 menores da revisão (preço nulo aparecia como R$ 0,00, barbeiro mandado para a lista da dona na troca de unidade, `discard` não limpava a store, seletor sem estado de carregando) e um teste que passava mesmo sem a correção.

## 2026-12-30 · rotina 18:45 · 0012 T10 (fecha a F2 e o MVP)
- `8d58f2a`: botão secundário "Comanda" no cartão de atendimento **confirmado de hoje** da "Agenda de hoje", que abre (ou reaproveita) a comanda daquele atendimento e vai para `/painel/comandas/:id`. O "Concluir" de um toque ficou intocado (AC33) e a agenda em grade não ganhou botão (ACN13). O barbeiro da equipe também abre a comanda do próprio atendimento por aqui (ACN12).
- **Fase 2 e MVP do módulo fechados:** 11 das 17 tarefas ✅; resta só a F3 (T11 a T15, conta completa).
- Gates: G1 ✅, G2 ✅ (**1208 testes, 0 falhas**), G3 ✅ (1211 testes, 0 falhas), G4 ✅, G5, G6, G9, G10 ✅; G7 e G8 n.a. **G1 e G2 voltaram a rodar** depois de dois disparos como `n.a.`: faltava `apt-get update` antes do `php8.3-gmp` e, sobretudo, `cp .env.example .env && php artisan key:generate` (sem isso a suíte dá 996 falhas de chave e 50 de texto, que não são regressão).
- Um ciclo de correção: 4 menores da revisão (botão desabilitando todos os cartões; teste de rede sem conferir o texto; toque duplo e resposta atrasada sem teste), cada um provado contra regressão.

## 2026-12-30 · rotina 18:45 · 0015 T10 (abre a Fase B do caixa)
- `267050e`: pagamento **em dinheiro** de uma comanda passa a guardar o `cash_session_id` do caixa aberto da unidade (Pix e cartão ficam NULL); sem caixa aberto grava com NULL e responde como hoje; caixa reaberto de outra data não recebe venda nova. Remover esse pagamento ou descartar a comanda é recusado com 409 `CASH_SESSION_CLOSED` enquanto o caixa estiver fechado, e volta a funcionar depois de reabrir. Reabrir comanda ou atendimento não mexe nos valores do caixa, e o "Concluir" de um toque não lê nem grava `cash_sessions`. Action nova `Cashier/Actions/AssertCashSessionsOpen.php`.
- Gates: G1 ✅, G2 ✅ (**1222 testes, 0 falhas**, de 1208 na base), G3 ✅ (frontend intocado, 1211), G4 ✅, G5, G6, G9, G10 ✅, **G7 ✅ medido**; G8 n.a. Orçamento: fechamento de 20 itens em **15 consultas com e sem caixa** (teto do ADR 0004, sem folga) e dinheiro custando **+1** sobre o Pix (11 × 10).
- Revisão **APROVADA no ciclo 0**, 0 bloqueante, 6 menores; 3 fechados antes do commit (ordem de travas do descarte sem teste; filtro de SQL preso às aspas do SQLite, que em MySQL viraria assert vazio; gramática da conexão sem restaurar). A revisão **confirmou o desvio** do `RemoveTabPayment` (confere o caixa do pagamento removido, não os da comanda) como fiel ao ADR 0005: o texto do passo é que foi corrigido.

## 2026-12-31 · rotina 13:45 · 0015 T11 (penúltima da Fase B do caixa)
- `101f3b4`: `GET cashier/current` passou a trazer `unassigned` (total e quantidade dos pagamentos em dinheiro **sem caixa**, de comandas com data ≥ `business_date`), e a rota nova `POST cashier/current/include-unassigned` liga esses pagamentos ao caixa aberto da unidade e devolve o resumo atualizado; repetir não muda nada. O detalhe do caixa passou a listar as vendas em dinheiro (comanda, cliente, valor, hora). Pix, cartão, data anterior e outro tenant nunca entram. Actions novas em `Sales` (`ListCashPaymentsBySession`, `SummarizeUnassignedCashPayments`, `AttachUnassignedCashPayments`, mais o `Support/UnassignedCashPayments`) e `Orchestrator/Cashier/Actions/IncludeUnassignedCashPayments`.
- Gates: G1 ✅, G2 ✅ (**1232 testes, 6662 asserções, 0 falhas**, de 1208 na base), G3 ✅ (frontend intocado, 1211), G4 ✅, G5, G6, G9, G10 ✅, **G7 ✅ medido**; G8 n.a. Orçamento: detalhe do caixa em **6 consultas com 0, 1 e 30 vendas** (provado com `assertSame`, não com teto frouxo); `include-unassigned` 11 com 1 e com 30; `GET cashier/current` **subiu de 8 para 9** com caixa aberto e segue em 4 sem caixa; comanda de 20 itens segue em 15, Pix 10, dinheiro 11.
- Revisão **APROVADA**, 0 bloqueante, 2 IMPORTANTE + 3 MENOR; **4 fechados antes do commit**, cada um provado desfazendo a correção: guarda `cash_session_id IS NULL` que faltava no `UPDATE` (a spec pede literalmente), teste que faltava para guardar a ordem de travas e o `UPDATE` sem subconsulta, nome do log fora do prefixo `cashier_*` e um docblock errado. O 5º virou **pergunta ao dono** (R6 × R7 no caixa reaberto).
- **Teste antigo alterado, conferido linha a linha:** em `CashierHistoryTest` um `assertExactJson` virou `assertSame` do JSON sem a chave `cash_payments`, mais dois asserts da lista, porque a lista é lida ao vivo da comanda. Nenhuma asserção removida ou afrouxada; os outros três arquivos de teste só ganharam asserção.

## 2026-12-31 · rotina 13:45 · 0015 T11b (achado da revisão virando correção no mesmo disparo)
- `6d546e6`: o "fora do caixa" passou a respeitar a **R6**. Caixa **nunca reaberto** alcança comandas com data ≥ `business_date` (como antes); caixa **reaberto** só alcança comandas da própria data. Sem isso, reabrir o caixa de 20/12 fazia "Incluir no caixa" oferecer o dinheiro de 21/12 em diante para dentro dele, desfazendo com um toque a regra que o registro de pagamento já aplicava, inflando o previsto daquele dia e desmentindo o aviso de tela.
- **Decisão A**, pelo `linkcut-projetista` em fable, revisável pelo dono; virou a **D25** da spec, com errata na R7 e no AC44. Condição num lugar só; `Sales` recebe um primitivo e segue sem importar `Cashier`; predicado igual ao do `RecordTabPayment.php:68`, sem relógio.
- Gates: G1 ✅, G2 ✅ (**1236 testes, 6679 asserções, 0 falhas**, de 1232), G5, G6, G7 (sem diff no `QueryBudgetTest`), G9, G10 ✅; G3, G4 e G8 n.a.
- Revisão **APROVADA COM MENORES**, 0 bloqueante. O achado IMPORTANTE era meu, não do implementador: o `06-gates-tarefa-11b.md` com a prova de queda não existia. Dois menores de código fechados (linha de 186 colunas e dois casos de borda sem assert). **4 testes, 6 quebras de prova**, cada assert conferido caindo com a correção desfeita.

## 2026-12-31 · rotina 18:45 · 0015 T12 (fecha a Fase B do caixa)
*(entrada acrescentada no disparo seguinte, 31/12 18:46: o disparo das 18:45 escreveu o relatório e o painel, mas não passou por aqui. Fonte: `_registros/rotina/2026-12-31.md` e `docs/decisoes/0015-caixa-diario.md`.)*
- `59388c0`: só frontend. A dona passou a **ver e a puxar** o dinheiro em espécie recebido sem caixa aberto ("Incluir no caixa", sem duplicar ao repetir); o detalhe do caixa lista as vendas em dinheiro; a tela da comanda traduz o 409 `CASH_SESSION_CLOSED` dizendo **qual** caixa travou a ação, pela data. **A Fase B fechou** (14 de 16 tarefas).
- Gates: G2 ✅ (frontend inteiro, **145 arquivos e 1224 testes, 0 falhas**, de 1218), G3 ✅, G4 ✅, G5, G6, G9, G10 ✅; G1 n.a. (o front não tem lint, provado), G7 n.a. (`git diff --stat -- backend/` vazio), G8 n.a.
- Revisão achou **2 IMPORTANTES**, ambos de **regra**, não de código errado, decididos no mesmo disparo pelo projetista em fable e corrigidos: **D26**, dois avisos que se desmentiam (a promessa de que a diferença incluiria o valor ficava ao lado do botão que existe para evitar isso); **D27**, o aviso e o botão sumiam justo ao tocar "Fechar caixa", fazendo o fechamento acusar "Sobra" sem explicação. Adendo **CONFIRMADA COM MENORES**, 0 importante.

## 2026-12-31 · rotina 18:46 · 0012 T11 (abre a Fase 3 da comanda)
- `2b6d168`: no domínio `Sales` e **ainda sem rota** — cortesia por item (0 cobrado, preço de catálogo preservado), desconto por item até o valor do item, valor de item editável, **desconto da comanda** em valor ou porcentagem (1 a 100, meio para cima em matemática inteira) rateado entre serviços e produtos com **soma exata em centavos**, e gorjeta fora da receita. Actions novas `ChangeTabItem` e `ApplyTabDiscount`, com `InvalidDiscountException`; `SealTab` grava o rateio ao selar e `UnsealTab` o zera; as `service_lines` do fechamento ganharam `tab_discount_share_in_cents` e `is_courtesy`, para a T12 calcular a comissão.
- Gates: G1 ✅, **G2 ✅ (1254 testes, 6772 asserções, 0 falhas**, de 1236 na base; +18 testes, **nenhum existente alterado**), G4 ✅, G5 ✅, **G6 ✅ no 2º ciclo**, **G7 ✅ com ressalva**, G9 ✅, G10 ✅; G3 n.a. (frontend intocado), G8 n.a.
- **O G7 reprovou primeiro, e o achado era real:** o rateio era gravado com um `UPDATE` **por valor de cota distinto**, então com preços diferentes — o caso normal — saía **1 por item**, e fechar 20 itens com desconto ia a **35 consultas**. Virou uma instrução em lote só: **16 no pior caso, constante** (2, 5, 20 e 50 itens dão 16). Sem desconto segue em **15**, igual a antes. A constância tem teste que compara 5 × 20 **entre si**, não contra teto.
- **O G6 também reprovou, e esse foi o achado do dia:** a bateria toda rodava com **um tenant só**, e o `upsert` do rateio é a **única escrita do módulo fora do `TenantScope`** (escopo vira `WHERE`, e `INSERT` não tem `WHERE`), com alvo escolhido só pelo `id`. A mutação provou que apontá-lo para o id vizinho **grava mesmo na linha do outro tenant**, com as cotas em memória continuando certas — regressão que passaria calada. Fechados 2 testes de isolamento, um com **sentinela próprio (99)** na linha de B, não o 0 padrão da coluna.
- Revisão: ciclo 0 **CORRIGIR** (0 bloqueante, 1 IMPORTANTE, 5 menores) → adendo **CONFIRMADA COM MENORES** (0 bloqueante, **0 importante**). Mais o **N1** fechado antes do commit: o filtro `where('tab_id', …)` de `ChangeTabItem` não tinha teste, e sem ele dava para reprecificar item de comanda **fechada** passando o `tab_id` de uma **aberta do mesmo tenant**, desatualizando totais já congelados.
- **Ressalva aberta:** fechar **com desconto** custa 16 contra o teto de 15 do ADR 0004. Inalcançável hoje (nenhuma rota ou tela aplica desconto, conferido no código), mas **bloqueia a T12**, cujo gate exige ≤ 15.

## 2027-01-01 · rotina 08:46 · 0012 T11c (folga no teto de consultas, destrava a T12)
- `58ea4aa`: tarefa **de custo, sem funcionalidade**. O fechamento da comanda lia `booking_requests` **duas vezes pelo mesmo id**: uma leitura simples em `MarkBookingRequestCompleted`, usada só para comparar a data, e a leitura **com trava** de `ChangeBookingStatus`. A leitura simples saiu; a data passou a ser conferida **na linha já travada**, dentro da transação e antes do `update`, por um 4º parâmetro opcional. `CloseTab.php` não foi tocado.
- **Por que existia:** o teto de 15 consultas do ADR 0004 travava a T12 (gate "fechamento de 20 itens ≤ 15") desde que a T11 mediu **16 com desconto da comanda**. O dono não respondeu a pergunta das três saídas; a rotina tomou a **(b)**, enxugar para caber no teto, porque ela **respeita** o ADR em vez de contrariá-lo — (a), subir o teto, é parada obrigatória.
- **Medido, seis cenários, por dois agentes em separado** (base e depois): sem desconto **15 → 14**; barbeiro reatribuído **15 → 14**; desconto de 10%, de 1000 centavos, de 10% com preços distintos e reatribuído com desconto, todos **16 → 15**. Lista das 14 instruções SQL na ordem em `06-gates-tarefa-11c.md`; a leitura que ficou é a **travada**, confirmado.
- Gates: G1 ✅, **G2 ✅ (1263 testes, 6824 asserções, 0 falhas**, de 1262 na base), G4 ✅, G5 ✅, G6 ✅, **G7 ✅ medido**, G9 ✅, G10 ✅; G3 n.a. (`git diff --stat -- frontend/` vazio), G8 n.a. (sem navegador na nuvem). **0 deleções em `backend/tests/`**: nenhum teste existente alterado.
- **Revisão APROVADA COM MENORES**, 0 bloqueante, **0 importante**, 5 menores. Ela atacou a promessa de "nada mudou" pelo ponto certo: **a ordem das conferências inverteu** (antes data, depois status; agora status, depois data). Conferiu que os dois ramos lançam a mesma exceção, com o mesmo código HTTP, sem payload que os distinga, que o log só sai no sucesso e que `date` não tem cast — então a comparação é a mesma string. Os 4 outros chamadores (aceitar, recusar, cancelar, reabrir) não passam o parâmetro e **não há um quinto**, conferido por `grep`.
- **3 menores fechados antes do commit.** O que valeu a pena: o teste de contagem **não guardava que a conferência está dentro da transação** — tirar o `DB::transaction` não era pego por teste nenhum. Agora o teste registra o `transactionLevel` de cada instrução, como o `CloseTabConcurrencyTest` já fazia; com a mutação ele acusa `[1,1]` contra `[2,2]`. Mais o resumo da classe, que não citava a recusa por data.
- **O menor 4 foi fechado com honestidade:** o caso "outro dia **e** não confirmado" entrou, mas o implementador testou três mutações e relatou que ele **não cai sozinho** — o `||` curto-circuita no status, e o caso já é coberto pelos dois que existiam. Cai só quando as duas conferências somem. Ficou por completude, não como prova nova.
- **A paridade não guarda esta mudança**, e isso estava escrito na tarefa antes de implementar: o caminho antigo congelado usa a mesma `MarkBookingRequestCompleted` (`LegacyCompletion.php:27,38`), então os dois lados mudam juntos. Quem guarda são os 6 testes diretos novos e os 409 das rotas, com valor absoluto.

## 2027-01-01 (rotina 13:46, 2º disparo) — 0012 T12: a conta completa ganhou rota (`8007757`)
- **O que passou a existir:** `PATCH sales/tabs/{id}/items/{itemId}` (cortesia, desconto de item, valor editável) e `PUT sales/tabs/{id}/discount` (valor ou porcentagem), **as duas só da dona** — barbeiro da equipe leva 403 `OWNER_REQUIRED` — e cada uma **toma a trava da comanda antes de escrever**. Gorjeta como `kind` novo em `AddTabItem`: sem item de catálogo, valor informado ≥ 1, nome em `lang/pt_BR/sales.php:9`, fora da receita e sem comissão. A regra toda já estava no `Sales` desde a T11; esta tarefa é a camada de orquestração, as permissões e o razão.
- **A comissão:** base = `charged_in_cents − tab_discount_share_in_cents` dos serviços, com o serviço em cortesia **fora das `service_lines`** quando há outro serviço cobrado (ACN14), porque com vários serviços o percentual é a média ponderada pelo preço de catálogo de todas as linhas — a linha de graça puxaria o percentual da cobrada. Todos em cortesia: as linhas vão como estão e a base é 0.
- **Provas:** suíte **1279 testes, 7005 asserções, 0 falhas** (base 1263/6824), reconferida em contexto novo pelo verificador. G7 medido antes × depois, em contexto novo: fechar comanda de 20 itens segue em **14 consultas sem desconto e 15 com desconto** — o teto de 15 do ADR 0004 **de pé, folga 0** — e as rotas novas são constantes no número de itens (11/11/11 e 10/10/10 com 2, 20 e 50). Implementador em **opus**, por ser dinheiro e comissão.
- **O achado que valeu a tarefa (revisão, ciclo 0 CORRIGIR, 1 importante).** A cortesia saía da base e das `service_lines`, mas o **custo** de todos os serviços continuava indo à comissão (`SealTab.php:63` soma todo item `Service` sem olhar `is_courtesy`). Com o ajuste "Custo do serviço" ativo — que nasce inativo e a dona liga —, `CommissionCalculator.php:84-86` deduz esse custo **antes** da base: o serviço **dado de graça baixava a base do serviço cobrado**, e o item em cortesia voltava a entrar na base, exatamente o que o AC35 proíbe. **Nenhum teste do repositório cruzava cortesia com esse ajuste**, e a busca por `SYSTEM_SERVICE_COST` confirmou (só `CompleteParityTest.php:398` e `ReopenThroughTabTest.php:418`, nenhum com cortesia). Corrigido em `RecordTabLedger.php:91`; o custo da comissão sai das mesmas linhas da base, o da receita fica inteiro de propósito (o produto foi consumido). Teste novo cai com o código antigo: `[4400, 500, 2200]` contra `[4000, 500, 2000]`.
- **Mais quatro propriedades que não eram guardadas por teste nenhum**, todas fechadas no ciclo 1 com mutação que prova a queda:
  1. **Os dois códigos de erro da gorjeta não chegavam ao cliente.** A regra era Closure, e o `Validator` registra a falha sob `ClosureValidationRule`, cujo nome o handler de `bootstrap/app.php:88-92` descarta por começar com `Illuminate\` — o cliente recebia `errors.kind = ["closure_validation_rule"]`. Virou classe `Rule` (`Support/TipLineShape.php`, no padrão de `Finance/Support/PeriodWithinOneYear.php`), com o código afirmado **por rota**. A T14 agora tem o que traduzir. **O mesmo defeito existe em `Team/Data/ClearStaffTimeBlocksData.php:37-48`**, também sem teste de payload.
  2. **Trocar `lock: true` por `false` nas duas escritas novas deixava a suíte inteira verde.** O provedor que guarda a trava (`CloseTabConcurrencyTest › tabWrites`) não as listava. Agora lista; com `lock: false` caem exatamente os 2 casos novos.
  3. As rotas novas não tinham prova de **409 `TAB_CLOSED`** nem de **422 `INVALID_DISCOUNT`** pela rota — só no nível da Action, por testes da T11.
  4. `WalkInTabTest` tinha um caso chamado `'tip is not offered yet'` que **virou mentira** quando a gorjeta passou a ser oferecida. Renomeado, e o assert passou a afirmar o **motivo**, não só a chave do campo.
- **Ciclo 1 APROVADA COM MENORES:** 8 de 8 ACs provados, 0 bloqueante, 0 importante, 1 menor novo (M8, pré-existente do calculador: o texto do ajuste "Custo do serviço" aparece ao lado de base 0 numa comanda só de cortesia — dinheiro certo, texto descasado).
- **Não verificado:** nada em **MySQL** (SQLite descarta `FOR UPDATE`, então os casos novos provam **qual trava é pedida**, não que uma conexão espera a outra) e nada em **navegador** (a T12 não tem tela; a da F3 é a T14), então **sem smoke próprio**.

## 2027-01-01 (rotina 18:46) — 0012 T14: os controles da conta completa chegaram à tela (`440c9d8`)

**Tarefa média (~1 dia), fechou o disparo pela regra do teto.** Subagentes: `linkcut-implementador` × 3 (sonnet: a
implementação, o ciclo 1 com 5 itens, o ciclo 2 com o gêmeo; mais uma instância nova só para a mutação),
`linkcut-verificador` × 3 (haiku: G1-G4, a reconferência depois dos ciclos, e uma chamada que **não deu certo**, ver
`alucinacoes.md`), `linkcut-revisor` × 2 (opus: G5/G6/G10 e o adendo).

**O que mudou para quem usa.** A conta completa, que a T11 pôs no domínio e a T12 tornou alcançável por rota, agora
tem tela. Por item: interruptor de **cortesia**, **desconto do item** e **valor editável**, dentro de um editor que abre
no botão "Editar". Na comanda: **desconto em valor ou porcentagem** e **"Adicionar gorjeta"**, com um quadro
**Receita / Desconto / Gorjeta** que mostra a gorjeta **separada da receita**. Os **selos** "Cortesia" e "Desconto de
R$ x" aparecem para todos; os **controles são só da dona**. Esconder na tela não é autorização, e isso foi conferido:
a recusa de verdade está no backend (`Orchestrator/Tab/Actions/ChangeTabItem.php:33-37`,
`ApplyTabDiscount.php:32-36`, 403 `OWNER_REQUIRED`).

**O achado que valeu a tarefa: a cortesia voltava a entrar na comissão com um clique que parecia não fazer nada.**
O campo "Desconto no item (R$)" chegava **pré-preenchido com o preço inteiro** num item em cortesia, porque a cortesia
grava `discount_in_cents` igual ao valor da linha (`Sales/Actions/ChangeTabItem.php:75`). O número já estava lá, então
"Salvar desconto" parecia só confirmar — e mandava `discount_in_cents` cheio, o que faz o backend **desmarcar a
cortesia** (`ChangeTabItem.php:66-71`). O selo "Cortesia" virava "Desconto de R$ 30,00", **o total não mudava, nada na
tela denunciava**, e no fechamento a linha voltava ao percentual ponderado da comissão
(`Orchestrator/Tab/Actions/RecordTabLedger.php:111`), contra a ACN14 — a mesma regra que a T12 existiu para garantir.

**O gêmeo, que a revisão não listou.** "Salvar valor" sem digitar tinha a **mesma consequência**
(`ChangeTabItem.php:51-57` zera o desconto e desmarca a cortesia); só que o total mudava, o que ajuda a perceber mas
não desfaz. Como o primeiro foi tratado como importante **pela consequência na comissão, não por ser invisível**, a
rotina mandou fechar os dois juntos, e a saída foi **uma regra só: campo não alterado não envia nada**, comparada em
centavos (então "30" sobre "30,00" também não sai). Isso dispensou tratar cortesia como caso especial.

**A prova foi refeita, não aceita.** A mutação central (remover a guarda) foi executada **em contexto novo, por um
agente que não implementou**: sem a guarda caem exatamente os dois casos, com `[{discount_in_cents:500},…]` e
`[{charged_in_cents:3000},…]` onde se espera `[]`, e o arquivo foi restaurado com sha256 conferido. É a lição do
disparo da manhã sendo cumprida.

**Mais quatro propriedades que o código prometia e nenhum teste guardava**, todas fechadas com mutação que derruba o
caso:
  1. "Valor do item" era semeado com o **cobrado** em vez de cobrado + desconto, então editar o valor de um item com
     desconto partia do número errado.
  2. A **porcentagem** aceitava 0, −5 e 150 embora a API sempre tenha recusado
     (`Sales/Actions/ApplyTabDiscount.php:60-62`) e a mensagem da tela **já prometesse** a faixa de 1 a 100 — a tela
     prometia uma regra que não cumpria.
  3. O modo do desconto **voltava sozinho para "Valor"** depois de aplicar uma porcentagem, porque o `:key` incluía o
     valor do desconto e remontava o formulário. A primeira versão do teste disso **passava com o defeito**, porque lia
     o rádio antigo já fora da tela; foi corrigida.
  4. **Nenhum caso afirmava que o barbeiro vê o selo "Cortesia"** — só havia prova para a dona. A decisão da tarefa é
     informação para todos e controles só da dona, e metade dela não era guardada.

**Evidência.** Frontend **1235 testes, 0 falhas** (base 1229), `src/Domain/Sales` de 48 para **54** casos; `vue-tsc`
limpo; build verde; **backend intocado e provado** (diff vazio, e mesmo assim 1279 testes e 7005 asserções, 0 falhas);
`npm audit` e `composer audit --no-dev` limpos; **nenhuma dependência nova**. Tudo reconferido em contexto novo
**depois** dos ciclos de correção. Revisão: ciclo 0 **APROVADA COM MENORES** (1 importante) → ciclo 2 **APROVADA COM
MENORES**, 0 bloqueante e 0 importante, com conferência explícita de **regressão** (nenhum caminho foi perdido pela
dona por causa da guarda nova).

**A T13 foi pulada, de propósito.** O plano punha a T14 depois dela, mas a T13 está travada pelo teto de 15 consultas
do ADR 0004, que só o dono muda, e a dependência era só para o erro de período **ao fechar**. Consequência registrada
em vez de escondida: esse caminho está provado **com recusa simulada**; **ao reabrir** é real hoje.

**Não verificado, e desta vez pesa.** **Ninguém viu esta tela.** Não há navegador na nuvem, então os 375 px do AC34, o
desktop e o foco do campo depois de salvar seguem sem medição — o jsdom não mede layout nem foco. É a **primeira
tarefa da F3 com tela**, e o passo 2 do roteiro de smoke ("salvar desconto sem digitar não pode mudar nada") é
exatamente o que a tarefa consertou. Os totais dos testes vêm do **fake**, que a revisão conferiu linha a linha contra
o domínio (`fakeSalesApi.ts:66-71` × `Sales/Support/TabTotals.php:36-41`): fiel, mas ainda é o fake, e arredonda
`Math.round` contra o `intdiv(+50)` do backend.

## 2027-01-02 (rotina 08:45) — 0015 T13: concluir informando a forma de pagamento (`6d57c9b`)

Rota nova `POST schedule/requests/{id}/complete-with-payment`: conclui o atendimento e registra, **na mesma transação**,
um pagamento do que falta pagar na comanda. O "Concluir" de um toque **não mudou** — mesma rota, mesma resposta, sem passo
novo: informar o pagamento é opcional. **Ainda não há tela**; a interface é a T14, que esta tarefa liberou.

**O problema que ela resolve:** quem concluía com um toque e recebia em dinheiro via, no fechamento do caixa, uma diferença
igual a tudo o que vendeu no dia (AC31, `planos/caixa-diario/02-spec.md:15`).

**O valor não vem do cliente.** É `total_in_cents − paid_in_cents` da comanda, calculado pela API; `amount_in_cents` no
corpo é **ignorado** — a Data nem declara o campo. Comanda com pagamento parcial recebe só o restante; já paga, paga a mais
ou de preço 0 conclui **sem pagamento novo**. Dez chamadas seguidas deixam 1 pagamento, 1 linha de receita e 1 de comissão.

**Fronteiras, provadas e não supostas.** A Action não tem `use Domain\Cashier`: quem decide onde o dinheiro cai é o
`RecordTabPayment` (ADR 0005, item 1). `CompleteAppointment.php`, `ReopenAppointment.php`, `CloseTab.php` e `ReopenTab.php`
ficaram **fora do diff**. As travas saem na ordem agendamento → comanda → caixa (ADR 0005, item 4), e o teste lê a **ordem**
na gramática das consultas, não só o nível da transação. As recusas mantêm ordem e código da rota `complete` (404 → 403 →
409), provadas por um teste que dispara **as duas rotas lado a lado** e compara status, code e contagens.

**O bloqueio declarado da tarefa não era real, e foi medição que mostrou isso.** O plano e o `00-status.md` diziam que a T13
esperava a decisão do dono sobre o teto de 15 consultas do ADR 0004. O teto é do `CloseTab`, que não ganhou passo nem
consulta: **14** com 20 itens, 14 com e sem caixa aberto, 15 com desconto na comanda. A consulta a mais do dinheiro (a
leitura do caixa aberto) fica na **rota nova**, fora do teto: pix 40, dinheiro 41, diferença exata de 1 (AC62). A resposta
do dono continua sendo necessária, mas para a **0012 T13**, que é outra tarefa. Três disparos seguidos anotaram esta tarefa
como travada; bastou medir.

**Os dois menores que viraram ciclo eram buracos na própria prova.** Um `assertSame` usava o status **observado** da 1ª
chamada como a própria expectativa — aquela posição **nunca podia falhar**, e a 1ª chamada podia devolver 500 que o teste
passava; agora fixa 201. As 11 recusas do AC53 conferiam só `422`, sem `code` nem qual campo falhou, então uma regra
aplicada no campo errado passaria; agora exigem `code = VALIDATION_FAILED` e **exatamente um** campo. É a mesma família de
defeito que o disparo de 01/01 registrou ("teste que passava com o próprio defeito que devia pegar"), desta vez pega pela
revisão.

**Prova executada, não lida.** A revisão rastreou por leitura as guardas de dinheiro até a linha que faria o teste cair, mas
ela não tem ferramenta de escrita. Então um **implementador em contexto novo**, que não implementou a tarefa, mutou e rodou:
sem a guarda do restante mínimo caem **4** casos (500, `Payment amount must be at least 1 cent.`, `StoreTabPayment.php:46`);
sem os `ProhibitedUnless` da Data caem **4** casos que deixam de ser 422 e viram 500. Os arquivos voltaram ao original com
sha256 conferido. É a lição L do disparo anterior aplicada de propósito: mutação = editar **+** rodar, e quem prova não é
quem implementou.

**Provas:** suíte backend inteira **1315 testes / 7246 asserções / 0 falhas** (base 1279/7005, ou seja +36 testes);
`PaidCompletionTest` com 35 casos; `ArchitectureTest` e `QueryBudgetTest` verdes; `pint` limpo; `composer audit --no-dev`
exit 0; **nenhuma dependência nova, nenhuma migration**. Revisão **APROVADA**: 13/13 ACs, 0 bloqueantes, 0 importantes.

**Não verificado.** **MySQL:** a suíte roda em SQLite, que descarta `FOR UPDATE` — os casos do AC59 provam **quais** linhas
são pedidas com trava e em que ordem, **não** que uma conexão espera a outra. Também sem medição: consultas reais de
autenticação (usuário simulado no teste), a rota com 2 ou mais serviços e o tempo de resposta. **Navegador:** não há na
nuvem, e esta tarefa não tem tela de qualquer forma.

## 2027-01-02 (rotina 13:46) — módulo 9 projetado: decisão 0016, 26 tarefas

**Não é tarefa de código: é a esteira de projeto.** Nenhuma linha de `backend/` ou `frontend/` foi tocada neste disparo;
nenhum teste rodou. O que entrou no repositório são cinco arquivos de plano e uma decisão.

**Por que projetar em vez de implementar.** O disparo das 08:46 fechou a 0015 T13 e deixou anotado, no painel e no
relatório, que restava **uma** tarefa executável no projeto inteiro (a 0015 T14) e que o módulo 9 não tinha spec: fechar a
T14 deixaria a rotina sem trabalho de módulo nenhum. A regra do Modo Rotina (item 2e) libera pegar módulo novo quando a
fila tem menos de 2 módulos executáveis, e era o caso pela quarta vez. Projetar conta como **1 tarefa média** e fecha o
disparo; a T14 continua na fila, intacta.

**O que ficou decidido** (`docs/decisoes/0016-pagamento-de-comissao.md`, `Decidido`; spec em
`docs/planos/pagamento-de-comissao/02-spec.md`, 51 ACs, D1 a D31, **decididas pela rotina e revisáveis**):
- O recibo mora no `Finance` e o fluxo em `Orchestrator/CommissionPayout`; **`commission_entries.paid_at` é a única
  coluna nova no razão**, e o vínculo fica nas linhas do recibo. **Nenhum ADR novo:** cabe nos 0001, 0004 e 0005.
- Pagar **não exige** fechar o período (`closing_id` continua não sendo pagamento); leva todas as comissões não pagas do
  profissional no período, sem escolher linha a linha; a data é o "hoje" da unidade.
- Só a dona paga, desfaz e lança avulsos; o barbeiro vê os próprios recibos com `see_own_commission`; **nenhuma
  permissão nova de equipe**.
- Comanda ou atendimento com **comissão paga não reabre** até desfazer o pagamento (F79), por dentro do
  `AssertAppointmentNotInClosedPeriod` que já existe, com +0 consultas.
- Fase B liga o **vale do caixa ao desconto da comissão** — hoje o texto da própria folha do caixa avisa que "o desconto
  na comissão ainda é feito à mão" (`F/i18n/pt-BR.ts:480`).
- **Fora do MVP:** salário fixo (F34), caixinha e gorjeta (F91), comissão de produto (F71, que depende do módulo 10, ainda
  inexistente), auxiliar (F66) e o "líquido" da taxa da bandeira (F72).

**As tarefas: 26, e 25 delas são P.** Fase A 14 tarefas (backend T1-T8, front T9-T13, fechamento T14), Fase B 7, Fase C 5.
Só a T18 é M. Isso importa para o ritmo: a rotina só encadeia duas tarefas no mesmo disparo quando a primeira é pequena.

**Os dois gates de projeto acharam erro de verdade, e é por isso que existem.**
1. A **auditoria de design system** (`02b-design-system.md`, 0 bloqueantes, 7 importantes) derrubou três afirmações da
   spec: há sim um padrão de selo inline (`CashierHistoryView.vue:224`), o `ChoiceChips` **não** tem opção desabilitada
   (`ChoiceChips.vue:2-5`) e o menu flutuante é coberto por um espaçador (`PanelNav.vue:63-64`), não por `pb-28`. Também
   pegou que o `v-else` de `CommissionView.vue:68,75-86` mostraria o **relatório** ao barbeiro dentro da aba "Pagamentos".
2. A **quebra em tarefas** achou quatro erros na seção 4 da spec (E1 a E4 no `03-tarefas.md`), dois deles de
   comportamento: a recusa de total negativo vinha **depois** da de "valores mudaram" e nunca seria alcançada, fazendo o
   **AC34 falhar**; e a ordem das travas punha caixa e vales **antes** das comissões, contra a própria R17, o AC38 e o
   AC48. A spec não foi editada; o `03-tarefas.md` é a fonte nesses pontos, e a errata está no `00-status.md`.

**Não verificado, e isto pesa.** Nada deste módulo foi executado ou medido: os tetos de consulta são **calculados pelo
desenho**, e não existe hoje teto nenhum para `finance/commission/report` — por isso a T1 manda **medir o número atual
antes de editar** e parar se não bater. As mutações "o teste cai se a guarda sair" foram deduzidas, não rodadas. Não se
sabe se há exclusão física de profissional (uma FK em cascata apagaria comissões pagas) nem quantos vales reais existem
em produção, que aparecerão todos como pendentes no primeiro pagamento da Fase B.
