# Revisão independente: T7 "Ficha: telefone e aniversário (backend)"

Escopo: commit `13c8452` (`git show 13c8452 --stat`: 12 arquivos, +333). Caminhos abaixo relativos a `backend/`. Sem arquivo fora da lista da tarefa; `PublicStaffData`, `users.phone`/2FA, `InviteStaff`/`CreateStaffInvite` e frontend não aparecem no diff. Testes não foram rodados por mim (Bash restrito a git/ls/grep); a execução vem das saídas de gate recebidas (G2: 600 tests OK; G7: QueryBudget 11 OK).

## ACs

| AC | Prova | Resultado |
|---|---|---|
| AC9: dona salva `phone`/`birthday`, 200 com `StaffData`, lista repete | `src/Domain/Team/Tests/Feature/UpdateStaffProfileTest.php › test_owner_saves_phone_and_birthday` (l.31; resposta l.42, lista l.43-45) | ✅ |
| AC10: phone fora do formato / birthday futuro ou antes de 1900 → 422 no campo | `UpdateStaffProfileTest.php › test_invalid_phone_and_birthday_are_rejected` (l.48; 5 casos com `assertJsonValidationErrors`, l.64-68; regra em `src/Domain/Team/Data/UpdateStaffProfileData.php:21-24`) | ✅ |
| AC11: `null` limpa, 200; ausente não altera | `UpdateStaffProfileTest.php › test_phone_and_birthday_are_optional` (l.72; `$untouched` l.86, `$cleared` l.87; resposta vem de `refresh()` em `src/Domain/Team/Actions/UpdateStaffProfile.php:35`) | ✅ |
| AC12: barbeiro → 403 `OWNER_REQUIRED` (inclusive a própria) e nada muda | `UpdateStaffProfileTest.php › test_barber_cannot_edit_a_profile` (l.90; códigos l.103-104; banco l.105). Gate em `src/Domain/Orchestrator/StaffInvite/Actions/UpdateTeamStaffProfile.php:30-32` | ✅ (ver MENOR 1 e 2) |
| AC13: barbeiro lista só a própria ficha, sem dados de colega | `UpdateStaffProfileTest.php › test_barber_list_has_only_own_profile_data` (l.108; count 1 + valores próprios + `assertStringNotContainsString` do telefone e da data do colega) | ✅ |
| AC14: ficha de outra unidade / outra barbearia → 404 `STAFF_NOT_FOUND` | `UpdateStaffProfileTest.php › test_profile_of_another_tenant_is_not_found` (l.129; filial via `branchOf` e outra barbearia; banco intacto l.146-147) | ✅ |
| AC15: `public/{slug}/staff` e disponibilidade pública sem `phone`/`birthday` | `UpdateStaffProfileTest.php › test_public_staff_does_not_expose_phone_or_birthday` (l.150) prova a rota `staff`. Disponibilidade: sem teste, mas o tipo não tem campo de profissional (`src/Domain/Orchestrator/PublicBooking/Data/AvailabilityData.php:15-19`) e o diff não toca a rota | ✅ (ver MENOR 3) |
| AC16: exportação traz `phone`/`birthday` em `team` | `src/Domain/Orchestrator/BarbershopAccount/Tests/Feature/BarbershopAccountTest.php › test_export_includes_staff_phone_and_birthday` (l.78); fonte `ExportBarbershopData.php:77` (`ListStaff` → `StaffDataMapper`) | ✅ |

Contagem: 8 ✅ / 0 ❌.

## Gates

| Gate | Resultado | Evidência |
|---|---|---|
| G5 ACs cobertos | ✅ | Tabela acima; testes AAA, asserções sobre a resposta HTTP e o banco, não sobre estado interno |
| G6 Isolamento e segurança | ✅ | `UpdateStaffProfile.php:19` usa `Staff::query()` (TenantScope) e lança `StaffNotFoundException`, provado para filial e outra barbearia (AC14). Gate de dona antes de qualquer consulta (`UpdateTeamStaffProfile.php:30-32`), então barbeiro não enumera ids. Log com `ContactMask::phone` (`UpdateTeamStaffProfile.php:36-40`; máscara em `src/Domain/Identity/Support/ContactMask.php:20-25`), sem aniversário. Rota autenticada (`auth:api`, `tenant`) com `whereNumber` (`StaffInvite/Routes/api.php:12`); não é pública, sem throttle novo exigido. Exclusão da conta apaga os dados: `staff.tenant_id` com `cascadeOnDelete` (`database/migrations/2026_11_20_130000_create_team_staff_tables.php:16`) |
| G10 Revisão independente | ✅ | 0 CRITICAL, 0 IMPORTANTE, 4 MENOR |

