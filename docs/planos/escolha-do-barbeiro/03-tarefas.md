# Escolha do barbeiro com foto — tarefas

Spec: `docs/planos/escolha-do-barbeiro/02-spec.md` (aprovada 2026-12-08). Decisão: rascunho em `04-decisao-rascunho.md` (vira `docs/decisoes/0013-escolha-do-barbeiro-com-foto.md`).
Referência visual: `01-concorrencia.md` (Figma, frame Início-carregado, bloco "Conheça os barbeiros").
Gates: `.claude/skills/linkcut-orquestrador/references/gates.md`. Cada tarefa: até 1 dia, pare ao terminar.
Ordem: T0 → T1 → T2 → T3 e T4 (T3 e T4 independentes entre si, ambas depois de T2) → T5. Esta decisão roda **antes** da T4 da 0006 (que acrescenta a prop `showAny` ao `StaffPicker.vue`); a nota foi deixada no plano da 0006. Se a 0006-T4 já tiver sido aplicada quando a T4 daqui começar, preserve `showAny`.
Executor: Cursor (T1 a T5), com revisão do Claude por tarefa. T0 é feita no chat do Claude, antes de passar a T1 ao Cursor.
Git do Cursor: cada tarefa numa branch própria `cursor/escolha-barbeiro-t<N>-*`, criada a partir da `main` atualizada; ao terminar, commit + `git push -u origin <branch>`. Sem merge na `main`, PR, force ou rebase: o Claude busca a branch, revisa e faz o merge.

Comandos de pronto (backend): `cd backend && vendor/bin/pint --test && php artisan test`
Comandos de pronto (frontend): `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`

## T0 — Gate de arquitetura (skill `arquiteto-software`, ~0,5 h)
Status: ✅ 2026-12-08 — aceito com ajuste, sem ADR novo (ver spec seção 7, "Gate T0"). Regra para T1–T2: o `Orchestrator/StaffPhoto` não lê o Model `Image`; usa só `Settings\Actions\EnsureImagesExist` e `Settings\Actions\ListImageUrls`, como `Orchestrator/Catalog`.
Pergunta: a foto do barbeiro guarda `staff.avatar_image_id` (Team) apontando para `images` (Settings); a URL é resolvida em `Orchestrator/StaffPhoto`; `Settings/Actions/PruneUnusedImages.php` passa a considerar `staff.avatar_image_id` como referência (precedente: `products`). Isso respeita o ADR 0001 e o `ArchitectureTest`, ou exige ADR?
Pronto: resposta registrada na seção 3 da decisão 0013 (aceito / aceito com ajuste / recusado). Recusado: spec volta para revisão e T1+ ficam bloqueadas.

## T1 — Coluna e Prune (backend, ~0,5 dia)
Status: ✅ 2026-12-08 — Cursor `1cd0eef` (branch `cursor/escolha-barbeiro-t1-112a`), revisada pelo Claude e mergeada na `main`.
ACs: AC17.
Arquivos: migration nova `backend/database/migrations/2026_12_xx_000000_add_avatar_image_id_to_staff.php` (bigint unsigned nullable, índice, FK `nullOnDelete` para `images`); `backend/src/Domain/Team/Models/Staff.php` (fillable/cast); `backend/src/Domain/Team/Actions/SetStaffAvatarImage.php` (novo, grava id, não conhece `Image`); `backend/src/Domain/Settings/Actions/PruneUnusedImages.php` (referência `staff.avatar_image_id` por nome de tabela, como `products`).
Não tocar: coluna `staff.avatar` (fica, sai depois — D5), `frontend/`, rotas.
Testes (AAA): `Settings/Tests/Feature/ImageUploadTest.php` (ou o teste do Prune que existir) — `test_prune_keeps_an_image_used_as_barber_photo` e `test_prune_removes_it_once_unused`.
Gates: G1, G2, G5, G9, G10.

## T2 — API da foto e rota pública (backend, ~1 dia; depois de T1)
Status: ✅ 2026-12-10 — Cursor (`b73d1fc` + correção `d046d77`), revisada e mesclada na `main`.
ACs: AC10, AC11, AC12, AC13, AC14, AC15, AC16, AC18, AC21.
Arquivos (criar): `backend/src/Domain/Orchestrator/StaffPhoto/Actions/UpdateStaffPhoto.php`, `Actions/ListPublicStaffWithPhotos.php`, `Data/UpdateStaffPhotoData.php`, `Controllers/StaffPhotoController.php`, `Routes/api.php` (`PUT team/staff/{id}/photo`, `auth:sanctum` + `tenant`, só dono — `OWNER_REQUIRED`), validação da imagem por `Settings\Actions\EnsureImagesExist` como em `Orchestrator/Catalog/Actions/CreateCatalogProduct.php:40` (imagem de outro tenant/inexistente = erro de domínio 422, com chave em `frontend/src/i18n/pt-BR.ts` `errors.api.*`); `Tests/Feature/StaffPhotoTest.php`.
Arquivos (editar): `backend/src/Domain/Team/Actions/ListPublicStaff.php` (devolve também `avatar_image_id`), `backend/src/Domain/Team/Support/StaffDataMapper.php` e `Team/Data/StaffData.php` (expõem `avatar_image_id`), `backend/src/Domain/Orchestrator/StaffInvite/Controllers/TeamStaffController.php` (só o `index`: a lista do painel `GET team/staff` passa a devolver `avatar` com a URL, resolvida por uma Action `Orchestrator/StaffPhoto/Actions/PresentStaffList.php` via `Settings\Actions\ListImageUrls` (uma chamada para a lista toda)), `backend/src/Domain/Orchestrator/PublicBooking/Controllers/PublicBookingController.php` (só o método da lista de barbeiros passa a chamar `ListPublicStaffWithPhotos`), `backend/tests/Feature/QueryBudgetTest.php` (caso novo).
Contrato: `PublicStaffData.avatar` continua `?string`, agora com URL resolvida (via `Settings\Actions\ListImageUrls`, uma chamada para a lista toda).
Não tocar: `MoveStaff.php` (foto não acompanha — Fora do MVP), `frontend/`, `Settings/Actions/UploadImage.php`.
Testes (AAA, `StaffPhotoTest`): `test_owner_sets_a_barber_photo_and_public_list_shows_its_url` (AC10, AC16), `test_owner_removes_the_photo` (AC11), `test_image_from_another_tenant_is_refused` (AC12), `test_barber_from_another_tenant_is_not_found` (AC13), `test_public_list_never_leaks_other_tenant_photos` (AC14), `test_non_owner_is_rejected` (AC15), `test_team_list_shows_the_photo_url` (base do AC19); `QueryBudgetTest::test_public_staff_with_photos_takes_the_same_queries_whatever_the_team_size` (AC18). `ArchitectureTest` verde (AC21).
Gates: G1, G2, G5, G6 (isolamento), G7 (rota pública: k6 `loadtest/public.js`), G9, G10.

