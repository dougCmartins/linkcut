# Gates da tarefa 0011 T1 — base de dados e tipos (commit 979c063)

| Gate | Veredito | Evidência |
|---|---|---|
| G1 estilo PHP | ✅ | `vendor/bin/pint --test` passed |
| G2 testes backend | ✅ | `vendor/bin/phpunit` (APP_KEY efêmera e APP_LOCALE=pt_BR só por variável): OK (655 tests, 3395 assertions); `ArchitectureTest` e `QueryBudgetTest` dentro; testes de `PublicBooking` sem edição. Sem PHPStan no projeto |
| G3 frontend | n.a. | sem arquivo de frontend |
| G4 dependências | ✅ | `composer.json`/`composer.lock` sem mudança |
| G5 ACs | ✅ | AC-T1a e AC-T1b em `backend/src/Domain/Schedule/Tests/Feature/CreateBookingRequestTest.php`, AC37 (dados) em `BookingRequestDataTest.php`, AC-T1c em `BookingSeriesTest.php`; revisão 4/4 |
| G6 isolamento | ✅ | `BookingSeriesTest::test_series_of_another_tenant_is_invisible` (`BookingSeries` com `BelongsToTenant`) |
| G7 performance | n.a. | sem endpoint, lista ou página |
| G8 smoke | n.a. | sem tela |
| G9 escopo | ✅ | 12 arquivos de backend, todos da lista da tarefa; nada de "Não tocar" alterado |
| G10 revisão | ✅ | `07-revisao-tarefa-1.md`: APROVADA no ciclo 0 (opus, migração em tabela com dado), 0 IMPORTANTE, 2 MENOR |

## Conferências pedidas no plano
- R5: nenhum teste compara `BookingRequestData` por igualdade exata; os `assertExactJson([])` de `StaffAgendaTest.php:187-221` são de lista vazia. Nenhum teste ajustado.
- Lang dos códigos novos: o envelope usa `getMessage()` (`backend/bootstrap/app.php:109`) e não há chaves de lang para códigos de erro; as 3 exceções seguem o padrão de `BookingForbiddenException`. O front mapeia códigos em `frontend/src/types/apiErrorCode.ts` (T6).

## MENOR aberto
1. O teste do AC-T1a chama `CreateBookingRequest` direto; o caminho do `RequestBooking` só tem `status = pending` conferido no teste público (sem `is_fit_in`/`created_by_user_id`). Fechar na T3/T4.
2. `booking_series.created_by_user_id` sem FK (a de `booking_requests` tem, com `nullOnDelete`); segue a letra da spec (`02-spec.md:205`).

## Ambiente
- `php artisan test` neste ambiente mostra warnings de `file_get_contents` (sem `.env`); `vendor/bin/phpunit` roda limpo.
