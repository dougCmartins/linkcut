# Revisão da tarefa 0012 T11c — gates G5, G6 e G10

Revisão independente, somente leitura. Tarefa em `docs/planos/comanda/03-tarefas.md:372-427`.
Diff revisado: o não commitado sobre `016067e` (`git status --short`: 3 `M` em `backend/`, 1 arquivo novo, 1 `M` em `docs/planos/comanda/06-gates-tarefa-11c.md`).

**Veredito: APROVADA COM MENORES.** Nenhum achado BLOQUEANTE nem IMPORTANTE.
ACs: **4 ✅ / 0 ❌**. Achados: 0 CRITICAL, 0 IMPORTANTE, 5 MENOR.

## Tabela de ACs

| AC | Veredito | Prova (arquivo › método) |
|---|---|---|
| ACN16 (comportamento inalterado) | ✅ | `backend/src/Domain/Schedule/Tests/Feature/MarkBookingRequestCompletedTest.php › test_a_confirmed_appointment_of_today_is_completed` (`:44-64`: `completed`, `completed_at` não nulo, campos do retorno); `› test_an_appointment_of_another_day_is_refused_and_nothing_changes` (`:66-87`: amanhã e ontem → `INVALID_STATUS_TRANSITION`, status e `completed_at` relidos iguais); `› test_an_appointment_that_is_not_confirmed_is_refused` (`:89-114`: pendente, concluído e cancelado, HTTP 409); `› test_a_missing_or_foreign_appointment_is_not_found` (`:116-134`: id inexistente e de outro tenant → `BOOKING_REQUEST_NOT_FOUND`, o do outro tenant segue `confirmed`). Nas rotas: `backend/src/Domain/Orchestrator/CompleteAppointment/Tests/Feature/CompleteAppointmentTest.php › test_only_a_confirmed_appointment_of_today_can_be_concluded_and_only_once` (`:86-109`: 4 × 409 e receita do mês = 5000, valor absoluto) e `backend/src/Domain/Orchestrator/Tab/Tests/Feature/CompleteThroughTabTest.php › test_team_barber_completes_only_own_appointment_of_today` (`:136-163`: `[0,0,0]` linhas depois das recusas, `[1,1,1]` depois do sucesso — prova o "nada gravado" e a "mesma linha de receita e de comissão" em número absoluto, sem depender da paridade) |
| ACN17 (custo) | ✅ | `MarkBookingRequestCompletedTest.php › test_completing_reads_the_appointment_once_with_the_lock` (`:137-158`: `assertSame(1, …)` nos `select … from "booking_requests"`, `assertStringEndsWith('/* for update */', $selects[0])`, `assertSame(1, …)` nos `update "booking_requests"`); `backend/tests/Feature/QueryBudgetTest.php › test_closing_a_tab_reads_the_appointment_once` (`:551-573`: em volta de `CloseTab::handle`, 1 leitura e 1 escrita). Confere com a lista de SQL do G7 (`06-gates-tarefa-11c.md:70-89`, posições 5 e 6) |
| ACN18 (constância) | ✅ | `QueryBudgetTest.php › test_closing_costs_the_same_for_two_or_twenty_items_and_one_query_more_with_a_tab_discount` (`:575-613`): `assertSame($plainTwo, $plainTwenty)`, `assertSame($offTwo, $offTwenty)`, `assertSame($plainTwenty + 1, $offTwenty)`, `assertLessThanOrEqual(15, $offTwenty)`, e `assertSame(['plain-two' => 6000, 'plain-twenty' => 24000, 'off-two' => 5400, 'off-twenty' => 21600], $revenues)`. O assert de receita é exato e prova que o desconto de 10% entrou (serviço 5000 + N × 1000, conferido em `QueryBudgetTest.php:863-879` `openTabWithProducts`). "Os dois ≤ 15" sai por transitividade das três igualdades |
| ACN19 (os outros usos não mudam) | ✅ | `MarkBookingRequestCompletedTest.php › test_other_status_changes_do_not_check_the_date` (`:161-179`: pendente e confirmado de 2026-10-20 → aceito e cancelado). Recusar: existente `backend/src/Domain/Schedule/Tests/Feature/BookingRequestsTest.php › test_accepts_and_rejects_only_pending_requests` (`:67-83`, agendamentos de 2026-10-20, `reject` → 200 `rejected`). Reabrir: `CompleteAppointmentTest.php:77-80` (reopen bem-sucedido) e `:101` (reopen de confirmado → 409). No código, os quatro chamam com 3 argumentos: `AcceptBookingRequest.php:17`, `RejectBookingRequest.php:18`, `CancelBookingRequest.php:23`, `ReopenBookingRequest.php:18` → `$requiredDate` fica `null` |