Outros pontos que montam ou serializam `StaffData`, conferidos (`grep StaffDataMapper::|new StaffData(`): `StaffPhotoUrls::forStaffList` copia os dois campos (`src/Domain/Orchestrator/StaffPhoto/Support/StaffPhotoUrls.php:47-48`), sem isso a lista e os PATCH perderiam os campos. Saídas HTTP com `StaffData`: `UpdateTeamStaffActive`, `UpdateTeamStaffPermissions`, `UpdateStaffPhoto` (todas com gate de dona, `UpdateStaffPhoto.php:35-37`), `InviteStaff` (ficha nova, campos nulos), `PresentStaffList` (barbeiro filtrado por `user_id`, `PresentStaffList.php:30-31`). `FindStaffById`/`FindStaffByUser*`/`CreateOwnerStaff`/`LinkStaffUser` são internas. Público: `PublicStaffData` intocado; `RequestBooking.php:112` lê só `id, user_id, name`. Mover de filial: `PlaceStaffInUnit.php:20-24` não copia `phone`/`birthday` (D1: a dona redigita). Fronteiras: `Team` não importa `Identity` no código de produção (`grep phone|birthday src/Domain/Team` só em Team); o orquestrador cruza `Identity`/`Team`, permitido (`tests/Feature/ArchitectureTest.php:29`). Migração só adiciona colunas nulas (sem perda de dado no `up`). Sem N+1 (campos na mesma linha de `staff`; G7 recebido: mesmo número de consultas para 1 e 5). Sem texto de UI, sem segredo.

## Achados

### MENOR

1. `src/Domain/Team/Tests/Feature/UpdateStaffProfileTest.php:105`: "nada muda" do AC12 só confere `phone` da própria ficha; o PATCH na ficha do colega (l.100) não tem conferência de banco, e `birthday` não é conferido. Deveria: assertar `phone` e `birthday` nulos nas duas fichas (spec AC12 "e nada muda", `02-spec.md:83`).
2. `src/Domain/Orchestrator/StaffInvite/Controllers/TeamStaffController.php:34`: `UpdateStaffProfileData` é validado na injeção, antes do gate em `UpdateTeamStaffProfile.php:30`, então o barbeiro com corpo inválido recebe 422, não 403 (AC12 diz 403). Não vaza dado e é o mesmo padrão de `updateActive`/`updatePermissions` (l.39+), por isso MENOR. Deveria: aceitar como padrão do projeto ou mover o gate para antes da validação em todas as rotas da equipe numa tarefa própria.
3. `src/Domain/Team/Tests/Feature/UpdateStaffProfileTest.php:150-165`: AC15 cita "a disponibilidade pública", mas o teste só chama `/api/public/rafael/staff`. Hoje a proteção vem do tipo (`AvailabilityData.php:15-19`). Deveria: acrescentar `GET /api/public/rafael/availability` com `assertStringNotContainsString('phone'|'birthday')` para travar regressão (G5: AC com teste que prova).
4. `src/Domain/Team/Data/UpdateStaffProfileData.php:23`: `Before('today')` usa o fuso da aplicação (`config/app.php:71`, padrão `UTC`), não o da unidade. Com fuso de Brasília, entre 21h e 24h o "hoje" local passa a ser aceito; em fuso adiante de UTC, "ontem" local poderia ser recusado. Impacto baixo (aniversário), mas a spec fala em "antes de hoje" (`02-spec.md:147`) e o resto do produto usa o fuso da unidade (`AvailabilityData.php:11`). Também falta teste dos limites aceitos (`1900-01-01` e ontem). Deveria: comparar com a data local da unidade ou registrar que UTC é aceito, e cobrir os limites.

Sem achado em: envelope (sucesso devolve o Data como as rotas irmãs; erros por exceção de domínio), padrão Action + Data (Team `UpdateStaffProfile` + orquestrador com o gate, como `UpdateTeamStaffActive`), `Optional` vs `null` (`UpdateStaffProfile.php:24-33`), migração com `down` simétrico, coluna `string(20)` comporta o máximo do regex (16).

## Veredito

**APROVADA.** Os 8 ACs têm teste que prova o comportamento observável; isolamento por tenant/unidade testado; nenhum ponto novo expõe telefone ou aniversário a colega ou ao público. Os 4 achados MENOR podem ir para a T8 ou uma tarefa de ajustes.
