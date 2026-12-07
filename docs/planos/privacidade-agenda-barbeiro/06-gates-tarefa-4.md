# 0004 · T4 — gates (rotina 2026-12-07, 18:45)

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `vendor/bin/pint --test` | ✅ | passed (linkcut-verificador, após a correção) |
| G2 | `php artisan test` (+ BookingOwnershipTest, BookingRequestsTest, BookingEmailsTest, CompleteAppointmentTest, CommissionOnCompleteTest, ArchitectureTest) | ✅ | completo 410 testes, 2065 assertions, 0 falhas; BookingOwnershipTest 8 testes / 70 assertions; BookingRequestsTest 5/17; BookingEmailsTest 7/49; CompleteAppointmentTest 6/30; CommissionOnCompleteTest 3/17; ArchitectureTest 2 passed |
| G3 | `npm run typecheck`, `npx vitest run` (sanidade) | n.a. ✅ | front intocado; typecheck exit 0, vitest 491 passed |
| G4 | `git diff --stat` de composer.json/package.json | n.a. | sem dependência nova |
| G5 | ACs × testes | ✅ | `07-revisao-tarefa-4.md` (1º ciclo ❌: AC21 não conferia "nada muda" no banco; corrigido em `BookingOwnershipTest.php:213-233`) |
| G6 | isolamento | ✅ | AC20: outra barbearia (`navalha`) e outra unidade → 404 sem dado do pedido (`AssertCanActOnBooking.php:27` antes do 403) |
| G7 | — | n.a. | sem endpoint novo; 1 consulta extra para a dona (`find`), 2 para o barbeiro (`find` + `FindStaffByUser`) |
| G8 | — | n.a. | sem tela; smoke na T3 |
| G9 | `git status --short`, `git diff --stat` | ✅ | só os 4 arquivos da tarefa (+ este registro e o parecer) |
| G10 | linkcut-revisor (modelo padrão: privacidade/LGPD; contexto novo) | ✅ | `07-revisao-tarefa-4.md`, reavaliação: 0 CRITICAL, 0 IMPORTANTE, 3 MENOR (estilo AAA com `foreach`, asserção repetida, checagem de tenant sem teste isolado) |

Ambiente da nuvem: sem `backend/.env`; testes com `APP_KEY` gerado no shell e `APP_LOCALE=pt_BR`. Os 379 "warnings" do PHPUnit são de teste risky por `.env` ausente, não falha.
