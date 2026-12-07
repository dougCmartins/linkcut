# 0004 · T3 — gates (rotina 2026-12-07, 18:45)

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `vendor/bin/pint --test` | ✅ | passed (linkcut-verificador) |
| G2 | `php artisan test` (+ StaffAgendaTest, ArchitectureTest, TeamStaffTest) | ✅ | completo 412 testes, 2077 assertions, 0 falhas; StaffAgendaTest 12 testes / 48 assertions; ArchitectureTest e TeamStaffTest sem falhas |
| G3 | `git diff --stat frontend` | n.a. | vazio: front intocado |
| G4 | `git diff --stat` de composer.*/package*.json | n.a. | sem dependência nova |
| G5 | ACs × testes | ✅ | `07-revisao-tarefa-3.md`: AC6 `StaffAgendaTest.php:249-277`, AC10 `:279-301` |
| G6 | isolamento | ✅ | AC6 com filial da mesma organização e barbearia `navalha`: nada aparece com a chave ligada |
| G7 | — | n.a. | só testes |
| G8 | smoke no navegador | n.a. | sem navegador na nuvem; roteiro para o dono no `00-status.md` |
| G9 | `git status --short` | ✅ | só `StaffAgendaTest.php` |
| G10 | linkcut-revisor (modelo padrão: privacidade; contexto novo) | ✅ | `07-revisao-tarefa-3.md`: 0 CRITICAL, 0 IMPORTANTE, 3 MENOR |

Ambiente da nuvem: sem `backend/.env`; testes com `APP_KEY` gerado no shell e `APP_LOCALE=pt_BR` ("warnings" risky por `.env` ausente, não falha).