## O que eu ataquei, um por um

### 1. A promessa de "nada mudou"

A inversão da ordem (status antes, data depois) **não é observável**. Caminhos conferidos:

- Tipo de exceção: as duas conferências de `ChangeBookingStatus.php:25` lançam a **mesma** `InvalidStatusTransitionException`, sem argumento e sem contexto (`backend/src/Domain/Schedule/Exceptions/InvalidStatusTransitionException.php:11-25`: mensagem fixa, `INVALID_STATUS_TRANSITION`, 409). O 404 continua `BookingRequestNotFoundException` (`ChangeBookingStatus.php:23`), o mesmo tipo da leitura que saiu.
- Caso em que as duas condições falham juntas: o `||` de `ChangeBookingStatus.php:25` curto-circuita no status; antes a data vinha primeiro. Saída idêntica (mesma classe, mesma mensagem, mesmo código, mesmo HTTP). Não há como distinguir.
- Log: `ChangeBookingStatus.php:36` continua fora da transação e só no sucesso; na recusa não sai log nem antes nem depois.
- `completed_at`: `ChangeBookingStatus.php:31` intocado.
- Evento: nenhum evento é despachado nesse caminho.
- Comparação de valor: `date` não tem cast em `backend/src/Domain/Schedule/Models/BookingRequest.php:27-41`, então é a mesma string `Y-m-d` comparada com `!==` contra o mesmo `$this->clock->today()->toDateString()`. A única diferença na origem do objeto é o `lockForUpdate()`, que não muda atributo.
- O que fica gravado quando uma das duas recusa: nada. A conferência está **dentro** do `DB::transaction` (`ChangeBookingStatus.php:22`) e **antes** do `update` (`:29`). Provado por `test_an_appointment_of_another_day_is_refused_and_nothing_changes` e, nas rotas, pelo `[0,0,0]` de `CompleteThroughTabTest.php:160`.

### 2. Os outros chamadores

`grep -rn "ChangeBookingStatus" backend/src backend/tests` (fora do próprio arquivo e do autoload do vendor) devolve exatamente **5** chamadores, nenhum outro: `AcceptBookingRequest.php:17`, `RejectBookingRequest.php:18`, `CancelBookingRequest.php:23`, `ReopenBookingRequest.php:18` (3 argumentos, sem data) e `MarkBookingRequestCompleted.php:23-28` (4 argumentos). Os quatro primeiros não aparecem no diff (`git diff --numstat -- backend/` lista só 3 arquivos). Nenhum ganhou conferência de data.

### 3. A trava

- A leitura que ficou é a travada: `ChangeBookingStatus.php:23`, `lockForUpdate()->find()`. A leitura simples de `MarkBookingRequestCompleted.php:25` sumiu (diff).
- Ordem dentro da transação: abre em `:22`, lê travado em `:23`, confere em `:25`, grava em `:29`. O risco (1) da tarefa está fechado.
- Chamador sem transação própria: não existe caminho em que a recusa deixe dado pela metade, porque a própria `ChangeBookingStatus` abre a transação. Os chamadores de produção de `MarkBookingRequestCompleted` são `CloseTab.php:33,73`, sempre dentro de `DB::transaction` (`CloseTab.php:41` e `:49`, e acima `CompleteAppointment.php:36`), então a trava já era detida pela transação externa (`CompleteAppointment.php:38`, `CloseTab.php:52`): **nenhuma ordem de trava nova, nenhuma aresta de deadlock nova**.
- Novidade sem efeito prático: no caminho de recusa por data, antes a exceção era lançada **antes** de qualquer trava; agora a linha é travada e o lock é solto no rollback. Como todo chamador de produção já segurava essa mesma linha, não muda contenção.

