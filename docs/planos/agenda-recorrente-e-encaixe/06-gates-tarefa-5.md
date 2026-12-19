# 0011 T5 — gates (rotina 18/12, 08:45)

| Gate | Resultado | Evidência |
|---|---|---|
| G1 pint | ✅ | `vendor/bin/pint --test` passed (linkcut-verificador, antes e depois da correção) |
| G2 PHPUnit | ✅ | suíte completa 721 testes, 3683 asserções, 0 falhas (depois da correção); PublicBooking 49/212 (base); QueryBudgetTest 15/67 |
| G3 front | n.a. | sem frontend |
| G4 dependências | n.a. | nenhuma dependência nova |
| G5 ACs | ✅ | AC21-AC25 e AC15 (parte) com teste real (`07-revisao-tarefa-5.md`) |
| G6 isolamento/privacidade | ✅ | escopo 0004 via `ResolveAgendaScope` + `visibleTo`; outro tenant não vê; tabela global `clients` não é lida; resposta só com nome, WhatsApp e e-mail |
| G7 performance | ✅ com ressalva | 3 queries por requisição, constantes com 1 e 10 resultados (2 de tenant + 1 busca, `QueryBudgetTest.php:200-218`); `LIKE '%x%'` e `GROUP BY client_whatsapp` sem índice (R11 da spec); sem base em `docs/performance.md`. Para o dono: `EXPLAIN` da busca com a base do `PerformanceSeeder`; se pesar, índice `(tenant_id, client_whatsapp, id)` |
| G8 navegador | n.a. | sem tela (smoke na T8) |
| G9 escopo | ✅ | arquivos da tarefa + teste novo em `tests/Feature/QueryBudgetTest.php` |
| G10 revisão | ✅ | ciclo 0 APROVADA (linkcut-revisor, opus por envolver dado pessoal): 0 IMPORTANTE, 3 MENOR. Corrigidos na hora os MENOR 1 (busca por telefone só com 2+ dígitos, teste novo) e 3 (`email` não nulo no DTO). Fica o MENOR 2: a sugestão usa o e-mail do agendamento mais recente, mesmo vazio |
