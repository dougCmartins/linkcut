# 0009. Agendar na filial de origem para depois do empréstimo

- **Status:** Aplicado
  <!-- Decidido → Em execução → Aplicado. Bloqueado: o executor parou por uma pergunta aberta (ver "Execução"). -->
- **Data da decisão:** 2026-12-07
- **Origem:** chat do arquiteto (resposta do dono à pergunta 2 da 0003)
- **Base:** nenhum (muda um ponto da `docs/decisoes/0003-transferencia-e-emprestimo-de-barbeiro.md`, já aplicada)

<!--
Seções 1 a 6: escreve o CHAT DO ARQUITETO. O executor não as altera.
Seção 7: escreve o EXECUTOR (skill executar-decisoes). O arquiteto só lê.
-->

## 1. Contexto
Na 0003, durante um empréstimo a ficha do barbeiro na origem fica desligada, e a página da origem não o oferece para
nenhuma data, nem para depois da volta. Ex.: Rafael, do Centro, emprestado à Shopping de 01/12 a 15/12; um cliente do
Centro não marca com ele para 20/12 até o dia 16/12, quando a volta automática (`team:end-loans`) religa a ficha.

Pergunta 2 da 0003: a origem oferece o barbeiro para datas depois da volta? Resposta do dono: "Sim aceitar, mas deve
mostrar na configuração da etapa de empréstimo que quando a opção de volta for ativada, atingindo a data a agenda dele
na filial principal já é retornada, por isso sempre adicionar um tempo de espaço para o retorno dele."

## 2. Decisões do dono
- Durante um empréstimo, a origem **oferece** o barbeiro para datas **depois** do último dia (`ends_on`), com o horário
  e os serviços que ele tinha lá. Até o último dia, a origem não o oferece (como hoje).
- O formulário do empréstimo avisa que, a partir do dia seguinte ao último dia, a agenda dele na origem já está aberta
  para clientes, e recomenda deixar uma folga na data de fim. O mesmo aviso aparece em "Movimentos ativos".
- Consequência combinada no chat: se a origem já tem clientes marcados com ele depois da volta, **estender** o
  empréstimo para cobrir essas datas e **tornar definitivo** são recusados, com a lista desses atendimentos (o mesmo
  erro e a mesma lista que a 0003 já usa no destino). "Encerrar agora" continua permitido.
- Verificável: com o empréstimo acima, `booking-options`/disponibilidade do Centro traz o Rafael em 16/12 e não em 15/12;
  o pedido para 16/12 entra com a ficha do Centro; com esse pedido marcado, estender até 20/12 devolve 409 com o
  atendimento na lista.

## 3. Referências
- **`barber-saas`:** não se aplica.
- **Código (evidência de 07/12):**
  - o destino já limita o barbeiro emprestado ao último dia: `Orchestrator/PublicBooking/Actions/ShowAvailability.php:52-53`,
    `RequestBooking.php:136`, `Team/Actions/ListActiveStaffForServices.php:11-21` (só fichas `active`), `Team/Actions/ListLoanEndDates.php`;
  - estender, encerrar e tornar definitivo: `Orchestrator/StaffMove/Actions/ManageLoan.php`, `Team/Actions/ExtendLoan.php`,
    `Team/Actions/MakeLoanPermanent.php`; o erro com a lista: `Orchestrator/StaffMove/Exceptions/StaffHasUpcomingAppointmentsException.php`;
  - textos atuais do aviso: `frontend/src/i18n/pt-BR.ts:1001` (`loanHint`) e `:1020`; telas `MoveStaffSheet.vue` e `BrandMovesCard.vue`.
- **Figma, telas e prints:** nenhum.

## 4. Como aplicar
- [x] **P1 — Origem oferece depois da volta.** A disponibilidade e o pedido público da origem incluem a ficha desligada
  do barbeiro que está num empréstimo ativo saindo dessa unidade, só para datas maiores que `ends_on`, com o horário e
  os serviços da ficha da origem. "Qualquer um" também o considera nessas datas. Transferência (sem data) não muda.
  Uma consulta para todos os barbeiros (sem N+1).
  - **Aceite:** testes Feature AAA: Centro oferece o Rafael em 16/12 e não em 15/12; pedido em 15/12 com ele recusado;
    pedido em 16/12 aceito com a ficha do Centro; barbeiro de outra marca nunca aparece; `QueryBudgetTest` verde.
- [x] **P2 — Travas de estender e tornar definitivo.** Estender recusa quando a origem tem atendimento com ele até a
  nova data de fim; tornar definitivo recusa quando a origem tem qualquer atendimento futuro com ele. Mesmo 409 e lista
  da 0003. Encerrar agora segue permitido.
  - **Aceite:** testes Feature AAA dos três casos; `php artisan test`, `pint --test` e `ArchitectureTest` verdes.
- [x] **P3 — Aviso na tela.** No passo do empréstimo e no resumo do `MoveStaffSheet`, e em cada empréstimo de
  "Movimentos ativos", o aviso diz: no dia seguinte ao último dia ele volta para {origem}, a agenda dele lá já fica
  aberta para clientes a partir dessa data, então deixe uma folga na data de fim. As travas do P2 aparecem com a lista
  de atendimentos, como a recusa que já existe. Textos em `pt-BR.ts`.
  - **Aceite:** `MoveStaff.test.ts` e `TeamView.test.ts` com o aviso novo e a recusa ao estender; `typecheck`,
    `vitest` e `build` verdes.
