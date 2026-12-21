# Gates — 0007 T2b (agendamentos do dia e colunas do dia)

Rotina 21/12, 13:45. Executor: `linkcut-implementador` (sonnet).

| Gate | Resultado | Evidência |
|---|---|---|
| G1 pint | ✅ | `vendor/bin/pint --test` → passed (ciclo 0 e ciclo 1) |
| G2 PHPUnit | ✅ | `vendor/bin/phpunit` → OK (853 tests, 4236 assertions), com `ArchitectureTest` e `QueryBudgetTest` (ciclo 0 e ciclo 1) |
| G3/G4 front | n.a. | nada do frontend mudou |
| G5/G6/G10 revisão | ✅ | `07-revisao-tarefa-2b.md`: APROVADA, 9/9 ACs, 2 MENOR (M1 `toSql`+regex → `compileWheres`; M2 teste dos ramos de empréstimo em `works_on_day`), ambos aplicados no ciclo 1 e conferidos pelo verificador |
| G7 performance | n.a. | sem endpoint; rota pública não tocada (AC-T2j: 1 consulta com 1 e 5 profissionais, testado) |
| G8 navegador | n.a. | só backend |
| G9 | ✅ | sem migração, sem rota |

Nota para a T3 (do revisor): `BookingRequestData` traz `price_in_cents` (`backend/src/Domain/Schedule/Data/BookingRequestData.php:34`); a T3 mapeia para `AgendaAppointmentData` sem campos de dinheiro (AC10).