## T3 — Foto no painel de equipe (frontend, ~0,5 dia; depois de T2)
Status: ✅ 2026-12-10 — Cursor (`276c9c9`), revisada e mesclada na `main`. Smoke G8 (375 px e desktop) fica para a T5, junto com a T4.
ACs: AC19, AC20, AC9 (textos desta tela).
Arquivos: `frontend/src/Domain/Team/TeamView.vue` (foto ou inicial no item; para o dono, `ImageUploader` `shape="circle"` para trocar/remover), `frontend/src/Domain/Team/team.api.ts` (`setStaffPhoto(id, imageId | null)`), `team.store.ts`, `team.model.ts`, `frontend/src/i18n/pt-BR.ts`; testes `frontend/src/Domain/Team/__tests__/TeamView.test.ts` e `team.api.test.ts`.
Upload do arquivo: reusar `uploadImage` de `frontend/src/Domain/Settings/settings.api.ts`. Antes, conferir se o front permite `Team` importar de `Settings`; se não, mover o helper para `frontend/src/http/` sem mudar o comportamento.
Não tocar: `backend/`, `components/ui/ImageUploader.vue`, `Domain/Schedule/*`.
Testes (AAA): `shows each barber photo or initial`, `only the owner sees the change photo control` (AC19), `keeps the previous photo when the upload fails` (AC20); `team.api.test.ts` `sends PUT team/staff/{id}/photo`.
Gates: G3, G5, G6 (i18n), G8 (smoke 375 px e desktop), G9, G10.

## T4 — Seletor em cards com foto no agendamento (frontend, ~1 dia; depois de T2)
Status: ⏳
ACs: AC1, AC2, AC3, AC4, AC5, AC6, AC7, AC8, AC9.
Formato (D4 = A): card retrato 3:4, cerca de 2 visíveis na largura do modal; foto ocupando o card, nome embaixo à esquerda sobre gradiente; sem foto, inicial grande sobre fundo neutro no mesmo tamanho; "Qualquer um disponível" primeiro, mesmo tamanho, ícone de grupo e legenda; selecionado com anel + ícone de check.
Arquivos: criar `frontend/src/Domain/Schedule/StaffCard.vue` (componente novo: passar antes pela skill `linkcut-evoluir-design-system` para confirmar tokens e se fica em `Domain/Schedule`); editar `frontend/src/Domain/Schedule/StaffPicker.vue` (mesmo contrato: `v-model`, `staff`, `isLoading`, `label`, e `showAny` só se a 0006-T4 já o tiver criado; manter a chave `ANY_KEY` para "qualquer um", citada pela 0011-T7; `role="radiogroup"` / `role="radio"` + `aria-checked`; manter `HorizontalScroller` e `selected-key`), `frontend/src/i18n/pt-BR.ts`; testes `frontend/src/Domain/Schedule/__tests__/StaffPicker.test.ts` (novo) e `BookingModalStaff.test.ts` segue verde.
Não tocar: `BookingModal.vue` (só se for preciso repassar prop), `backend/`, `components/ui/*`.
Testes (AAA, `StaffPicker.test.ts`): `renders a radiogroup with any plus one card per barber` (AC1), `shows the barber photo and name` (AC2), `falls back to the initial when there is no photo` (AC3), `any is checked by default` (AC4), `clicking a card checks only it and emits its id` (AC5), `enter and space select the focused card` (AC6), `shows placeholders while loading` (AC7), `keeps scrolling to the selected card` (AC8); AC9 typecheck + nenhum literal no template.
Gates: G3, G5, G6 (i18n, acessibilidade), G8 (smoke 375 px e desktop, comparar com o Figma), G9, G10.

## T5 — Fechamento (~0,5 h)
Status: ⏳
Registrar na seção 7 da decisão 0013: o que foi aplicado, que a foto não acompanha o barbeiro ao mudar de unidade (`MoveStaff.php:103`) e que `staff.avatar` fica para remoção futura. Atualizar `docs/decisoes/README.md` (status) e `docs/proximos-passos.md` se existir.