### 4. Os testes provam o que dizem?

Análise de mutação **estática** (não executei nada — ver "O que não verifiquei"):

| Mutação | Cai? | Qual teste |
|---|---|---|
| Tirar `($requiredDate !== null && $request->date !== $requiredDate)` de `ChangeBookingStatus.php:25` | **cai** | `test_an_appointment_of_another_day_is_refused_and_nothing_changes` (o de amanhã seria concluído → `$this->fail` em `:78`); também `CompleteAppointmentTest.php:86-109` e `CompleteThroughTabTest.php:136-163` |
| Devolver a leitura simples em `MarkBookingRequestCompleted` | **cai** | `test_completing_reads_the_appointment_once_with_the_lock` (2 `select`, e `$selects[0]` sem a marca da trava) e `test_closing_a_tab_reads_the_appointment_once`; e `test_closing_costs_…` estouraria o `assertLessThanOrEqual(15, 16)` |
| Tirar o `lockForUpdate()` de `ChangeBookingStatus.php:23` | **cai** | `test_completing_reads_the_appointment_once_with_the_lock`, no `assertStringEndsWith` de `:156` |
| Mover a conferência para **depois** do `DB::transaction` (risco 1 da tarefa) | **cai** | `test_an_appointment_of_another_day_is_refused_and_nothing_changes` (o `update` comitaria e o status voltaria `completed`) |
| Passar `$requiredDate` em `AcceptBookingRequest` ou `CancelBookingRequest` | **cai** | `test_other_status_changes_do_not_check_the_date` |
| Mover a conferência para **depois** do `update` mas **dentro** da transação | **não cai** | o rollback desfaz a gravação, então nenhum teste vê diferença. Mutação sem efeito observável: não é lacuna de prova, é equivalência |
| Trocar `assertSame` por `assertLessThanOrEqual` nas contagens de `test_closing_costs_…` | n.a. | os asserts já são `assertSame` entre contagens; o único teto frouxo (`:612`) é o exigido de propósito pela tarefa (`03-tarefas.md:421`) |

Asserts frouxos procurados e **não** encontrados: não há regex em lugar de igualdade; as contagens de consulta são comparadas entre si (`assertSame`), não contra teto, com a única exceção pedida pela tarefa; a receita é `assertSame` de um array inteiro com 4 valores exatos, que distingue os quatro cenários e prova o desconto; os `assertSame(1, count(...))` de leitura/escrita trazem o SQL na mensagem de falha. Nenhum teste novo se apoia só em estado interno nem mocka tudo — todos batem no banco e releem a linha (`reload()`, `MarkBookingRequestCompletedTest.php:189-195`).

### 5. G6 — isolamento por tenant

Sem achado. A leitura que ficou é `BookingRequest::query()` com o `TenantScope` global de `BelongsToTenant` (`backend/src/Domain/Tenant/Models/Concerns/BelongsToTenant.php:20`, `TenantScope.php:17-20`: `where tenant_id = ?`, falha fechado sem tenant). Agendamento de outro tenant dá 404 e não é alterado: `test_a_missing_or_foreign_appointment_is_not_found` (`:116-134`, o `assertSame(Confirmed, …)` de `:133` relê a linha no tenant dono). **Nenhuma escrita nova**: a única é o `update` já existente (`ChangeBookingStatus.php:29`), sobre modelo carregado pelo escopo e ainda protegido pelo guard de `updating` (`BelongsToTenant.php:41-46`). Não há `INSERT` novo, então a lição da 0012 T11 ("`INSERT` não tem `WHERE`") não se aplica aqui.

### 6. G10 — escopo

`git diff --numstat -- backend/` devolve exatamente 3 arquivos, e `git status --short` 1 novo:

