# Revisão independente: 0012 T4 (`Orchestrator/Tab` e "Concluir/Reabrir" pela comanda)

Data: 24/12. Revisor: G5, G6 e G10, sem participação na implementação. Base: `03-tarefas.md:98-203`, `02-spec.md`, ADR 0004, decisão 0012, `.cursor/rules/`.
Escopo lido inteiro (não commitado): 4 Actions, 1 Data, 1 suporte de teste e 3 testes em `Orchestrator/Tab`; diff de `CompleteAppointment.php` e `ReopenAppointment.php`. Apoio: Actions usadas de `Sales`, `Finance`, `Schedule` e `Settings`.
Revisão por leitura: nenhum teste nem mutação foi executado pelo revisor. As saídas de G1 e G2 não tinham chegado; os `✅` abaixo dizem que o teste prova o comportamento e **valem só com o G2 verde**.

Caminhos relativos a `backend/src/Domain/`. `T/` = `Orchestrator/Tab/`; `CA/` = `Orchestrator/CompleteAppointment/`.

**Veredito vigente: APROVADA no ciclo 1 (ver "Ciclo 1", no fim).** O que segue até lá é o ciclo 0, com as linhas de então.

## Veredito do ciclo 0: **CORRIGIR**

O código segue o desenho da T4 e não achei erro de cálculo. Faltam uma decisão registrada sobre reabrir e concluir de novo (I1) e um caso na porta de paridade (I2).

## ACs

Testes em `T/Tests/Feature/`.

| AC | Teste (arquivo › método) | O que prova | |
|---|---|---|---|
| AC1 | `CompleteParityTest` › `test_completion_matches_the_legacy_ledger` (:47) | Resposta e colunas de receita e comissão iguais às do caminho antigo, na 1ª conclusão. Ressalva: I2. | ✅ |
| AC2 | `CompleteParityTest` › `test_frozen_price_is_split_across_items_with_exact_sum` (:249) | 2 e 3 serviços, soma exata, razão igual ao antigo. | ✅ |
| AC3 | `CompleteParityTest` › `test_zero_price_and_adjusted_commission_match_legacy` (:275); caso 07 (:98) | Preço 0 com ajuste ativo. | ✅ |
| AC4 | `CompleteThroughTabTest` › `test_completion_creates_a_closed_tab_linked_to_ledger_rows` (:35) | 1 comanda `closed`, itens na ordem, `tab_id` e `booking_request_id` nas duas linhas. | ✅ |
| AC5 + ACN1 | `CompleteThroughTabTest` › `test_completing_twice_keeps_one_row_each` (:64), `test_closing_a_closed_tab_returns_the_same_result` (:80) | Rota 409; `CloseTab` repetido devolve o mesmo resultado; 1 linha de cada. | ✅ |
| AC7 | `CompleteThroughTabTest` › `test_team_barber_completes_only_own_appointment_of_today` (:103) | 403, 409 e 200, sem comanda sobrando nas recusas. | ✅ |
| AC8 | `ReopenThroughTabTest` › `test_owner_reopens_and_ledger_rows_go_away` (:38), `test_team_barber_cannot_reopen` (:67) | Comanda `open`, itens e pagamento mantidos, razão vazio, agendamento confirmado; barbeiro 403. | ✅ |
| AC9 | `ReopenThroughTabTest` › `test_closed_period_refuses_reopen_and_changes_nothing` (:124) | 409 `COMMISSION_PERIOD_CLOSED` e retrato idêntico. | ✅ |
| AC10 | `ReopenThroughTabTest` › `test_legacy_completed_appointment_without_tab_reopens` (:141) | Linhas sem `tab_id` somem e nenhuma comanda nasce. | ✅ |
| AC15 | `backend/tests/Feature/ArchitectureTest.php` › `test_domains_only_import_themselves_and_the_shared_kernel` (:22) | Só o `Orchestrator` cruza domínios. | ✅ |
| ACN2 | `CompleteParityTest` casos 23a, 23b e 24 (:206-226) e `test_reassigned_appointment_pays_the_current_barber` (:230) | Encaixe, série e reatribuído; comissão no barbeiro atual. | ✅ |

**Total: 11 ✅ / 0 ❌** (AC5 e ACN1 contam como um).

