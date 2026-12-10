
## G7 - Performance (tarefa 5)

Veredito: fecha com ressalva (queries OK; k6 n.a.; Lighthouse n.a.).

| Medida | Base | Agora | Veredito |
|---|---|---|---|
| `phpunit --filter QueryBudget` | 10 testes | OK (10 testes, 43 asserções) | ok |
| Queries da disponibilidade, serviço sem restrição (1 e 2 serviços) | 26 (sem restrição = caminho do código antigo) | 26 / 26 | ok, sem aumento |
| Queries com 1 serviço restrito (1 e 2 serviços na chamada) | n.a. | 11 / 11 | ok, menor (dias vetados saem do laço antes de consultar horário) |
| Queries com 2 serviços restritos (1 e 2 serviços na chamada) | n.a. | 11 / 8 | ok, não cresce com nº de serviços |
| N+1 no diff | n.a. | nenhum: `allowsWeekday` e `commonWeekdays` são em memória sobre `PublicServiceData` já carregado/cacheado (`AvailableTimes.php`, `ShowAvailability.php`, `RequestBooking.php`) | ok |
| k6 `loadtest/public.js` (p95 21 ms, horários 15 ms) | 21 ms / 15 ms | n.a.: stack fora (`curl 127.0.0.1:8000` = 000) | ressalva |
| Lighthouse | 93+ / CLS ~0 | n.a.: nenhuma página/front tocado (só `backend/src`) | n.a. |

Orçamento: `backend/tests/Feature/QueryBudgetTest.php:135` (`test_availability_with_returning_barbers...`) cobre a rota de disponibilidade e passou; não há teste de orçamento específico para restrição por dia. Contagem feita com teste temporário em scratchpad (copiado a `tests/Feature` só durante a execução e removido; `git status` limpo).

Comando para o dono fechar a ressalva (stack local de pé): `docker run --rm --network host -v $PWD/loadtest:/k6 grafana/k6 run /k6/public.js` e comparar com `docs/performance.md:103-104`.

Sugestão (não aplicada): acrescentar ao QueryBudgetTest um caso "mesmas queries com 1 ou 2 serviços restritos".

## G1-G4 (linkcut-verificador, 10/12 18:45)
- G1 ciclo 0 ❌: pint `ordered_imports` em `Settings/Tests/Feature/CloneUnitSettingsTest.php:8-13`. Corrigido pelo `linkcut-implementador` (pint fixed). Ciclo 1 ✅: `pint --test src/Domain/Settings src/Domain/Orchestrator/PublicBooking` passed.
- G2 ✅: suíte backend completa `OK (555 tests, 2709 assertions)`, com `APP_LOCALE=pt_BR`.
- G3/G4 n.a.: front não tocado (`git diff --stat origin/main -- frontend` vazio). Análise estática n.a. (sem phpstan no projeto).
