# Gates — 0005 T4 (desbloqueio em lote)
Rotina 2026-12-10 13:45 · branch `claude/rotina-linkcut-bwzdxi` · commits `8516607` (wip, código), `e27e006` (testes reforçados pela revisão).

| Gate | Resultado | Evidência |
|---|---|---|
| G1 pint | ✅ | `vendor/bin/pint --test` no backend inteiro: passed (`linkcut-verificador`, ciclos 0 e 1) |
| G2 PHPUnit | ✅ | `vendor/bin/phpunit`: OK (540 tests, 2660 assertions) no ciclo 1 (538/2659 no ciclo 0) |
| G3/G4 | n.a. | sem front nem dependência nova |
| G5 ACs | ✅ | AC14-AC21 e AC3/AC6/AC8 no lote (`07-revisao-tarefa-4.md`, ciclo 1: 12/12) |
| G6 isolamento | ✅ | ciclo 1: bloqueio da unidade B com o mesmo `staff_id` só é preservado pelo escopo de tenant (mutação com `withoutGlobalScopes()` faz o teste falhar); rota autenticada (`auth:api` + `tenant`) |
| G7 performance | ✅ | 7 queries com 1 e com 20 bloqueios; 1 count + 1 delete em `staff_time_blocks` (`06-gates-tarefa-4-g7.md`); rota pública não tocada |
| G8 navegador | n.a. | sem navegador na nuvem; tarefa só de API (smoke junto com a T8, "Minha agenda") |
| G9 registros | ✅ | este arquivo, `00-status.md`, decisão 0005 seção 7, painel, feitos |
| G10 revisão | ✅ | `linkcut-revisor` (modelo padrão: apaga dados com escopo de tenant): ciclo 0 CORRIGIR (3 IMPORTANTE, 3 MENOR, todos em testes ou interpretação), ciclo 1 aprovada |

Pendência para o dono (I3): `recurring_untouched` conta só os semanais cuja linha cai inteira dentro do período (leitura literal do AC18). Um semanal criado antes do período (ex.: almoço toda terça) conta 0, embora continue bloqueando dias do período. Nenhum semanal é apagado (`ClearStaffTimeBlocks.php:32`).
Notas: a disponibilidade pública não tem cache (nada a invalidar). `StaffBlocksFixtures.php` (helper `clearPayload()`) foi alterado fora da lista literal de arquivos; é só suporte de teste.