## Achados

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| I1 | IMPORTANTE | `T/Actions/OpenTabForBooking.php:40-43`; `T/Tests/Feature/ReopenThroughTabTest.php:62-64` | Reabrir e concluir de novo usa preço de catálogo e custo da 1ª conclusão. O código antigo relia o catálogo a cada conclusão (cópia em `T/Tests/Support/LegacyCompletion.php:40-43`). Se o custo mudou no meio, a receita grava o custo velho. A comissão também muda: pelo ajuste "Custo do serviço" (`Finance/Support/CommissionCalculator.php:84-85`) e pelo peso do catálogo com vários serviços (`Finance/Actions/CalculateCommission.php:49-60`). Com preço congelado NULL (agendamento antigo), muda o próprio valor. A dona que corrige o custo e refaz o "Concluir" deixa de corrigir o número, e na F1 não há como descartar a comanda (ACN9 é da T7b). O teste só conta linhas na 2ª conclusão. | O passo 1 da T4 manda reusar "sem refazer itens" (`03-tarefas.md:126`) e o ADR 0004 diz que a comanda volta "com itens e pagamentos" (item 4), mas o objetivo da tarefa é não mudar "nenhum número" (`03-tarefas.md:100`). O conflito não está registrado. Decidir e registrar: **A)** manter a foto da 1ª conclusão, como ACN novo e aviso ao dono; ou **B)** atualizar os itens de serviço ao concluir de novo. Nos dois casos, um teste que mude preço e custo entre reabrir e concluir e confira os valores gravados. Sugestão: A, por ser o desenho aprovado. |
| I2 | IMPORTANTE | `T/Tests/Feature/CompleteParityTest.php:67-228`; `T/Actions/RecordTabLedger.php:45` | Nenhum caso ativa o ajuste de sistema "Custo do serviço", único caminho em que a comissão usa o custo (`CommissionCalculator.php:84-85`). A dona pode ativá-lo (`Finance/Actions/UpdateCommissionAdjustment.php:26-29`). Um custo errado em `RecordTabLedger.php:45` passaria em todos os casos. Hoje o valor está certo, por leitura. | A paridade é a porta da F1 (ADR 0004, "Como validar"). Acrescentar um caso com 2 serviços e o ajuste `service_cost` ativo. |
| M1 | MENOR | `T/Actions/CloseTab.php:38,43`; `T/Actions/ReopenTab.php:47,51` | Chamadas direto, travam comanda e depois agendamento; "Concluir" e "Reabrir" travam agendamento e depois comanda (`CA/Actions/CompleteAppointment.php:38`, `CA/Actions/ReopenAppointment.php:48`). Hoje ninguém as chama direto em produção, então não há deadlock. | A T7 cria as rotas `close` e `reopen` (`03-tarefas.md:270`). Anotar lá que o agendamento é travado antes da comanda. |
| M2 | MENOR | `T/Actions/OpenTabForBooking.php:59-70`; `Sales/Actions/StoreTabItem.php:20-42` | Cada serviço faz 5 consultas de `Sales` (comanda, insert, itens, pagamentos, `fresh`), além do `ShowService`. O AC16 mede só `CloseTab` (`03-tarefas.md:225`) e não veria isso. | `.cursor/rules/03-performance.md` e `QueryBudgetTest`. Incluir na T5 um "Concluir" completo com 1 e com 3 serviços. |
| M3 | MENOR | `T/Actions/OpenTabForBooking.php:40-43` | Depois de reabrir, reatribuir e concluir, `tabs.staff_id` fica com o barbeiro anterior. A comissão vai para o atual. | Já previsto no ACN4 da T6 (`03-tarefas.md:249`). Sem ação agora; só não usar `tabs.staff_id` antes da T6. |

CRITICAL: 0 · IMPORTANTE: 2 · MENOR: 3.

## Perguntas do orquestrador

- **a) Reabrir e concluir de novo:** reusa os itens gravados; antes relia o catálogo. É o desenho escrito (`03-tarefas.md:126`), então não é desvio do executor nem um dos 24 casos do critério de parada. É, porém, mudança de número não registrada: I1.
- **b) Reatribuir depois de reabrir:** a comissão sai do `staff_id` do agendamento (`T/Actions/RecordTabLedger.php:42`), correto. `tabs.staff_id` fica velho até a T6 (M3). Os testes cobrem reatribuir antes da 1ª conclusão, não depois de reabrir.
- **c) Concorrência:** a trava no agendamento (`CA/Actions/CompleteAppointment.php:38`) serializa dois "Concluir"; o segundo acha a comanda fechada e recebe 409 (`:43-45`). Concluir e reabrir usam a mesma ordem. Entre comanda e agendamento, inversão só em chamada direta futura (M1). Risco anterior à T4: reatribuir (`Schedule/Actions/ReassignBookingRequest.php:32-33`) e cancelar série (`Orchestrator/AppointmentSeries/Actions/CancelAppointmentSeries.php:45,61`) travam tenant e depois agendamento, enquanto concluir trava o agendamento e insere linhas com chave estrangeira para o tenant; no MySQL isso pode dar deadlock. Já era assim com `revenue_entries`. Não verificado em execução: os testes usam SQLite (`backend/phpunit.xml:26`).
- **d) Atomicidade:** uma transação externa cobre tudo (`CA/Actions/CompleteAppointment.php:36`, `CA/Actions/ReopenAppointment.php:46`); as internas aninham. Falha no meio desfaz comanda, agendamento, receita e comissão. As recusas têm teste (`CompleteThroughTabTest.php:116,122`); falha forçada na gravação do razão não tem.
- **e) `LegacyCompletion`:** cópia fiel do `handle` de `HEAD`, sem a permissão, como pedido. A comparação usa `sole` e `assertSame` nas colunas exigidas e pega diferença de valor, salvo I2. As duas pontas usam as mesmas Actions de `Finance`, então a paridade não prova mudanças feitas nelas na T2. O `see_prices` do caso 21 só evita que `RedactMoneyForStaff` apague valores da resposta (`backend/app/Http/Middleware/RedactMoneyForStaff.php:57-60`); o razão não lê essa permissão. Não esconde erro de valor.
- **f) Autorização e tenant:** nada mais permissivo. `assertCanManage` e a checagem de dona não mudaram; `ReopenTab` repete a checagem (`T/Actions/ReopenTab.php:43`). `CloseTab` e `OpenTabForBooking` não checam permissão, como o desenho manda, e não têm rota. Isolamento em `CompleteThroughTabTest.php:127` e `ReopenThroughTabTest.php:100`.

