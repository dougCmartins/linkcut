# Comanda (0012) — ensaio local da conferência da F1

**Não é produção.** Ensaio local, com dados de demonstração, pedido pelo dono em 26/12 no lugar da conferência em
produção ("CONDIÇÃO ANTES DA T6"). Rodado pela rotina em 27/12 (08:45) com o `linkcut-verificador`; nenhum código editado.

**Resultado: diferença 0.** A T6 está aberta.

## O que foi feito
1. Código antigo: commit `5667bac6`, pai de `f20d2108` (que criou `2026_12_07_100000_create_sales_tables.php`), num
   worktree fora do repositório, com banco SQLite em arquivo. `migrate` e `DatabaseSeeder` sem erro.
2. Dados de comissão gerados **pelas rotas do próprio app antigo** (o seeder não gera comissão): em 3 tenants (rafael,
   corte-fino e a filial corte-fino-paulista), regras padrão, por serviço e por barbeiro, com troca de vigência; 2 ajustes;
   48 atendimentos concluídos por tenant, de set a dez/2026, um terço com 2 serviços; 2 reabertos e concluídos de novo e 1
   deixado reaberto por tenant; fechamentos de período (outubro em rafael; setembro, fechado, reaberto e fechado de novo,
   e outubro na filial).
3. Medição "antes" com o código antigo: SQL direto e respostas da API como dona de cada tenant, com o "agora" fixo em
   27/12/2026 12:00 (America/Sao_Paulo).
4. Código da `main` (`6e3a71e`) no mesmo banco: `migrate --force` aplicou 13 migrations sem erro
   (`2026_12_07_100000_create_sales_tables` a `2026_12_26_100100_add_cash_session_id_to_tab_payments`).
5. Medição "depois" e comparação.

## Números (centavos), antes → depois
| Tenant | `revenue_entries`: n / preço / custo | `commission_entries`: n / base / valor |
|---|---|---|
| 1 rafael | 3603 / 20311150 / 2660500 → igual | 47 / 279800 / 135852 → igual |
| 2 navalha-norte | 0 → 0 | 0 → 0 |
| 3 corte-fino | 47 / 283000 / 31400 → igual | 47 / 279800 / 135852 → igual |
| 4 corte-fino-paulista | 47 / 283000 / 31400 → igual | 47 / 279800 / 135852 → igual |

- O `diff` do SQL antes × depois saiu vazio (conferido também pelo orquestrador); cobre os totais por tenant, por mês, por
  `staff_id` e por fechamento, e o hash linha a linha das colunas que já existiam (3697 receitas, 141 comissões,
  4 fechamentos, 15 regras, 10 ajustes, 5 despesas).
- API, 13 respostas comparadas, 0 diferenças, 0 campos removidos: `GET finance/history` (dois períodos de 1 ano, todas as
  páginas; rafael com 3603 itens), `GET finance/month-to-date`, relatório de comissão (ano, por mês e por barbeiro),
  fechamentos, regras e ajustes. Visão do barbeiro sem permissão: 403 antes e depois.
- Único campo novo nas respostas: `tab_id` nas linhas do relatório de comissão, sempre `null`.
- Depois da migração: `tabs`, `tab_items`, `tab_payments`, `cash_sessions` e `cash_movements` com 0 linhas; `tab_id` nulo
  em todas as receitas e comissões; `pragma foreign_key_check` sem achados.

## Desvios do pedido
- **`PerformanceSeeder` não rodou:** ele recusa SQLite (`backend/database/seeders/PerformanceSeeder.php:38`, "runs only on
  a MySQL database outside production") e só insere receita, não comissão. O pedido citava SQLite e esse seeder ao mesmo
  tempo; a rotina manteve o SQLite e trocou o seeder pelos dados de comissão gerados pelas rotas (decidido pela rotina,
  revisável). O volume ficou no histórico de 2 anos do tenant rafael (3603 receitas).

## Não verificado
- MySQL e volume grande.
- Escrita do código novo sobre os dados antigos (concluir, reabrir, fechar período ou abrir comanda depois da migração);
  a suíte cobre a paridade disso (T4 e T4b), o ensaio não.
- A migration `2026_12_25_100000_anonymize_tabs_of_deleted_clients` não tinha dado para alterar (`tabs` vazia).
- CSV, relatórios por e-mail, relatório da marca, `GET finance/expenses` e `simulate`.
- Barbeiro com permissão de ver a própria comissão.
- Produção: os dados reais podem ter formas que a demonstração não tem.

## Achado à parte (para o caçador de bugs)
`GET finance/commission/adjustments` grava no banco: cria a linha de sistema "Custo do serviço" para o tenant que ainda
não a tem (`backend/src/Domain/Finance/Actions/ListCommissionAdjustments.php:14`, por `EnsureServiceCostAdjustment`). Já
era assim no código antigo; por isso o "antes" usado na comparação foi medido depois das chamadas da API.

## Evidência
Scripts e saídas ficaram na área temporária da sessão (não versionados): `gen.php` (gera os dados pelas rotas),
`sql.php`, `measure.php`, `compare.php`, `antes-*.json`, `depois-*.json`, `antes-sql-pos-api.txt`, `depois-sql.txt`,
`comparacao.txt` (`files=13 total_diffs=0 removed=0`).
