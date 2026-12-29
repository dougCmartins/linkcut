# Comanda (0012) — roteiro das travas em MySQL, com duas conexões

**Ainda não executado.** Para o dono rodar no ambiente local. Os testes automáticos usam SQLite, que não tem trava de
linha: provam que a trava é pedida e em que ordem (`CloseTabConcurrencyTest`), não que uma conexão espera a outra.
Origem: M6 da `07-revisao-tarefa-6.md` e M1 da `07-revisao-tarefa-4.md`. **Não rodar em produção.**

O que se espera do código da T7:
- somar e remover item trava só a linha da comanda; itens e pagamentos só são travados ao fechar (`FindTab`, parâmetro `lockLines`);
- fechar e reabrir travam o agendamento e depois a comanda, tanto pela agenda quanto pelas rotas novas.

## Preparação
1. `make up` e, se o banco estiver vazio, `make migrate` e `make seed`.
2. Pelo painel, com uma conta de dona, deixe **4 atendimentos confirmados de hoje**, sem comanda aberta, e **1 produto ativo**.
   Rode tudo no mesmo dia: só atendimento de hoje pode ser concluído.
3. Abra dois terminais, **A** e **B**, cada um com `docker compose exec backend php artisan tinker`.
4. Abra um terceiro, **C**, com `docker compose exec mysql mysql -u root -p` (a senha local está no `docker-compose.yml`) e `USE linkcut;`.
5. Em **A** e em **B**, cole o bloco abaixo, trocando `EMAIL_DA_DONA`:

```php
use Illuminate\Support\Facades\{Auth, DB};
use Domain\Orchestrator\Tab\Actions\{AddTabItem, OpenWalkInTab};
use Domain\Orchestrator\Tab\Data\{AddTabItemData, OpenWalkInTabData};
use Domain\Orchestrator\CompleteAppointment\Actions\CompleteAppointment;
use Domain\Sales\Data\TabIdData;
use Domain\Sales\Enums\TabItemKind;
use Domain\Schedule\Data\BookingRequestIdData;

$owner = Domain\Identity\Models\User::where('email', 'EMAIL_DA_DONA')->firstOrFail();
Auth::setUser($owner);
app(Domain\Tenant\Context\CurrentTenant::class)->set($owner->tenant_id);
$product = Domain\Catalog\Models\Product::where('is_active', true)->firstOrFail()->id;
$add = fn (int $tab) => app(AddTabItem::class)->handle(new TabIdData(id: $tab), new AddTabItemData(kind: TabItemKind::Product, ref_id: $product));
$complete = fn (int $booking) => app(CompleteAppointment::class)->handle(new BookingRequestIdData(id: $booking));
$bookings = Domain\Schedule\Models\BookingRequest::where('status', 'confirmed')->where('date', app(Domain\Tenant\Context\TenantClock::class)->today()->toDateString())->orderBy('id')->pluck('id')->all();
```

Confira que `$bookings` mostra os mesmos 4 ids nos dois terminais e guarde-os: a lista não muda depois de colada.

Como ler o resultado: `DB::beginTransaction()` segura a transação do terminal até `DB::commit()`. "Espera" quer dizer que o
terminal fica parado, sem devolver o cursor. Deadlock é o erro **1213**; espera longa demais (50 s) é o erro **1205**, então
faça o `commit` do outro terminal antes disso. Depois de um erro, rode `DB::rollBack()` nos dois antes de repetir.

Para ver as travas de momento, em **C**:

```sql
SELECT thread_id, object_name, index_name, lock_type, lock_mode, lock_status, lock_data
FROM performance_schema.data_locks WHERE object_schema = 'linkcut' ORDER BY thread_id, object_name;
```

## 1. Dois `AddTabItem` em comandas novas
Em **A**: `$tabA = app(OpenWalkInTab::class)->handle(new OpenWalkInTabData)->id;`
Em **B**: `$tabB = app(OpenWalkInTab::class)->handle(new OpenWalkInTabData)->id;`

| Passo | Terminal | Comando | Esperado |
|---|---|---|---|
| 1 | A | `DB::beginTransaction(); $add($tabA);` | volta na hora |
| 2 | B | `DB::beginTransaction(); $add($tabB);` | volta na hora, **sem esperar A** |
| 3 | C | consulta das travas | em `tab_items`, nenhuma linha com `GAP` no `lock_mode` |
| 4 | A e B | `DB::commit();` | sem erro; 1 item em cada comanda |

**Prova contrária (opcional), em SQL:** mostra o problema que a T7 evita. Abra outras duas conexões MySQL (D e E) e crie mais
duas vendas avulsas, `T1` e `T2`, as últimas da tabela e sem itens. Troque também `TENANT` pelo id da barbearia.

