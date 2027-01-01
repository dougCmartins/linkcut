# Performance (G7) da tarefa 0012 T12 (comanda)

Medido em 01/01/2027 sobre `ee21960` mais o diff da T12 não commitado (depois) e sobre um worktree limpo de `ee21960` (antes, medição própria), SQLite em memória. Só consultas; nenhum tempo foi medido.

## Veredito

**G7: ✅ para a T12, com ressalva.** A T12 não acrescentou consulta ao `CloseTab::handle`: no cenário de referência do AC16 (1 serviço + 19 produtos) são 14 sem desconto e 15 com desconto, com o mesmo SQL antes e depois. As rotas novas são constantes.

**Ressalva (anterior à T12):** o teto de 15 do ADR 0004 **não vale para comanda de 20 itens com 2 ou mais serviços cobrados** (16 ou mais sem desconto). O `CalculateCommission` busca o percentual linha a linha.

## Consultas

| Cenário (fechamento de 20 itens, `CloseTab::handle`) | Consultas antes | Consultas depois | Teto | Resultado |
|---|---|---|---|---|
| 1 serviço, sem desconto | 14 | 14 | 15 | ✅ |
| 1 serviço, desconto de 10% | 15 | 15 | 15 | ✅ folga 0 |
| Barbeiro reatribuído | 14 | 14 | 15 | ✅ |
| Barbeiro reatribuído, com desconto | 15 | 15 | 15 | ✅ folga 0 |
| Com gorjeta | 14 | 14 | 15 | ✅ |
| Com gorjeta e desconto | 15 | 15 | 15 | ✅ folga 0 |
| Serviço único em cortesia | 14 | 14 | 15 | ✅ |
| Serviço único em cortesia, com desconto | 15 | 15 | 15 | ✅ folga 0 |
| 1 serviço cobrado + 1 em cortesia | 16 | 14 | 15 | ✅ (a T12 melhorou) |
| 1 serviço cobrado + 1 em cortesia, com desconto | 17 | 15 | 15 | ✅ folga 0 (a T12 melhorou) |
| 2 serviços cobrados | 16 | 16 | 15 | ❌ anterior à T12 |
| 2 serviços cobrados, com desconto | 17 | 17 | 15 | ❌ anterior à T12 |
| 3 serviços cobrados (sem / com desconto) | 18 / 19 | 18 / 19 | 15 | ❌ anterior à T12 |
| 5 serviços cobrados (sem / com desconto) | 22 / 23 | 22 / 23 | 15 | ❌ anterior à T12 |
| 20 serviços cobrados (sem / com desconto) | 52 / 53 | 52 / 53 | 15 | ❌ anterior à T12 |

Sem regra de comissão cadastrada, cada serviço cobrado a mais custa 2 `select` em `commission_rules` (do barbeiro e geral). O `QueryBudgetTest` só cobre 1 serviço, por isso não pega. Correção e decisão ficam fora desta medição.

| Rota nova ou alterada (requisição HTTP inteira) | Antes | 2 itens | 20 itens | 50 itens | Resultado |
|---|---|---|---|---|---|
| `PATCH sales/tabs/{id}/items/{itemId}` cortesia | não existia | 11 | 11 | 11 | ✅ constante |
| `PATCH ...` desconto do item | não existia | 11 | 11 | 11 | ✅ constante |
| `PATCH ...` valor do item | não existia | 11 | 11 | 11 | ✅ constante |
| `PUT sales/tabs/{id}/discount` percentual | não existia | 10 | 10 | 10 | ✅ constante |
| `PUT ...` em centavos | não existia | 10 | 10 | 10 | ✅ constante |
| `POST sales/tabs/{id}/items` gorjeta | não aceitava gorjeta | 10 | 10 | 10 | ✅ constante |

As rotas novas não têm teste de orçamento no `QueryBudgetTest` (achado menor: nada impede uma regressão futura).

## Outras medidas

| Medida | Base | Agora | Veredito |
|---|---|---|---|
| `QueryBudgetTest` (suíte) | 32 testes, 189 asserções (`06-gates-tarefa-11c.md`) | 32 passaram, 189 asserções | ✅ |
| `test_closing_a_twenty_item_tab_stays_within_budget` | passa | passa (14 pela sonda) | ✅ |
| k6 (p95 público 21 ms, horários livres 15 ms) | `docs/performance.md` | n.a. | nenhuma rota pública no diff |
| Lighthouse (celular >= 93, CLS ~ 0) | `docs/performance.md` | n.a. | nada em `frontend/` |