- `backend/src/Domain/Schedule/Actions/ChangeBookingStatus.php` (+5/−3)
- `backend/src/Domain/Schedule/Actions/MarkBookingRequestCompleted.php` (+7/−9, só `use` e corpo)
- `backend/tests/Feature/QueryBudgetTest.php` (**+68/−0**: 2 `use` e 2 métodos, nenhum assert ou auxiliar existente tocado)
- `backend/src/Domain/Schedule/Tests/Feature/MarkBookingRequestCompletedTest.php` (novo)

`git diff -- backend/tests/ | grep -c '^-[^-]'` → **0**. Nenhum teste existente alterado nem afrouxado.
Proibidos conferidos e intocados: `CloseTab.php` (inclusive a `:52`), `Orchestrator/CompleteAppointment/*`, `LegacyCompletion.php`, `CompleteParityTest.php` e o provedor `fixtures`, `Finance/*`, `Sales/*`, `docs/adr/*`, `database/migrations/*`, `frontend/`. O único arquivo a mais no diff é `docs/planos/comanda/06-gates-tarefa-11c.md`, que o próprio G7 da tarefa manda anotar (`03-tarefas.md:427`) — não é fuga de escopo.

### 7. O aviso sobre a paridade

Confirmado no código: `LegacyCompletion.php:27` injeta e `:38` chama a **mesma** `MarkBookingRequestCompleted`, então os dois lados da paridade mudaram juntos e `CompleteParityTest` não poderia acusar esta mudança. (Detalhe: `LegacyCompletion.php:36` ainda faz a leitura simples própria, que é de teste e está congelada de propósito.)

A cobertura que **resta** é suficiente, porque não depende da paridade:
- os quatro testes diretos novos, que releem a linha do banco;
- os 409 de rota com **valor absoluto**: `CompleteAppointmentTest.php:86-109` (receita do mês = 5000 depois das recusas) e `CompleteThroughTabTest.php:136-163` (`[0,0,0]` e `[1,1,1]` de linhas de comanda/receita/comissão);
- a contagem de linhas de receita e comissão no sucesso, que é absoluta, não relativa ao legado.

Não falta teste para os ACs. O que falta é só o caso combinado (item MENOR-4 abaixo), que é provadamente equivalente.

## Achados

### BLOQUEANTE (CRITICAL)
Nenhum.

### IMPORTANTE
Nenhum.

### MENOR

1. **`docs/planos/bugs/README.md:55`** — o bug aberto B-0044 aponta a recusa por data em `backend/src/Domain/Schedule/Actions/MarkBookingRequestCompleted.php:26`. Essa linha hoje é parte do `return` (`MarkBookingRequestCompleted.php:23-28`); a conferência está em `ChangeBookingStatus.php:25`. Deveria apontar para o novo lugar (regra: toda afirmação sobre código tem `arquivo:linha` correto — `CLAUDE.md`, "Documentação de Apoio"). Efeito prático: quem for resolver o B-0044 procura no arquivo errado. Ponteiro igualmente vencido em `docs/planos/comanda/03-tarefas.md:106` (`:25-30`), `:274` e `:291` (`:26-30`). **Fora dos arquivos permitidos desta tarefa** — é ajuste da rotina de status, não motivo de reprovação.

2. **`backend/src/Domain/Schedule/Actions/ChangeBookingStatus.php:15`** — o docblock da classe segue dizendo "anything but the expected current status is refused", e agora a Action também recusa por data. Deveria citar a segunda condição, como o `@param` da `:18` e o comentário da `:24` já fazem (SoC e legibilidade, `.cursor/rules/01-philosophy.md`). Efeito prático: leitor da classe não descobre a conferência de data pelo resumo.

3. **`backend/src/Domain/Schedule/Tests/Feature/MarkBookingRequestCompletedTest.php:147-157`** — a técnica copiada de `backend/src/Domain/Orchestrator/Tab/Tests/Feature/CloseTabConcurrencyTest.php:219` registra também o `transactionLevel` de cada instrução, e o teste novo só guarda o SQL. Deveria registrar o nível e afirmar que a leitura travada roda com `transactionLevel() > 0`, que é a prova direta do risco (1) da tarefa ("a conferência tem de ficar dentro da transação"). Efeito prático: hoje a propriedade é provada **indiretamente** (pelo "nada gravado" de `:66-87`), o que é suficiente, mas uma refatoração que tire o `DB::transaction` de `ChangeBookingStatus.php:22` só seria pega por aquele outro teste.

