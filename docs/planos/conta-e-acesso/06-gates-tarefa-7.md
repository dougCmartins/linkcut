# Gates da tarefa 0010 T7 — Ficha: telefone e aniversário, backend (commit 13c8452)

| Gate | Veredito | Evidência |
|---|---|---|
| G1 estilo PHP | ✅ | `vendor/bin/pint --test` passed (`linkcut-verificador`) |
| G2 testes backend | ✅ | `vendor/bin/phpunit` 600 testes, 3026 asserções, 0 falhas (inclui `ArchitectureTest` e `QueryBudgetTest`); `UpdateStaffProfileTest` 7 testes + `BarbershopAccountTest::test_export_includes_staff_phone_and_birthday` |
| G3 frontend | n.a. | frontend não tocado |
| G4 dependências | ✅ | `composer.json`/`composer.lock` sem diff; `composer audit --no-dev` 11 advisories pré-existentes (laravel/framework, guzzle, lcobucci/jwt, phpseclib) |
| G5 ACs | ✅ | AC9-AC16 com teste (`07-revisao-tarefa-7.md`) |
| G6 contrato/fronteiras/isolamento | ✅ | outra unidade e outra barbearia → 404; `PublicStaffData` intocado; Team não importa Identity (log mascarado no orquestrador) — `07-revisao-tarefa-7.md` |
| G7 performance | ✅ | `--filter=QueryBudget` 11 testes OK; lista da equipe com o mesmo nº de consultas para 1 e 5 membros (`backend/tests/Feature/QueryBudgetTest.php:135-153`); k6/Lighthouse n.a. (nenhuma rota/página pública no diff) |
| G8 smoke | n.a. | sem tela (a tela é a T8) |
| G9 escopo | ✅ | 12 arquivos de backend da tarefa; `StaffPhotoUrls.php` fora da lista provável, necessário (reconstrói `StaffData` da lista) |
| G10 revisão | ✅ | ciclo 0 APROVADA: 0 IMPORTANTE, 4 MENOR (abertos abaixo) |

## MENOR abertos (da revisão)
1. `UpdateStaffProfileTest.php:105`: o "nada muda" do AC12 confere só o `phone` da própria ficha, não `birthday` nem a ficha do colega.
2. `TeamStaffController.php:34`: corpo validado antes da checagem de dona; barbeiro com corpo inválido recebe 422 em vez de 403 (sem vazamento; igual a `updateActive`/`updatePermissions`).
3. `UpdateStaffProfileTest.php:150-165`: o AC15 cita a disponibilidade pública; o teste cobre só `/api/public/{slug}/staff` (hoje `AvailabilityData` não tem campo de profissional).
4. `UpdateStaffProfileData.php:23`: `Before('today')` usa o fuso da aplicação (UTC), não o da unidade; entre 21h e 24h de Brasília o "hoje" local é aceito. Falta teste das datas-limite aceitas (1900-01-01 e ontem).
