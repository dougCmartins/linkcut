# Gates — 0012 T4b (paridade dos consumidores do razão) — 25/12, 08:45

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `vendor/bin/pint --test` | ✅ | exit 0 |
| G2 | `vendor/bin/phpunit`, 3 partes em paralelo, 129 arquivos | ✅ | 952 testes, 4931 asserções, 0 falhas, 0 pulados; inclui `ArchitectureTest` e `QueryBudgetTest` |
| G3, G4 | — | n.a. | só teste PHP, sem dependência nova |
| G5 | revisão | ✅ | AC12 (`07-revisao-tarefa-4b.md`) |
| G6 | — | n.a. | sem leitura nova |
| G7, G8 | — | n.a. | sem endpoint e sem tela |
| G9 | `git status --short` | ✅ | só `backend/tests/Feature/LedgerConsumersParityTest.php` e o parecer |
| G10 | `linkcut-revisor` | ✅ | APROVADA no ciclo 1 (0 crítico, 0 importante, 1 menor aceito) |

- **Mutações (em cópia, rodadas pelo implementador, porque o revisor só lê):** `ListHistory.php:26`, `BuildBrandReport.php:44` e `CloseCommissionPeriod.php:32` alteradas para ignorar um dos lados; as três derrubam o teste.
- **Fora da comparação:** só o `tab_id`, que é identificador e muda por definição.
- **Limite conhecido (M3):** a comparação dos `id` depende do SQLite, que o `phpunit.xml` força.
