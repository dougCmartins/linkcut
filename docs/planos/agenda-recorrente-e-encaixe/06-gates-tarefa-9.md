# 0011 T9 — gates (19/12, rotina 08:45)

| Gate | Resultado | Evidência |
|---|---|---|
| G1 | ✅ | `vendor/bin/pint --test` passed (linkcut-verificador, ciclos 0 e 1) |
| G2 | ✅ | `php artisan test` (APP_KEY efêmera, `APP_LOCALE=pt_BR`): 755 testes, 3894 asserções, 0 falhas (os "warnings" são do phpdotenv sem `.env`); `ArchitectureTest`, `QueryBudgetTest`, `CreateAppointmentSeriesTest`, `CreateAppointmentByStaffTest`, `BookingSeriesTest`, `PublicBooking` verdes |
| G3 / G4 | n.a. | sem frontend nem dependência |
| G5 / G6 | ✅ | `07-revisao-tarefa-9.md` (13 ACs ✅; tenant, barbeiro, P6, log sem dado pessoal) |
| G7 | n.a. com medição | R7 (executor, SQLite em memória, teste temporário fora do repo): série de 12 ocorrências = 111 consultas no pedido, 76 dentro do lock; lock de 24,5 a 27,4 ms em 3 execuções. Sem `QueryBudgetTest` da série (MENOR 3) |
| G8 | n.a. | sem tela (smoke na T11) |
| G9 | ✅ | só arquivos da tarefa; fora da lista original, aceitos: `NotifyStaffOfPanelBooking.php` (parametrização pedida no plano), `lang/pt_BR/notification.php`, `Schedule/Actions/CreateBookingSeries.php` e `Schedule/Tests/Feature/BookingSeriesTest.php` (correção do IMPORTANTE 1) |
| G10 | ✅ | ciclo 0 CORRIGIR (IMPORTANTE 1: Orchestrator gravava `BookingSeries` direto); ciclo 1 APROVADA, 4 MENOR |

## Desvios e pendências
- MENOR 1 (desvio aceito): "dia fechado" saiu do provider do AC47 e foi para o AC48, porque numa série semanal ou quinzenal todas as ocorrências caem no mesmo dia da semana. Fechar uma ocorrência só fica testável com a exceção de jornada (T12): acrescentar o caso lá.
- MENOR 2 (T10): autorização, recusas e mapeamento copiados de `CreateAppointmentByStaff` (~8 linhas): extrair antes ou na T10.
- MENOR 3 (T17): ~3 SELECTs por ocorrência dentro do lock e a jornada relida 12 vezes; a spec (`02-spec.md:192`) previa uma leitura só para o intervalo. Medição acima; `QueryBudgetTest` da série fica para a T17.
- MENOR 4 (T10): `CreateBookingSeries` recebe 6 escalares em vez de um Data (precedente `ReassignBookingRequest.php:29`).