- [ ] **P4 — Fechamento.** Suítes completas e smoke: emprestar um barbeiro da conta demo da marca, marcar na origem
  para depois da volta e ver a recusa ao estender por cima dessa data.

## 5. Fora do escopo
- Folga automática (o sistema empurrar a reabertura da origem alguns dias depois do fim): o dono pediu o aviso para a
  dona escolher a data com folga, não uma regra fixa.
- Mudar a volta automática, a volta manual da transferência e a comissão do período (0003).

## 6. Perguntas abertas
- Nenhuma.

## 7. Execução
<!-- Preenchido pelo executor. Uma entrada por execução, a mais nova em cima. -->

### Execução 3 — 2026-12-09 (rotina 13:45) — P4 (tarefa T4), decisão aplicada
- **Feito:** regressão completa sobre a `main` (`a69ea35`), `09-relatorio.md`, roteiro de smoke no `00-status.md` e registros. Nenhum código.
- **Provas:** `docs/planos/agendar-na-origem/06-gates-tarefa-4.md`: pint ok; `php artisan test` 493 testes, 2457 asserções, 0 falhas (`ArchitectureTest` e `QueryBudgetTest` verdes); `npm run typecheck` ok; vitest 498/498; build ok. Revisão `07-revisao-tarefa-4.md`.
- **Passos:** [x] P1 · [x] P2 · [x] P3 · [x] P4.
- **Falta:** só o smoke G8 com o dono (navegador). Perguntas Q1-Q3 e o índice em `staff_moves` no painel; nenhuma bloqueia.

### Execução 2 — 2026-12-09 (rotina 08:45) — P2 e P3 (tarefas T2 e T3)
- **Feito:** T2 (`6c69d60`): `ManageLoan` (Orchestrator) lista os atendimentos pendentes/confirmados da ficha de origem no tenant da origem antes de estender (até a nova data, inclusive) e de tornar definitivo (qualquer futuro) e recusa com 409 `STAFF_HAS_UPCOMING_APPOINTMENTS` e a lista; data inválida segue com 422 `LOAN_END_INVALID` antes; "Encerrar agora" não muda. `StaffBookingsQueryData` ganhou `until` opcional (`ListUpcomingStaffBookings`); `ExtendLoan`/`MakeLoanPermanent` (Team) intocados. T3 (`0c3165e`): `staffMove.autoReturn` em `pt-BR.ts` passa a dizer "No dia seguinte ao último dia, ele volta sozinho para {unit} e a agenda dele lá já fica aberta para clientes a partir dessa data. Deixe uma folga na data de fim." (mesma chave nos 3 usos: passo, resumo e "Movimentos ativos"); a menção ao e-mail saiu do texto.
- **Provas:** `Orchestrator/StaffMove/Tests/Feature/LoanOriginGuardTest.php` (8 testes, incluindo a borda `date == nova data` e a ordem 422 antes do 409); suíte backend 493 testes, 0 falhas; `MoveStaff.test.ts` 8/8 (aviso no passo/resumo/cartão e recusa com a lista); vitest 498/498; typecheck e build ok. Gates em `06-gates-tarefa-2.md` e `06-gates-tarefa-3.md`; revisões `07-revisao-tarefa-2.md` (aprovada com ressalvas, 1 ciclo: 2 testes de borda) e `07-revisao-tarefa-3.md` (aprovada).
- **Falta:** P4 (T4: regressão completa, `09-relatorio.md`, smoke do dono).

### Execução 1 — 2026-12-08 (rotina 18:45) — P1 (tarefa T1)
- **Plano:** `docs/planos/agendar-na-origem/03-tarefas.md` (T1 = P1, T2 = P2, T3 = P3, T4 = P4), gerado pelo `linkcut-projetista` a partir desta decisão (`45bfae6`).
- **Feito:** T1 (`1507c08`): `Team/Actions/ListLoanReturnDates.php` devolve `from_staff_id => ends_on` dos empréstimos ativos saindo da unidade em 1 consulta (parte de `Staff`, escopo de tenant); `Staff::scopeLentOut` e `scopeBookableOn` (a ficha da origem só vale para datas > `ends_on`); `ListActiveStaffForServices` e `ShowAvailability` incluem quem volta. Com `staff_id` e "qualquer um".
- **Provas:** `Orchestrator/StaffMove/Tests/Feature/LoanReturnAvailabilityTest.php` (8 testes: 21/10 sem horário e 22/10 com; pedido no último dia 404 e nada gravado; depois, 201 com a ficha da origem; outra marca nunca; transferência e definitivo não oferecem); `QueryBudgetTest::test_availability_with_returning_barbers_takes_the_same_queries_for_one_or_three`; suíte completa 485 testes, 0 falhas; `ArchitectureTest` verde. Gates em `06-gates-tarefa-1.md`; revisão `07-revisao-tarefa-1.md` (aprovada, 1 ciclo de correção).
- **Ressalva (pergunta ao dono, Q2 do plano):** depois de **tornar definitivo**, a ficha da origem (inativa) ainda é aceita por `staff_id` na página pública. Já era assim antes desta decisão; a T1 não piorou. Recusar toda ficha inativa por `staff_id` fica para o dono decidir.
- **Performance:** sem N+1; `staff_moves` não tem índice em `from_staff_id`/`to_staff_id` (já faltava para o destino); k6 não rodado (sem stack na nuvem).
- **Falta:** P2 (T2), P3 (T3), P4 (T4 e smoke do dono).
