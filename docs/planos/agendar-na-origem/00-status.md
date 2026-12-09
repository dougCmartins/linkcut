# agendar-na-origem — status
- **Status:** Aplicado (09/12, rotina 13:45; T1 ✅ 08/12; T2, T3 e T4 ✅ 09/12). Relatório: `09-relatorio.md`. Falta só o smoke G8 com o dono.
- **Decisão no repo:** `docs/decisoes/0009-agendar-na-origem-depois-do-emprestimo.md` (Decidido; sem `02-spec.md`: a decisão é a spec). Muda um ponto da `0003-transferencia-e-emprestimo-de-barbeiro.md` (já aplicada).
- **Executor:** linkcut-implementador
- **Origem:** resposta do dono à pergunta 2 da 0003: a origem aceita agendar para depois da volta, com aviso para deixar folga.
- **Tarefas (ordem T1 → T2 → T3 → T4; detalhe em `03-tarefas.md`):**
  - T1 ✅ (08/12, `1507c08`) · Origem oferece o barbeiro depois do último dia (disponibilidade, "qualquer um" e pedido público) · P1 · M · 1 dia
  - T2 ✅ (09/12, `6c69d60`) · Travas de estender e tornar definitivo com atendimentos da origem (409 com lista) · P2 · P · 0,5 dia · depois da T1
  - T3 ✅ (09/12, `0c3165e`) · Aviso no passo/resumo do `MoveStaffSheet` e em "Movimentos ativos"; recusa com lista · P3 · P · 0,5 dia · depois da T2
  - T4 ✅ (09/12, registros) · Fechamento: regressão completa, registros, `09-relatorio.md`, roteiro de smoke · P4 · P · 0,25 dia · por último
- **Esforço total:** ~2,25 dias.
- **Decisões pendentes (do dono):** nenhuma bloqueante (seção 6 da decisão: "Nenhuma"); ver as perguntas técnicas abaixo.
- **Próximo passo:** smoke G8 com o dono (roteiro abaixo); a rotina segue para a 0005.

## Perguntas (não bloqueiam; as tarefas seguem a leitura literal da decisão; detalhes em `03-tarefas.md`)
- **[PERGUNTA Q1]** O seletor de barbeiros da página pública (`ListPublicStaff.php:21-24`, só fichas `active`, sem data) não mostra o barbeiro emprestado; só o "Qualquer um" o inclui depois da volta. Ele deve aparecer no seletor? A decisão não diz; a T1 não mexe nisso.
- **[PERGUNTA Q2]** Confirmado na T1 (teste e revisão): depois de **tornar definitivo**, a ficha da origem (inativa) ainda é oferecida e aceita por `staff_id` (anterior à T1; a T1 não piorou; `07-revisao-tarefa-1.md`, Reavaliação M1). Achado de leitura: o caminho com `staff_id` não confere `active` (`ShowAvailability.php:45-46`, `RequestBooking.php:137`, `FindStaffById.php:18-21`). A T1 fecha só para a ficha de empréstimo (recusa até `ends_on`). Recusar toda ficha inativa por `staff_id` é decisão à parte.
- **[PERGUNTA Q3]** Texto do erro 409 (`pt-BR.ts:893`, diz "aqui") vale para o destino; na origem a lista são atendimentos da origem. Mantido como está (a decisão manda reaproveitar). Quer texto próprio?
- **[PERGUNTA Q4]** Data de fim inválida e conflito 409 ao estender: a T2 mantém o erro de data primeiro.

## Onde parou
- 08/12: plano de tarefas gerado (T1-T4); referências da seção 3 da decisão conferidas no código (linhas em `03-tarefas.md`, "Fatos verificados"). Nada executado.
- 08/12 18:45: **T1 ✅** (`1507c08`): `Team/Actions/ListLoanReturnDates.php` (nova, 1 consulta), `Staff::scopeLentOut` e `scopeBookableOn`, `ListActiveStaffForServices`, `ShowAvailability`. Testes `LoanReturnAvailabilityTest` (8) e `QueryBudgetTest::test_availability_with_returning_barbers_takes_the_same_queries_for_one_or_three`. Gates em `06-gates-tarefa-1.md`; revisão `07-revisao-tarefa-1.md` (aprovada, 1 ciclo). Próximo: T2.
- 09/12 08:45: **T2 ✅** (`6c69d60`): `ManageLoan` recusa estender/tornar definitivo por cima dos atendimentos da origem (409 com lista); `LoanOriginGuardTest` (8). **T3 ✅** (`0c3165e`): aviso novo em `staffMove.autoReturn`; `MoveStaff.test.ts` (3 casos novos/ajustados). Gates `06-gates-tarefa-2.md`/`-3.md`; revisões `07-revisao-tarefa-2.md`/`-3.md`. Próximo: T4.
- 09/12 13:45: **T4 ✅**: regressão completa verde (`06-gates-tarefa-4.md`: backend 493 testes, 0 falhas; front 498/498; build ok), `09-relatorio.md`, registros. Módulo **Aplicado**.

## Roteiro de smoke G8 (dono, navegador, 375 px e desktop; logins do `make seed`)
1. Como dona da conta demo (`dona@cortefino.app`, marca com 2 filiais): "Minha equipe" → mover um barbeiro como "Empréstimo" até uma data próxima; ver o aviso no passo "Filial e tipo" e no resumo.
2. Em "Movimentos ativos": ver o aviso no empréstimo.
3. Abrir a página pública da origem (sem login): escolher "Qualquer um" e um serviço do barbeiro; conferir que o barbeiro entra nos horários só depois do último dia (não aparece até a data de fim) e fazer um pedido para o dia seguinte ao fim.
4. Voltar a "Movimentos ativos": "Estender" com uma data que cubra esse pedido → recusa com a lista do atendimento; "Tornar definitivo" → recusa com a lista; "Encerrar agora" → funciona.
5. Anotar o que a tela mostra, e se o barbeiro aparece no seletor de barbeiros (Q1).