Prova do n.a.: `git diff --stat` e `git status --short` listam 14 arquivos, todos em `backend/`; as duas rotas novas estão no grupo `auth:api` + `tenant`, prefixo `sales/tabs` (`backend/src/Domain/Orchestrator/Tab/Routes/api.php:8`). Nenhuma carga foi rodada.

## Como repetir

- Suíte: `cd backend && php artisan test --filter=QueryBudgetTest`.
- Contagens: sonda fora do repositório, cópia do `QueryBudgetTest.php` (classe `TmpBudgetProbeTest`) com testes a mais, `DB::listen` em volta de `CloseTab::handle` ou da requisição, `forgetScopedInstances` antes. Comando: `PROBE_OUT=<dir> vendor/bin/phpunit -c phpunit.xml --filter test_probe <scratchpad>/g7/TmpBudgetProbeTest.php`.
- Antes: `git worktree add /tmp/linkcut-base-t12 HEAD`, `vendor/` copiado, `APP_KEY` descartável por variável de ambiente (sem `.env`); worktree removido depois. O `artisan test` da base deu 32 avisos (`file_get_contents`, worktree sem `.env`) e 189 asserções.

## Não medido

- Tempo de resposta, MySQL e travas reais (o SQLite não trava; a sonda só marca onde o builder pede `for update`).
- Fechamento com regras de comissão cadastradas, comanda avulsa (sem agendamento) e várias cortesias sem nenhum serviço cobrado.

## SQL do pior cenário de referência (1 serviço, com desconto: 15)

Na ordem. `/* for update */` é a marca da trava. Só o `insert` em lote está abreviado.

```sql
-- 1
select * from "tabs" where "tabs"."id" = ? and "tabs"."tenant_id" = ? limit 1 /* for update */;
-- 2
select * from "tab_items" where "tab_id" = ? and "tab_items"."tenant_id" = ? order by "id" asc /* for update */;
-- 3
select * from "tab_payments" where "tab_id" = ? and "tab_payments"."tenant_id" = ? order by "id" asc /* for update */;
-- 4
select "timezone" from "tenants" where "tenants"."id" = ? limit 1;
-- 5
select * from "booking_requests" where "booking_requests"."id" = ? and "booking_requests"."tenant_id" = ? limit 1 /* for update */;
-- 6
update "booking_requests" set "status" = ?, "completed_at" = ?, "updated_at" = ? where "id" = ?;
-- 7
update "tabs" set "status" = ?, "closed_at" = ?, "closed_by" = ?, "staff_id" = ?, "subtotal_in_cents" = ?, "tip_in_cents" = ?, "discount_in_cents" = ?, "total_in_cents" = ?, "updated_at" = ? where "tabs"."id" = ? and "tabs"."tenant_id" = ?;
-- 8
insert into "tab_items" ("charged_in_cents", "cost_in_cents", "created_at", "discount_in_cents", "id", "is_courtesy", "kind", "list_price_in_cents", "name", "quantity", "ref_id", "tab_discount_share_in_cents", "tab_id", "tenant_id", "updated_at") values (...) /* uma tupla por item, em lote */ on conflict ("id") do update set "tab_discount_share_in_cents" = "excluded"."tab_discount_share_in_cents", "updated_at" = "excluded"."updated_at";
-- 9
select * from "revenue_entries" where ("tab_id" = ?) and "revenue_entries"."tenant_id" = ? limit 1;
-- 10
insert into "revenue_entries" ("tab_id", "booking_request_id", "date", "time", "client_name", "service_name", "price_in_cents", "cost_in_cents", "tenant_id", "updated_at", "created_at") values (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?);
-- 11
select * from "commission_rules" where "service_id" = ? and "staff_id" = ? and "starts_on" <= ? and "commission_rules"."tenant_id" = ? order by "starts_on" desc, "id" desc limit 1;
-- 12
select * from "commission_rules" where "service_id" = ? and "staff_id" is null and "starts_on" <= ? and "commission_rules"."tenant_id" = ? order by "starts_on" desc, "id" desc limit 1;
-- 13
select * from "commission_adjustments" where "active" = ? and "starts_on" <= ? and ("staff_id" is null or "staff_id" = ?) and "commission_adjustments"."tenant_id" = ? order by "id" asc;
-- 14
select * from "commission_entries" where ("tab_id" = ?) and "commission_entries"."tenant_id" = ? limit 1;
-- 15
insert into "commission_entries" ("tab_id", "booking_request_id", "staff_id", "date", "base_in_cents", "percent", "adjustments_json", "amount_in_cents", "tenant_id", "updated_at", "created_at") values (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?);
```
