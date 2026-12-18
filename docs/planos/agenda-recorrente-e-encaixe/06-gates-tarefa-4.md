# 0011 T4 — gates (rotina 18/12, 08:45)

| Gate | Resultado | Evidência |
|---|---|---|
| G1 pint | ✅ | `vendor/bin/pint --test` passed (linkcut-verificador) |
| G2 PHPUnit | ✅ | suíte completa 712 testes, 3643 asserções, 0 falhas; `FitInAppointmentTest` 11 testes/54 asserções; PublicBooking 49/212 (igual à base) |
| G3 front | n.a. | sem frontend |
| G4 dependências | n.a. | nenhuma dependência nova |
| G5 ACs | ✅ | AC32-AC37 e AC4 (encaixe) com teste real (`07-revisao-tarefa-4.md`) |
| G6 isolamento/privacidade | ✅ | barbeiro recusado pelo papel antes de qualquer consulta, nada gravado; outro tenant 404 `STAFF_NOT_FOUND` |
| G7 performance | n.a. | rota de escrita, sem lista nova |
| G8 navegador | n.a. | sem tela (smoke na T8) |
| G9 escopo | ✅ | 3 arquivos editados + 1 teste novo; `Schedule/Actions/CreateBookingRequest.php` fora da lista, justificado (choque recusaria o AC32; caminho público inalterado) |
| G10 revisão | ✅ | ciclo 0 APROVADA (linkcut-revisor, sonnet): 0 IMPORTANTE, 4 MENOR |

Ambiente: testes com `vendor/bin/phpunit`, `APP_KEY` efêmera e `APP_LOCALE=pt_BR` por variável (sem `.env`).
