# 0015 T13 — gates (saídas reais)

Tarefa: "Concluir" com pagamento: rota e Action (backend, tamanho G, complexidade alta).
Disparo da rotina de 2027-01-02, 08:46 (Brasília). Branch `claude/rotina-linkcut-66eugc`.
Executor: `linkcut-implementador` em **opus**.

## Escopo do diff (conferido pelo orquestrador)
Novos:
- `backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointmentWithPayment.php`
- `backend/src/Domain/Orchestrator/CompleteAppointment/Data/CompleteWithPaymentData.php`
- `backend/src/Domain/Orchestrator/CompleteAppointment/Data/PaidCompletionData.php`
- `backend/src/Domain/Orchestrator/CompleteAppointment/Tests/Feature/PaidCompletionTest.php`

Editados (só acréscimo):
- `backend/src/Domain/Orchestrator/CompleteAppointment/Routes/api.php` (1 linha)
- `backend/src/Domain/Orchestrator/CompleteAppointment/Controllers/CompleteAppointmentController.php` (1 método + imports)
- `backend/tests/Feature/QueryBudgetTest.php` (1 caso, 34 linhas)

Nenhum arquivo fora da lista do plano. Nada de frontend, nenhuma migration.

## G1 — estilo (`linkcut-verificador`)
✅ `cd backend && vendor/bin/pint --test` → `{"tool":"pint","result":"passed"}`, exit 0, backend inteiro.

## G2 — suíte backend inteira (`linkcut-verificador`)
✅ `APP_LOCALE=pt_BR APP_FALLBACK_LOCALE=pt_BR php artisan test` → **1315 passed (7224 assertions)**, exit 0, 0 falhas.
Base do disparo anterior: 1279 testes / 7005 asserções → **+36 testes, +219 asserções**.
`ArchitectureTest` PASS. `QueryBudgetTest` PASS.

## G3 — frontend
n.a. com prova: `git status --short frontend/` vazio. `npm ci` não foi preciso.

## G4 — dependências (`linkcut-verificador`)
✅ `git diff -- backend/composer.json backend/composer.lock frontend/package.json frontend/package-lock.json` vazio: **nenhuma dependência nova**.
`composer audit --no-dev` → "No security vulnerability advisories found.", **exit 0**.
Nota: o B-0040 (já `✅` em 28/12) registrava exit 1 por avisos do lock; agora sai 0.

## G7 — orçamento de consultas (`linkcut-performance`)
✅ Relatório em `08-performance-tarefa-13.md`.
- **Rota nova, 1 serviço, caixa aberto: pix 40, dinheiro 41** — diferença **exata de 1** (AC62). A consulta a mais é a leitura de `cash_sessions` pelo `open_guard`. Caso em `backend/tests/Feature/QueryBudgetTest.php:679`. Medido pelo `linkcut-performance` com cópia instrumentada no scratchpad, sem editar código.
- **`CloseTab` não mudou de orçamento** (teto 15, ADR 0004 `:198`): 20 itens 14; caixa aberto e sem caixa 14 e 14; barbeiro reatribuído 14; com desconto na comanda 15 (no limite). Sem diff em `Tab`, `Sales`, `Finance` ou `Cashier`.
- `QueryBudgetTest`: 33 passando, 196 asserções. Nenhuma regressão.
- k6 e Lighthouse: **n.a.** — rota autenticada, sem tela.

## G8 — navegador
**n.a.** — não há navegador na nuvem e a tarefa não tem tela (a interface é a T14). Sem roteiro de smoke próprio.

## G9 — AC61, os 4 arquivos intocados (orquestrador)
✅ `git status --short | grep -E 'CompleteAppointment\.php|ReopenAppointment\.php|CloseTab\.php|ReopenTab\.php'` → **vazio**.
✅ `grep -c 'Domain\\Cashier'` na Action nova → **0**.
✅ Nenhum assert de teste existente alterado (o diff só acrescenta um caso ao `QueryBudgetTest`).

## G5, G6, G10 — `linkcut-revisor` (opus)
Ver `07-revisao-tarefa-13.md`.

## Não verificado
- **MySQL:** a suíte roda em SQLite, que descarta `FOR UPDATE`. Os casos do AC59 provam **quais** travas são pedidas e em que ordem, não que uma conexão espera a outra. Entra no roteiro `comanda/08-roteiro-mysql-travas.md`.
- Contagem de consultas e tempo de resposta em MySQL; consultas reais de autenticação (o teste usa usuário simulado); a rota com 2 ou mais serviços ou sem nada a pagar.
- `CloseTab` com 2 ou mais serviços passando de 15 é o **B-0032** (`docs/planos/bugs/README.md:43`), anterior à tarefa, não remedido aqui.