| Passo | Conexão | Comando |
|---|---|---|
| 1 | D | `START TRANSACTION; SELECT * FROM tab_items WHERE tab_id = T1 FOR UPDATE;` |
| 2 | E | `START TRANSACTION; SELECT * FROM tab_items WHERE tab_id = T2 FOR UPDATE;` |
| 3 | D | `INSERT INTO tab_items (tenant_id, tab_id, kind, name, list_price_in_cents, charged_in_cents) VALUES (TENANT, T1, 'product', 'x', 1, 1);` (espera) |
| 4 | E | o mesmo `INSERT`, com `T2` → uma das duas recebe o erro 1213 |
| 5 | D e E | `ROLLBACK;` |

## 2. "Concluir" com `AddTabItem` na mesma comanda
Abra antes a comanda do primeiro e do segundo atendimento, em **A**:

```php
$tabs = array_map(fn (int $id) => app(Domain\Orchestrator\Tab\Actions\OpenTabFromAgenda::class)->handle(new BookingRequestIdData(id: $id))->tab->id, array_slice($bookings, 0, 2));
```

Anote os dois ids e, em **B**, defina `$tabs = [ID1, ID2];`.

**2a. O item chega primeiro**

| Passo | Terminal | Comando | Esperado |
|---|---|---|---|
| 1 | A | `DB::beginTransaction(); $add($tabs[0]);` | volta na hora |
| 2 | B | `$complete($bookings[0])->price_in_cents;` | **espera** A |
| 3 | A | `DB::commit();` | B termina, e o valor **inclui o produto** |

**2b. O "Concluir" chega primeiro**

| Passo | Terminal | Comando | Esperado |
|---|---|---|---|
| 1 | A | `DB::beginTransaction(); $complete($bookings[1])->price_in_cents;` | volta na hora |
| 2 | B | `$add($tabs[1]);` | **espera** A |
| 3 | A | `DB::commit();` | B recebe `TabClosedException` ("comanda fechada"); nenhum item novo |

Depois de 2a e 2b, a receita tem de bater com os itens. Em **C** (esperado: nenhuma linha):

```sql
SELECT t.id, r.price_in_cents, SUM(i.charged_in_cents) AS items
FROM tabs t JOIN revenue_entries r ON r.tenant_id = t.tenant_id AND r.tab_id = t.id
JOIN tab_items i ON i.tab_id = t.id
WHERE t.status = 'closed' AND t.discount_in_cents = 0 AND i.kind <> 'tip'
GROUP BY t.id, r.price_in_cents HAVING r.price_in_cents <> items;
```

## 3. Dois "Concluir" na mesma barbearia
Atendimentos diferentes, os dois sem comanda aberta.

| Passo | Terminal | Comando | Esperado |
|---|---|---|---|
| 1 | A | `DB::beginTransaction(); $complete($bookings[2])->price_in_cents;` | volta na hora |
| 2 | B | `DB::beginTransaction(); $complete($bookings[3])->price_in_cents;` | volta na hora; **se esperar, anote** e rode a consulta das travas em C |
| 3 | A e B | `DB::commit();` | sem erro 1213; 1 receita e 1 comissão para cada um |

Se B esperar, a causa provável é a trava pelo índice de `tenant_id` ou pelo intervalo do índice de `tab_id`. A coluna
`index_name` da consulta diz qual; confira com o passo 4.

## 4. Índice das leituras com trava
Em **C**, com `TAB` e `TENANT` de uma comanda com itens:

```sql
EXPLAIN SELECT * FROM tabs WHERE id = TAB AND tenant_id = TENANT FOR UPDATE;
EXPLAIN SELECT * FROM tab_items WHERE tab_id = TAB AND tenant_id = TENANT ORDER BY id FOR UPDATE;
EXPLAIN SELECT * FROM tab_payments WHERE tab_id = TAB AND tenant_id = TENANT ORDER BY id FOR UPDATE;
```

| Tabela | Coluna `key` esperada | Problema se vier |
|---|---|---|
| `tabs` | `PRIMARY` | outro índice |
| `tab_items` | índice de `tab_id` (`tab_items_tab_id_index`) | índice de `tenant_id`, `PRIMARY` ou `index_merge`: trava linhas de outras comandas |
| `tab_payments` | índice de `tab_id` (`tab_payments_tab_id_index`) | o mesmo |

O MySQL escolhe o índice pela quantidade de linhas: com a tabela quase vazia o resultado não vale. Rode com pelo menos
algumas centenas de itens, em mais de uma barbearia, e `ANALYZE TABLE tabs, tab_items, tab_payments;` antes.

Aproveite para ver a lista "fechadas da data", que filtra por `closed_at` e hoje não tem índice próprio
(ela usa o de `tenant_id, status, date` e percorre as fechadas da barbearia):

```sql
EXPLAIN SELECT * FROM tabs WHERE tenant_id = TENANT AND status = 'closed'
AND closed_at >= '2026-12-29 03:00:00' AND closed_at < '2026-12-30 03:00:00' ORDER BY id DESC;
```

## Resultado (preencher)
| Caso | Data | Resultado | Observação |
|---|---|---|---|
| 1 | | | |
| 2a | | | |
| 2b | | | |
| 3 | | | |
| 4 | | | |

Qualquer 1213, ou espera onde a tabela diz "na hora", vira bug em `docs/planos/bugs/README.md` antes de a tela das comandas (T8) ir para produção.
