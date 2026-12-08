# Gates — 0008 T2 (produtos, avaliações e despesas só da dona) · 08/12/2026, rotina 08:45

| Gate | Resultado | Evidência |
|---|---|---|
| G1 pint | ✅ | `vendor/bin/pint --test` exit 0 (linkcut-verificador) |
| G2 testes PHP | ✅ | suíte completa: 0 failures, 0 errors, 2349 assertions; warnings = `file_get_contents` do Passport/dotenv (nuvem sem .env), pré-existentes. ArchitectureTest e QueryBudgetTest verdes |
| G3 front | n.a. | frontend intocado |
| G4 dependências | n.a. | nenhuma dependência nova |
| G5 ACs | ✅ | AC8-AC17 com teste (`07-revisao-tarefa-2.md`) |
| G6 isolamento/segurança | ✅ | trava como 1ª instrução nas 15 Actions; 403 `OWNER_REQUIRED` no envelope; `GET finance/expenses` não vaza valores ao barbeiro |
| G7 performance | n.a. | sem consulta nova |
| G8 smoke | n.a. | roteiro na T4 (`00-status.md`) |
| G9 escopo | ✅ | só os arquivos da T2 |
| G10 revisão independente | ✅ | linkcut-revisor (modelo padrão: controle de acesso), APROVADA na 1ª rodada; 2 MENOR anotados para T3/T4 |