4. **`backend/src/Domain/Schedule/Tests/Feature/MarkBookingRequestCompletedTest.php:66` e `:89`** — nenhum caso cobre as **duas** condições falhando juntas (de outro dia **e** não `confirmed`): `:70-71` usa confirmados de outro dia, `:94-96` usa não confirmados de hoje. Deveria ter um caso (ex.: pendente de amanhã) porque é exatamente onde a inversão de ordem poderia aparecer. Efeito prático: **nenhum** — por inspeção de `ChangeBookingStatus.php:25` o `||` curto-circuita no status e as duas condições lançam a mesma exceção sem payload (`InvalidStatusTransitionException.php:11-25`), então os dois caminhos são indistinguíveis. Fica como lacuna de prova, não de comportamento.

5. **`backend/src/Domain/Schedule/Actions/MarkBookingRequestCompleted.php:27`** — `clock->today()` passou a ser avaliado **antes** da leitura do agendamento, então o caminho de 404 paga a leitura do fuso que antes não pagava. Era o risco (2) declarado na tarefa (`03-tarefas.md:426`) e a resposta não muda. Alcance real, medido por inspeção: em requisição HTTP o fuso vem do middleware (`backend/src/Domain/Tenant/Middleware/ResolveTenant.php:73` e `ResolveTenantFromSlug.php:26` chamam `set($id, $timezone)`), então custa **0** consulta; só contextos de `CurrentTenant::run()` pagam 1, porque `run()` zera o fuso (`backend/src/Domain/Tenant/Context/CurrentTenant.php:63`) e aí `TenantClock.php:33` vai ao banco. Nenhum teste mede consulta no caminho de 404. Efeito prático: desprezível; registro porque o teto de 15 ficou sem folga com desconto.

## O que eu NÃO verifiquei (explícito)

- **Não executei nada.** Os limites desta revisão restringem o Bash a `git diff`, `git log`, `git show`, `ls` e `grep`, então **não rodei** `php artisan test`, `pint`, nenhuma sonda e **nenhuma mutação em cópia fora do repositório**. A tabela de mutações acima é raciocínio estático sobre o código e os asserts, não execução. Quem quiser a prova executada do ACN17 ("devolver a leitura da `:25` e mostrar a falha") ainda precisa rodá-la.
- **Os números dos gates são os recebidos**, não re-medidos por mim: G1 (pint), G2 (1262 testes / 6815 asserções / 0 falhas), G4 (`composer audit`), G7 (14/14/15/15/15/15) e o "0 linhas removidas em `backend/tests/`" eu reconferi só este último (`git diff -- backend/tests/ | grep -c '^-[^-]'` → 0) e o escopo do diff (`git diff --numstat`, `git status --short`). As contagens de consulta em si **não verificadas por medição independente** — apenas conferidas contra a lista de SQL de `06-gates-tarefa-11c.md:70-89`, que é coerente com o corte.
- **Comportamento em MySQL (REPEATABLE READ)**: a suíte roda em SQLite (`backend/phpunit.xml`), onde `lockForUpdate` é inerte e só aparece via a gramática de teste. O risco (3) da tarefa (a leitura simples que saiu era a primeira leitura sem trava do `handle`) **não foi exercitado**; vale o roteiro manual `docs/planos/comanda/08-roteiro-mysql-travas.md`.
- **G8/G9 e frontend**: fora desta revisão (sem tela no diff; `frontend/` vazio no diff).
- Se o teto de 15 deve valer para a rota inteira e não só para `CloseTab::handle` segue sendo pergunta aberta do dono (`03-tarefas.md:400`): esta tarefa não responde e eu não avaliei.

## Estado do repositório depois da revisão

Nenhum arquivo de código lido foi alterado. `git status --short` ao final: os mesmos 3 `M` em `backend/`, o arquivo novo de teste e o `M` em `06-gates-tarefa-11c.md`; o único acréscimo é este parecer, em `docs/planos/comanda/07-revisao-tarefa-11c.md`.
