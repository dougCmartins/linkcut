# 0004 · T2 — gates (rotina 2026-12-07, 13:45)

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `vendor/bin/pint --test` | ✅ | `{"tool":"pint","result":"passed"}` (linkcut-verificador, após a correção) |
| G2 | `php artisan test` (+ StaffAgendaTest pelo caminho, BookingRequestsTest, ArchitectureTest, QueryBudgetTest, CommissionReportTest, CompleteAppointmentTest) | ✅ | completo 385 passed (1941 assertions); StaffAgendaTest 10; BookingRequestsTest 5; ArchitectureTest 2; QueryBudgetTest 8; CommissionReportTest 3; CompleteAppointmentTest 6. 1ª rodada completa falhou só por um teste temporário do linkcut-performance, apagado em seguida |
| G2 | `php artisan route:list --path=schedule --json` | ✅ | `GET api/schedule/requests` e `GET api/schedule/today` uma vez cada, em `StaffAgendaController`; accept/reject/complete/reassign/reopen mantidos |
| G3 | — | n.a. | front intocado (`git status --short frontend` vazio); sanidade não rodada: sem `node_modules` na nuvem |
| G4 | — | n.a. | sem dependência nova |
| G5 | ACs × testes | ✅ | `07-revisao-tarefa-2.md` (1º ciclo: AC9 sem `/today`; corrigido) — 10/10 |
| G6 | isolamento | ✅ | `StaffAgendaTest › test_barber_with_a_staff_record_in_another_unit_gets_an_empty_list` (com a chave ligada, prova a checagem de tenant de `ResolveAgendaScope.php:38`); query string não amplia (AC9) |
| G7 | linkcut-performance, `DB::getQueryLog()` com 3 e 30 itens | ✅ | `08-performance-tarefa-2.md`: dona 3, barbeiro 7, constantes; +2 da T2 e +2 pré-existentes do middleware `RedactMoneyForStaff.php:57` |
| G8 | — | n.a. | sem tela; smoke na T3 (roteiro no `00-status.md`) |
| G9 | `git status --short` | ✅ | só `backend/routes/api.php`, `Schedule/Controllers/ScheduleController.php` (D), `Schedule/Routes/api.php` (D), `Orchestrator/StaffAgenda/**` |
| G10 | linkcut-revisor (modelo padrão: tarefa de privacidade/LGPD) | ✅ | `07-revisao-tarefa-2.md`, reavaliação: 0 CRITICAL, 0 IMPORTANTE; M1 (documentar a origem das consultas) feito acima |

Commit: `c57daa9`.
