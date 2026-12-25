# Revisão independente da T1 (domínio Cashier) — G5, G6 e G10

**Veredito atual (2ª rodada): APROVADA.** A1 a A5 resolvidos, 5 ACs ✅, nenhum achado novo na T1 e uma observação para a T3b.
Veredito da 1ª rodada: REPROVADA, por A1.

Revisado: `backend/database/migrations/2026_12_26_100000_create_cashier_tables.php` e `backend/src/Domain/Cashier/` (não commitados, `git status --short`). `Cx` = `backend/src/Domain/Cashier`.

## 2ª rodada
Comando rodado: `php artisan test --filter='Cash|ArchitectureTest'` → `Tests: 20 warnings, 4 passed (80 assertions)`, nenhuma falha. Os avisos são os mesmos `file_get_contents(...)` da 1ª rodada, que também aparecem em `TabModelTenantTest`, do `Sales`.

| Achado | Situação | Evidência |
|---|---|---|
| A1 IMPORTANTE | Resolvido | `Cx/Support/CashSessionMapper.php:15` e `CashMovementMapper.php:12`, no padrão de `ProductMapper`; nenhum model importa Data nem tem `toData()`; as Actions que devolvem Data usam os mappers; todos os campos foram mantidos |
| A2 MENOR | Resolvido | o comentário de `Cx/Actions/CloseCashSession.php:17-21` exige a trava como primeira leitura da transação e explica por quê. Cumprir é da T4 |
| A3 MENOR | Resolvido | `Cx/Actions/DeleteCashMovement.php:19,36` recebe e registra `user_id`; `CashSessionLifecycleTest` › `test_removal_logs_who_removed_the_movement` confere o contexto inteiro do log; contrato atualizado em `03-tarefas.md:133,258` |
| A4 MENOR | Resolvido | `CashSessionLifecycleTest` › `test_opening_and_movement_record_every_field` confere linha e retorno, com valores distintos por campo; `CashSessionConcurrencyTest` › `test_finders_lock_the_session_only_when_asked` cobre as duas leituras, com e sem trava |
| A5 MENOR | Resolvido | `session()` saiu de `Cx/Models/CashMovement.php`; nenhuma referência restante (grep em `Cx`) |

**Regressões:** nenhuma encontrada. Travas, ordem trava → escrita, conversão da única, escopo por tenant, migration e fronteiras seguem como na 1ª rodada; os testes dos ACs continuam com as mesmas conferências, e as chamadas de `DeleteCashMovement` nos testes passam o usuário.

**Observação para a T3b (não é achado da T1; não foi apontada na 1ª rodada):** `DeleteCashMovement.php:21` lê o movimento sem trava antes de travar o caixa (`:22`). A remoção em si está protegida (`:29`). Mas, no isolamento padrão do MySQL, essa leitura fixa a fotografia da transação: se `RemoveCashMovement` montar o `CashierData` dentro da mesma transação, a resposta pode omitir um movimento confirmado durante a espera. O dado gravado não é afetado. Basta chamar `ShowCurrentCashier` depois da transação.

**Não verificado na 2ª rodada:** MySQL real, conexões simultâneas, pint e a suíte completa. Vale também o que está listado no fim da 1ª rodada.

---

# 1ª rodada
As linhas citadas abaixo são as do código daquela rodada.

Comando rodado: `php artisan test --filter='Cash|ArchitectureTest'` → `Tests: 17 warnings, 4 passed (73 assertions)`, nenhuma falha. Os 17 avisos são de `file_get_contents(...)`, com a mensagem truncada na saída; `TabModelTenantTest`, do `Sales`, dá o mesmo aviso neste ambiente, logo não vem da T1.

## ACs (G5; continuam válidos na 2ª rodada)
| AC | Código | Teste | Falharia sem a regra? | |
|---|---|---|---|---|
| AC2 (domínio) | única na migration `:42`; `Cx/Actions/OpenCashSession.php:20-33` | `CashSessionUniqueTest` › `test_database_refuses_two_open_sessions_of_a_tenant`, `test_closed_sessions_pile_up_and_another_tenant_opens`, `test_opening_with_an_open_session_is_refused` | Sim: sem a única, a segunda linha entra; sem o `catch`, sai outra exceção; código e status são conferidos (`:91`) | ✅ |
| AC5 | `Cx/Support/CashSessionTotals.php:14-28` | `CashSessionTotalsTest` › os 2 métodos; `CashSessionLifecycleTest` › `test_close_records_expected_difference_and_carry_over` | Sim: cada parcela tem ordem de grandeza própria; negativo exato (−800) | ✅ |
| AC19 (modelo) | `BelongsToTenant` em `Cx/Models/CashSession.php:19` e `CashMovement.php:16` | `CashModelTenantTest` › `test_models_are_scoped_by_tenant`, `test_actions_do_not_reach_another_tenant` | Sim: B tem caixa fechado, aberto e movimento; as linhas de B são comparadas antes e depois (`:68,85`) | ✅ |
| AC20 (trava pedida) | `StoreCashMovement.php:19`, `DeleteCashMovement.php:21`, `CloseCashSession.php:21`, `ReopenCashSession.php:20` | `CashSessionConcurrencyTest` › `test_ten_openings_leave_one_open_session`, `test_writes_read_the_session_with_a_lock` (4 casos) | Sim: sem `lockForUpdate` a marca não aparece; a ordem leitura → escrita é conferida (`:93-97`) | ✅ |
| AC21 | imports só de `Cashier` e `Tenant` | `ArchitectureTest` (2 métodos, arquivo não alterado) | Sim | ✅ |

Total: 5 ✅ / 0 ❌. Os testes de apoio de R3, R4 e R5 existem com os nomes exigidos.

