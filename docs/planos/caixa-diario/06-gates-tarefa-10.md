# Caixa diário — gates da T10 (dinheiro da comanda entra no caixa)

Execução da rotina de 2026-12-30, disparo das 18:45 (Brasília). Branch `claude/rotina-linkcut-zboqoj`,
commit `267050e`. Base: `96ea9b5` (a 0012 T10, do mesmo disparo).

| Gate | Resultado | Evidência |
|---|---|---|
| G1 estilo backend | ✅ | `vendor/bin/pint --test` → `{"tool":"pint","result":"passed"}`, exit 0 |
| G2 suíte backend | ✅ | `php artisan test` → **1222 testes, 0 falhas (6601 asserções)**; base antes da tarefa 1208, mais 14 novos. `ArchitectureTest` e `QueryBudgetTest` verdes dentro da suíte completa |
| G3 frontend | ✅ | nada do frontend mudou; `npx vitest run` → 145 arquivos, 1211 testes, 0 falhas |
| G4 dependências | ✅ | `composer audit --no-dev` → "No security vulnerability advisories found."; `npm audit --omit=dev --audit-level=high` → "found 0 vulnerabilities". A tarefa não acrescentou dependência |
| G5 ACs provados | ✅ | `07-revisao-tarefa-10.md`: **APROVADA**, AC36 a AC43 todos provados (8 ✅ / 0 ❌) |
| G6 fronteiras, isolamento, segurança | ✅ | mesma revisão: fronteiras do ADR 0001 mantidas, isolamento por tenant e por unidade garantido pelo `TenantScope` (prova em `CashierIsolationTest.php:29`), permissões do AC36 inalteradas |
| G7 performance | ✅ | `08-performance-tarefa-10.md`: fechar comanda de 20 itens = **15 consultas com caixa aberto e 15 sem** (iguais, no teto de 15 do ADR 0004); registrar pagamento = **Pix 10, dinheiro 11** (+1 exato); nenhuma das 57 contagens anteriores piorou. k6 e Lighthouse n.a. (nenhuma rota ou página pública) |
| G8 navegador | n.a. | não há navegador nesta execução na nuvem; a tarefa é só backend. A tradução do 409 na tela é da T12 (AC46) |
| G9 build | ✅ | suíte e análise estática verdes |
| G10 padrão do projeto | ✅ | revisão: inglês, AAA, Action e exceção no padrão, sem over-engineering |

## O desvio do `RemoveTabPayment`, julgado pela revisão

O passo da tarefa dizia que "remover e descartar chamam `AssertCashSessionsOpen` só se algum pagamento tem caixa".
A implementação confere, **no remover, só o caixa do pagamento que está sendo removido** (`RemoveTabPayment.php:49-58`),
enquanto o descarte confere os de todos os pagamentos (`DiscardTab.php:58-64`), porque a comanda inteira some.

A revisão independente **confirmou que isso respeita o AC39 e o ADR 0005, e não é brecha**: a frase normativa do ADR é
"a trava de caixa fechado fica **no pagamento**, não na comanda" (`07-adr-rascunho.md:36`, item 3), e o AC39 pede recusa
ao remover *aquele* pagamento. O dinheiro do caixa fechado não sofre nada, porque a soma só considera
`cash_session_id = S AND method = cash` (`SummarizeCashPaymentsBySession.php:16-19`) e, com a sessão fechada, a tela usa
a coluna gravada, não a soma viva (`PresentCashierSession.php:53-55,71`): apagar um pix não muda nenhuma parcela. A
leitura literal seria **pior** — recusaria corrigir um pix sem reabrir o caixa, que é exatamente a "trava na comanda" que
o ADR descarta. Por isso o que foi corrigido foi o **texto do passo** (`03-tarefas.md:437`, menor N6), não o código.

## Um ciclo de correção (menores da revisão)

A revisão aprovou **no ciclo 0**, com 0 achado bloqueante e 6 menores. Três foram fechados antes do commit; os outros
três estão anotados abaixo como pendência conhecida.

- **N3** ordem de travas do **descarte** não era testada (o AC43 só cita registrar e remover). Caso novo
  `TabPaymentCashierTest::test_discarding_a_tab_locks_it_before_the_cash_session` (`:234-256`), no molde do
  `test_tab_is_locked_before_the_cash_session`. Provado: invertendo a ordem em `DiscardTab`, o teste falha.
- **N4** o filtro de SQL de `CompleteThroughTabTest.php:343` procurava `"cash_sessions"` **com as aspas do SQLite**, então
  em MySQL o assert viraria vazio e passaria sem provar nada. Virou `preg_match('/\bcash_sessions\b/', $sql)`, que casa
  `"cash_sessions"`, `` `cash_sessions` `` e `cash_sessions` sem citação, e **não** casa `cash_session_id`. Provado:
  acrescentando uma consulta a `cash_sessions` na janela de escuta, o teste falha e mostra a instrução capturada.
- **N5** `recordStatements` trocava a gramática da conexão e não restaurava, podendo vazar estado para outros testes do
  mesmo processo. Passou a guardar e devolver a gramática em `finally` (`TabPaymentCashierTest.php:321,334-340`), e os
  dois testes de trava passaram a **afirmar** que a gramática voltou. Provado: sem o `finally`, 2 testes falham.

Verificação extra pedida ao verificador por causa do N5: o filtro
`TabPaymentCashierTest|CompleteThroughTabTest|ReopenThroughTabTest` rodado **duas vezes seguidas** deu o mesmo resultado
nas duas (35 testes, 0 falhas), sem sinal de vazamento de estado.

## Pendências conhecidas (menores que ficaram abertos, não bloqueiam)

- **N1** a ligação comanda → caixa não tem teste de isolamento **próprio**; o teste de duas unidades que existe não serve
  para isso, porque a unidade "stale" ficaria NULL pela R6 de qualquer jeito. O isolamento está garantido por construção
  (`TenantScope` falha fechado, prova em `CashierIsolationTest.php:29`).
- **N2** `AssertCashSessionsOpen.php:26-31` **falha aberta**: um id que a consulta não enxerga (outro tenant, linha
  inexistente) passa em silêncio em vez de recusar. Hoje é teórico — não há `delete` de `cash_sessions` no código e a
  ausência de FK é de propósito.
- **Teto de consultas sem folga:** o fechamento está **em 15, o teto do ADR 0004**, com caixa e sem caixa. A T13 da Fase C
  ainda soma até 2 consultas ao fechamento, e a questão do teto já está em "Perguntas para o dono" pelo módulo Comanda.
  Isto precisa de resposta **antes da T13**.

## Não verificado

- **Travas e corrida em MySQL:** a suíte roda em SQLite. `test_tab_is_locked_before_the_cash_session` e o do descarte
  provam **quais** leituras com trava são pedidas, em que ordem e que estão numa transação só — **não** provam a espera
  entre conexões nem o comportamento do InnoDB (risco aceito no ADR 0005, `07-adr-rascunho.md:39`).
  `test_session_closed_meanwhile_leaves_the_payment_out` prova que o fechamento **entre** a leitura travada da comanda e a
  busca do caixa deixa o pagamento com NULL sem erro, mas fecha na mesma conexão e na mesma transação: não é a corrida
  real, e não exercita o caminho inverso (fechar depois de o pagamento travar o caixa, que por leitura está correto).
- G8: a tradução do 409 `CASH_SESSION_CLOSED` na tela da comanda. A chave e o extrator de `business_date` já existem
  (`frontend/src/i18n/pt-BR.ts:1316`, `useApiErrors.ts:106`), mas ligar na `TabView` é a **T12 (AC46)**.
