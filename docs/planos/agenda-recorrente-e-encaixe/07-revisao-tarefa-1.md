# Revisão independente da T1 (0011, agenda recorrente e encaixe)

Escopo: `git diff 6c84cb6 4b0cf1b` (commit wip 4b0cf1b), 12 arquivos, todos listados na T1 (`03-tarefas.md:52-59`). Árvore de trabalho limpa (`git status --short` vazio). Nenhum arquivo em `backend/src/Domain/Orchestrator/**`, controllers, rotas ou frontend foi alterado (G9 ok).
Gates recebidos: G1 pint ok; G2 phpunit ok (655 testes, 3395 asserções, com ArchitectureTest e QueryBudgetTest); G3, G4, G7 e G8 não se aplicam.

## Critérios de aceite

| AC | Resultado | Código | Teste que prova |
|---|---|---|---|
| AC-T1a (público nasce `pending`, `is_fit_in = false`, `series_id` e `created_by_user_id` nulos) | ✅ | `NewBookingRequestData.php:35-40` (valores padrão), `CreateBookingRequest.php:39-43` (grava `$data->status`), migração `:37` (`is_fit_in` default false); `RequestBooking.php:96-111` não foi alterado e não passa os campos novos, então valem os padrões | `CreateBookingRequestTest.php:24` › `test_default_is_pending_and_not_a_fit_in`; regressão: `PublicBookingTest.php:127` › `test_a_client_requests_a_free_time_and_it_reaches_the_barber_as_pending` (`:137` confere `status = pending`), sem edição |
| AC-T1b (`client_id` nulo + `confirmed`; `series_id`, `is_fit_in`, `created_by_user_id` gravados) | ✅ | `NewBookingRequestData.php:28` (`?int`), `CreateBookingRequest.php:42`, `BookingRequest.php:22,38-40` (fillable/casts) | `CreateBookingRequestTest.php:40` › `test_accepts_status_fit_in_series_and_author` (lê a linha do banco de novo e confere os cinco campos) |
| AC37, parte de dados (campos aditivos em `BookingRequestData`, padrões `false`/`null`, campos antigos iguais) | ✅ | `BookingRequestData.php:38-40` | `BookingRequestDataTest.php:19` › `test_new_fields_are_additive` (linha criada sem os campos novos; o default vem do banco) |
| AC-T1c (`booking_series` de outra unidade fica invisível) | ✅ | `BookingSeries.php:13` (`BelongsToTenant`), migração `:22` (`tenant_id` fk) | `BookingSeriesTest.php:18` › `test_series_of_another_tenant_is_invisible` (A vê 0, B vê 1) |

Itens de conferência da T1:
- R5 (igualdade exata de `BookingRequestData` nos testes): os `assertExactJson` existentes só comparam lista vazia (`BookingRequestsTest.php:100`, `StaffAgendaTest.php:187-188,220-221`, `PublicBookingTest.php:201`). Os campos novos não quebram nenhum desses testes, então não foi preciso ajustar teste.
- `lang` do envelope: o envelope usa `getMessage()`/`getErrorCode()` (`bootstrap/app.php:104-109`) e não há arquivo de lang para códigos de erro em `backend/lang/pt_BR`. As três exceções novas seguem o padrão de `BookingForbiddenException`, com código e status pedidos: `DateInThePastException.php:17-24` (422), `FitInNotAllowedException.php:17-24` (403), `SeriesNotFoundException.php:17-24` (404). A tradução no front (`frontend/src/types/apiErrorCode.ts`) fica para a T6.
- Factory: o domínio Schedule não tem factories (`database/factories` só tem Client, Organization, Tenant e User). Não criar uma está correto.

## Revisão do diff (G5, G6)

- Migração sobre `booking_requests`, que já tem dados: as três colunas são aditivas. `series_id` e `created_by_user_id` aceitam nulo e `is_fit_in` é NOT NULL com default false (`:36-38`), então as linhas existentes recebem `false`/`null` e nada se perde. As FKs usam `nullOnDelete`. O índice `(tenant_id, series_id)` está em `:40`, como diz a spec (`02-spec.md:206`). O `down` (`:46-51`) remove na ordem certa (índice composto, FK com coluna, coluna, FK com coluna, depois a tabela). Em MySQL a FK de `series_id` tem índice próprio, então tirar o índice composto antes não quebra a FK. Não há teste de rollback; a avaliação acima vem da leitura do código.
- `booking_series` segue `02-spec.md:205`: `staff_id restrictOnDelete`, `client_id` nulo com fk `clients nullOnDelete`, `periodicity` string(12), `occurrences` unsignedTinyInteger, `starts_on` date, índice `(tenant_id, staff_id)`.
- Fronteira: tudo fica em `Domain/Schedule`. `RequestBooking` não mudou e continua usando argumentos nomeados. Sem endpoint, então não há throttle, cache, i18n de tela ou N+1 a conferir. Não há segredo no código. Os testes estão em AAA e conferem a linha persistida ou o Data devolvido, não estado interno.

## Achados

| Sev. | Local | O que está | O que deveria (regra) |
|---|---|---|---|
| MENOR | `backend/src/Domain/Schedule/Tests/Feature/CreateBookingRequestTest.php:24-38` (helper em `:72-89`) | O teste do AC-T1a chama `CreateBookingRequest` direto, com `client_id = null` e `client_email = ''`. É um formato que o link público nunca usa. O caminho real do `RequestBooking` só fica coberto de forma indireta, porque `PublicBookingTest.php:137` confere apenas `status = pending` e não `is_fit_in`, `series_id` nem `created_by_user_id` | O AC diz "quando `RequestBooking` cria" (`03-tarefas.md:48`). Uma asserção na linha gravada pelo fluxo público (`is_fit_in = false`, `created_by_user_id` nulo) fecharia a regressão R8 (`02-spec.md:241`). Pode entrar em T3 ou T4 sem editar o teste público atual (Não tocar) |
| MENOR | `backend/database/migrations/2026_12_17_100000_create_booking_series_and_booking_request_flags.php:25` | `booking_series.created_by_user_id` é `unsignedBigInteger` sem FK, enquanto `booking_requests.created_by_user_id` (`:38`) tem fk `users nullOnDelete`. Se o usuário for apagado, o id fica pendurado | Está de acordo com a letra da spec (`02-spec.md:205`, só "(nulo)"), então não é desvio da tarefa. Fica registrado para o dono da spec decidir se as duas colunas devem ter o mesmo tratamento (`constrained('users')->nullOnDelete()`), por consistência (CLAUDE.md, KISS/SoC) |

Nenhum achado CRITICAL nem IMPORTANTE.

## Veredito

**APROVADA.** Os 4 ACs estão provados por teste, o link público não mudou e a migração preserva os dados que já existem. Os dois achados MENOR não bloqueiam.