## Conferência dirigida
- **Isolamento (G6): ✅.** Toda consulta sai dos models; sem `withoutTenantScope` nem `DB::table`. A soma do fechamento passa por `toBase()` da relação, que aplica os escopos (`Relation.php:406-409`, `Eloquent/Builder.php:2012-2015` do framework).
- **Trava → escrita: ✅.** Remover lê o movimento antes da trava, mas confere as linhas apagadas depois dela (`DeleteCashMovement.php:27-30`): a segunda de duas remoções simultâneas recebe 404.
- **Violação da única.** Convertida em `OpenCashSession.php:31` e `ReopenCashSession.php:49`; o framework reconhece o erro 1062 (`MySqlConnection.php:80-83`). No InnoDB esse erro desfaz só o comando, e a transação de quem chama continua ativa. As duas Actions lançam sem ter gravado nada antes, então deixar a exceção sair da `DB::transaction` basta. Leitura e conhecimento do InnoDB, não execução em MySQL.
- **Colunas com sinal: ✅.** `expected_in_cents` e `difference_in_cents` são `integer()` (migration `:33,35`).
- **Transação: ✅.** Nenhum `DB::` fora dos testes (grep em `Cx`).
- **Logs: ✅ quanto a dado pessoal.** Só ids, tipo, instante e centavos; `note`, `closing_note` e `description` ficam fora.
- **Migration em MySQL (leitura).** Colunas, índices e `down()` batem com o contrato; nomes de índice abaixo de 64 caracteres; `timestamp` não nulo sem padrão já é usado em `2026_12_14_100000_create_ownership_transfers_table.php:29`; a imagem é `mysql:8.0` (`docker-compose.yml:28`). Nada incompatível encontrado.

## Achados
### A1 — IMPORTANTE — conversão model → Data dentro do model
- **Onde:** `Cx/Models/CashSession.php:75-97` e `Cx/Models/CashMovement.php:48-62` (`toData()`).
- **Regra:** `.cursor/rules/laravel-backend.md:9` ("Quem lê o model é a Action do próprio domínio. Ela monta `new ClientData(...)`"), repetida na lista de conferência (`:640`); o papel do model é "Entidade, relacionamentos, scopes" (`:602`).
- **Prática vizinha:** 9 classes em `Support/` fazem isso, como `backend/src/Domain/Catalog/Support/ProductMapper.php:13` e `backend/src/Domain/Team/Support/StaffDataMapper.php:13`. Nenhum model de outro domínio tem `toData()` (grep em `src/Domain`). `TabData::fromModels` é outra exceção, também contra a regra, e não serve de molde.
- **Deveria:** `Cx/Support/CashSessionMapper.php` e `CashMovementMapper.php` com `toData()` estático, chamados pelas Actions; models sem `use Domain\Cashier\Data\...`. Corrigir agora evita que as leituras da T4 repitam o padrão.

### A2 — MENOR — a soma do fechamento depende de a trava ser a primeira leitura da transação
- **Onde:** `Cx/Actions/CloseCashSession.php:16,26,55`.
- **O que está:** a soma dos movimentos é leitura sem trava. No isolamento padrão do MySQL (o projeto não define outro em `backend/config/database.php`), uma leitura comum feita por quem chama antes da trava fixa a fotografia dos dados; um movimento confirmado durante a espera ficaria fora do previsto.
- **Deveria:** o comentário da classe dizer que nada é lido na transação antes da trava. O passo 1 da T4 já segue essa ordem; conferir na revisão da T4.

### A3 — MENOR — remoção de movimento sem autor no log
- **Onde:** `Cx/Actions/DeleteCashMovement.php:32-37`.
- **O que está:** sem `user_id`, ao contrário dos outros quatro eventos. A linha some do banco, então o log é o único rastro (`02-spec.md`, seção 6: "fica no log"), e `.cursor/rules/02-backend.md` (seção 3) pede o id de usuário como contexto.
- **Deveria:** receber o usuário. A assinatura `handle(int $id)` é a do contrato: a mudança é decisão do orquestrador, e a T3b não pode editar `Cashier/*`.

### A4 — MENOR — campos gravados sem teste com valor
- **Onde:** `Cx/Actions/StoreCashMovement.php:25-28`, `OpenCashSession.php:24-28`, `FindCashSession.php:17-19`, `FindOpenCashSession.php:16-18`.
- **O que está:** todos os testes usam `staff_id` e `one_off_expense_id` nulos; `note`, `opened_by`, `opened_at` e `occurred_on` não são conferidos; `lock: true` das duas leituras não é exercitado. Trocar ou esquecer um desses campos passaria.
- **Deveria:** um teste que grava e relê todos os campos, e os dois `lock: true` no teste da trava. Não era exigido pela tabela da T1.

### A5 — MENOR — relação sem uso
- **Onde:** `Cx/Models/CashMovement.php:42-46` (`session()`).
- **O que está:** nenhuma chamada em `Cx`. `.cursor/rules/08-pitfalls.md` (seção 2) pede para não manter o que não tem uso.
- **Deveria:** sair, ou entrar com a tarefa que precisar dela.

Contagem da 1ª rodada: 0 CRITICAL, 1 IMPORTANTE, 4 MENOR.

## Não verificado
- Migration e travas em MySQL real: só leitura; os testes rodam em SQLite, que não trava linha.
- Duas conexões simultâneas abrindo, fechando ou reabrindo.
- "Dentro de transação" do AC20: é da T3b e da T4.
- G1 (pint) e a suíte completa (G2): com o outro agente.
- "Falharia sem a regra?" foi respondido por leitura; o código não foi alterado para testar.