## Conferências

- **Fronteiras:** só o `Orchestrator` cruza. `BookingRequest` lido direto em `T/Actions/OpenTabForBooking.php:45` segue o passo 1 da T4.
- **Escopo:** 9 arquivos criados e 2 editados, como a tarefa lista.
- **`CloseTab`:** abaixo do teto de 6 passos.
- **Rota pública, throttle, cache, i18n, migração:** n.a., nada disso no diff. Nenhum segredo no diff.

## Ciclo 1

Data: 24/12. Por leitura da árvore de trabalho, sem rodar testes. G1 e G2 do ciclo 0 recebidos: pint ok; 945 testes, 0 falhas, com `ArchitectureTest` e `QueryBudgetTest`. Isso confirma os 11 `✅` do ciclo 0. G1 e G2 do ciclo 1 ainda não chegaram.

### Veredito: **APROVADA**

Vale com o G1 e o G2 do ciclo 1 verdes: os testes novos foram lidos, não executados.

| Achado | Situação | Prova |
|---|---|---|
| I1 (decisão) | Resolvido | ACN15 em `03-tarefas.md:122`, com a diferença para o caminho antigo. |
| I1 (teste) | Resolvido | `ReopenThroughTabTest.php:70` (preço NULL, catálogo e custo alterados) e `:90` (2 serviços, percentuais diferentes, ajuste de custo). Conferem preço, custo, base, percentual e comissão contra números fixos; se o catálogo fosse relido, os dois falhariam. Conta refeita: base 7000, 41,1%, comissão 2877. |
| I2 | Resolvido | Caso 25 em `CompleteParityTest.php:228-234`, com o ajuste ativado pela API (`:395-401`). Custo zerado na comissão daria base 8000 em vez de 7000, e o caso falharia. |
| Pergunta b) | Resolvido | `ReopenThroughTabTest.php:117`: reatribui pela rota depois de reabrir; 1 comissão, do barbeiro atual, com o percentual dele. |
| M1 | Encaminhado | Nota no início da T7 em `03-tarefas.md`. |
| M2 | Encaminhado | Nota no início da T5, com a medida do "Concluir": 28 consultas, antes 12 (número recebido, não verificado). |
| M3 | Sem ação | ACN4 da T6. |
| Travas anteriores à T4 | Encaminhado | B-0028 em `docs/planos/bugs/README.md:39`, descrito como não reproduzido, o que é correto. |

**Fidelidade ao ADR:** o ACN15 é fiel. O ADR 0004 (`:52`) diz que a comanda volta a `open` "com itens e pagamentos", e preço e custo são colunas do item. O ADR não fala do catálogo alterado no meio; manter os valores é consequência do texto, não frase dele. O ACN15 separa o fato da diferença e se declara revisável.

**Clareza do aviso:** a diferença técnica está clara e correta. Falta o efeito para a dona (N1).

### Achado novo

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| N1 | MENOR | `docs/planos/comanda/03-tarefas.md:122`; `docs/planos/_registros/decisoes.md:143` | O ACN15 só existe no arquivo de tarefas; o registro de decisões, onde o dono é avisado, lista ACN1 a ACN14. O texto também não diz o efeito prático: corrigir o custo do serviço, reabrir e concluir de novo não corrige mais o número, e não há saída até o descarte de comanda da T7b (ACN9). | Incluir o ACN15 no registro de decisões, com essa frase, antes da conferência do dono que fecha a F1. Vale dizer também que regras e ajustes de comissão seguem relidos na nova conclusão; só preço e custo dos itens ficam. |

CRITICAL: 0 · IMPORTANTE: 0 · MENOR: 1 novo.

As Actions, o Data, `LegacyCompletion` e o diff de `CA/` não mudaram de comportamento no ciclo 1; não há regressão a apontar neles.
