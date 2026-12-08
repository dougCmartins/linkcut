# Escolha do barbeiro com foto — spec
Status: aprovada   Data: 2026-12-08

## 1. Problema e público
No modal "Agendar horário" do link da bio (`/:slug`), o seletor de barbeiro é uma fileira de chips ("Qualquer um disponível", "C Carla Mendes" com inicial num círculo) em `frontend/src/Domain/Schedule/StaffPicker.vue`. Não parece um bloco de seleção de profissionais; é difícil achar e escolher.
Público: cliente final agendando em barbearia com 2 ou mais barbeiros (o seletor só aparece com 2+: `showsStaffPicker`, BookingModal.vue:115).
Resultado: seletor em cards com foto do barbeiro; dono cadastra a foto no painel de equipe; sem foto, o card continua card (fallback legível).

Fatos conferidos no código:
- `staff.avatar` é string nullable; todas as criações gravam `null` (CreateOwnerStaff.php:31, CreateStaffInvite.php:31, BackfillOwnerStaff.php:33, BackfillStaffSchedule.php:55). Não existe upload de foto de barbeiro.
- `PublicStaffData` tem `id`, `name`, `avatar` (string crua, sem URL resolvida). `ListPublicStaff` lê `Staff` direto, sem cache (a lista pública de barbeiros não passa por `PublicSettingsCache`).
- Upload existente: `POST /api/settings/images` (`Settings/Actions/UploadImage.php`, `AssertOwner::handle()` = só o dono; WebP até 1600 px; `throttle:uploads`) devolve `{id, url}`. A imagem só é "usada" quando algo a referencia; `PruneUnusedImages` apaga as não referenciadas (referências conhecidas: profile avatar/background, portfolio, products).
- `Image` pertence ao domínio Settings (tenant-scoped). `ArchitectureTest` proíbe domínio importar domínio; cruzamentos vivem em `Orchestrator/`. Rotas de equipe (`/api/team/staff*`) vivem em `Orchestrator/StaffInvite` (TeamStaffController); a rota pública de barbeiros está em `Orchestrator/PublicBooking` e chama `Team\ListPublicStaff`.
- Painel de equipe: `frontend/src/Domain/Team/TeamView.vue` lista `<li>` por barbeiro (nome + status, sem foto).
- `ImageUploader.vue` (DS) já tem `shape="circle"|"square"`, upload, remover, erro; usado em LinkSettingsTab com `uploadImage` de `settings.api.ts:310`.
- `MoveStaff.php:103` copia `avatar` ao mover barbeiro entre unidades (tenants).

## 2. Concorrência (resumo de 01-concorrencia.md)
Não houve pesquisa de concorrentes nesta rodada (não verificado). A fonte única é o Figma indicado pelo dono como projeto modelo.
| Referência | Como resolve | Ponto forte | Ponto fraco | Fonte |
|---|---|---|---|---|
| Figma "Barber-app (Community) (Copy)", frame Início-carregado | Fileira rolável de cards em retrato (~2 visíveis); foto ocupa o card; nome embaixo à esquerda sobre a foto | Reconhece-se como seletor de longe; foto protagonista | Traz nota, favoritar e "Ver mais" (sem equivalente no linkcut) | docs/planos/escolha-do-barbeiro/01-concorrencia.md (Figma, node 1003-8056, acesso 2026-12-08) |
Diferencial do linkcut: manter "Qualquer um disponível" como primeira opção (card), filtrar por serviços (já existe) e funcionar bem sem foto.

## 3. Escopo
MVP:
1. `StaffPicker.vue` reescrito em cards (foto, nome sobreposto com gradiente, estado selecionado visível, role radio) mais card "Qualquer um disponível" com ícone de grupo; fallback sem foto no mesmo formato de card.
2. Backend: o barbeiro passa a ter foto via mecanismo escolhido em D1; a rota pública devolve a URL já resolvida.
3. Endpoint para o dono definir/remover a foto de um barbeiro.
4. Painel de equipe (`TeamView.vue`): foto do barbeiro no item da lista e botão de trocar/remover (dono) com `ImageUploader`.
5. Textos novos via i18n (pt-BR).
Fora do MVP:
- Nota/estrela por barbeiro, favoritar, "Ver mais", perfil do barbeiro (01-concorrencia.md).
- Inverter o fluxo (barbeiro antes do serviço); barbeiro pré-escolhido com foto grande no topo.
- Avatar pequeno + nome na linha "Barbeiro" do resumo da reserva (aparece no Figma; não pedido agora).
- Recorte/ajuste da foto no navegador; foto em outras telas (agenda, e-mails, painel do cliente).
- Upload pelo próprio barbeiro (D2 = A) e herança da foto de perfil pelo barbeiro-dono (D3 = B).
- Remover a coluna legada `staff.avatar` (D5 = A: migration posterior).
- Levar a foto junto ao mover barbeiro entre unidades (ver Riscos).
- Mudar o tamanho de cards em outras telas ou aplicar o Figma além do seletor.

## 4. Critérios de aceite
(Teste previsto entre colchetes. Back = PHPUnit em `Domain/<X>/Tests/Feature`; Front = Vitest.)
AC1: Dado barbearia com 2+ barbeiros, quando o cliente abre o modal, então o seletor mostra um card por barbeiro mais o card "Qualquer um disponível", dentro de um grupo `role="radiogroup"` com rótulo. [Front: StaffPicker.test.ts]
AC2: Dado barbeiro com foto, quando o card é renderizado, então mostra a foto (img com `src` da URL pública, `alt` vazio por o nome já estar no card) e o nome visível sobre ela. [Front: StaffPicker.test.ts]
AC3: Dado barbeiro sem foto, quando o card é renderizado, então mostra o fallback (inicial do nome sobre fundo neutro, no mesmo tamanho do card com foto) e o nome. [Front: StaffPicker.test.ts]
AC4: Dado nenhum barbeiro escolhido, quando o seletor abre, então "Qualquer um disponível" está com `aria-checked="true"` e os demais `false`. [Front]
AC5: Dado card selecionado, quando o cliente clica em outro, então só ele tem `aria-checked="true"`, o v-model recebe o id e o card ativo tem indicador visual que não depende só de cor (anel + ícone de check). [Front]
AC6: Dado foco em um card, quando o cliente usa Enter/Espaço, então seleciona; o foco tem anel visível. [Front]
AC7: Dado lista carregando, quando o seletor renderiza, então mostra placeholders com a mesma altura dos cards (sem salto de layout). [Front]
AC8: Dado mais cards que a largura, quando o card selecionado está fora da vista, então a fileira rola até ele (comportamento `selected-key` do HorizontalScroller já existente se mantém). [Front]
AC9: Dado todo texto novo (rótulo do card "Qualquer um", legenda do card de grupo, rótulos do upload da equipe), então existe em `pt-BR.ts` e nenhum literal aparece no template. [Front: teste de i18n existente do projeto, ou assert por chave; confirmar nome na R3]
AC10: Dado dono logado e barbeiro da própria unidade, quando envia a foto (id da imagem já enviada), então `GET /api/public/{slug}/staff` devolve a URL da foto desse barbeiro. [Back: StaffPhotoTest]
AC11: Dado dono, quando remove a foto (id nulo), então a rota pública volta a devolver `avatar: null` para ele. [Back: StaffPhotoTest]
AC12: Dado dono da barbearia A, quando tenta usar como foto uma imagem da barbearia B (ou id inexistente), então recebe erro de domínio 422 e nada é gravado. [Back: StaffPhotoTest, isolamento]
AC13: Dado dono da barbearia A, quando tenta definir foto de barbeiro da barbearia B, então recebe 404 (TenantScope). [Back: StaffPhotoTest, isolamento]
AC14: Dado barbearias A e B cada uma com barbeiro com foto, quando se lê `/api/public/a/staff`, então a resposta só contém barbeiros e URLs de A (nunca de B). [Back: StaffPhotoTest, isolamento na URL pública]
AC15: Dado usuário que não é dono (barbeiro/cliente/anônimo), quando chama o endpoint de foto, então 403 `OWNER_REQUIRED` (ou 401 anônimo) e nada é gravado (D2 = A: só o dono). [Back]
AC16: Dado foto trocada, quando o cliente recarrega a lista pública, então vê a URL nova na hora (a rota pública de barbeiros não usa cache; D3 = B, então a foto de perfil não entra aqui). [Back: StaffPhotoTest lê antes e depois; se a R2 introduzir cache, o teste vira "cache esquecido ao trocar foto"]
AC17: Dado imagem usada como foto de barbeiro, quando roda `PruneUnusedImages`, então a imagem não é apagada; sem uso, é apagada. [Back: Settings PruneUnusedImagesTest ampliado]
AC18: Dado a rota pública de barbeiros, quando há 1 ou 5 barbeiros (todos com foto), então o número de queries é igual (sem N+1 ao resolver URLs: uma consulta de imagens por `ListImageUrls`). [Back: QueryBudgetTest, novo caso ao lado de `test_the_public_staff_filtered_by_service_...`]
AC19: Dado a lista de equipe do painel, quando renderiza, então cada barbeiro mostra a foto (ou fallback) e, para o dono, o botão de trocar/remover; para não-dono não aparece o botão. [Front: TeamView.test.ts]
AC20: Dado erro no envio da foto (arquivo inválido ou falha da API), quando o dono envia, então a mensagem de erro aparece no `ImageUploader` e a foto anterior permanece. [Front: TeamView.test.ts]
AC21: Dado a rota `PUT` de foto, então ela tem controller fino chamando Action e entrada via Data; erros usam exceção de domínio com `getErrorCode` traduzida pelo i18n `errors.api.*`. [Back: ArchitectureTest continua verde; i18n da chave de erro conferida]

## 5. Backend (Laravel, padrão de base-linkcut.md)
- Domínio/pasta: dado em `Team` (coluna), resolução de URL e regra "imagem do mesmo tenant" em `Orchestrator/StaffPhoto` (novo, cruza Team e Settings). Cruza fronteira: **gate T0 com arquiteto-software antes de implementar** (nova coluna FK para tabela de outro domínio e Prune de Settings referenciando `staff`; há precedente de Prune referenciando tabela `products` por nome).
- Actions (Orchestrator/StaffPhoto): `UpdateStaffPhoto` (entrada `UpdateStaffPhotoData{id: int, image_id: ?int}` → `StaffData`): valida dono, barbeiro do tenant, imagem do tenant (`Settings\Actions\EnsureImagesExist`), grava; `ListPublicStaffWithPhotos` (entrada `PublicStaffQueryData` → `DataCollection<PublicStaffData>`): chama `Team\ListPublicStaff`, faz uma consulta `Settings\Actions\ListImageUrls` e preenche a URL. O controller `PublicBookingController::staff` passa a chamar esta Action.
- Team: `ListPublicStaff` passa a devolver também `avatar_image_id` (leitura de `staff.avatar_image_id`); nova Action `SetStaffAvatarImage` (grava id; sem conhecer Image). `StaffDataMapper`/`StaffData` expõem `avatar` com a URL no painel (resolvida na Orchestrator `PresentStaffList`).
- Data (Spatie): `UpdateStaffPhotoData` (`image_id`: `?int`, `min:1`); `PublicStaffData.avatar` continua `?string`, agora com a URL resolvida (mantém o contrato do front; não renomear no MVP).
- Models/migrations: `staff.avatar_image_id` bigint unsigned nullable, índice, FK `nullOnDelete` para `images`; migration de dados: nenhuma (hoje todos os `avatar` são null no código; confirmar em produção não é possível daqui: "não verificado"); coluna legada `avatar` fica sem uso e sai em migration posterior (Fora do MVP).
- Rotas/API: `PUT /api/team/staff/{id}/photo` body `{image_id: int|null}`, `auth:sanctum` + middleware `tenant`, dono; resposta `StaffData`. Upload do arquivo reusa `POST /api/settings/images` (não duplicar). `GET /api/public/{slug}/staff` mantém o formato, com URL em `avatar`; mantém `throttle`.
- Jobs/eventos/filas: nenhum. Cache: lista pública de barbeiros não é cacheada (conferido).
- Testes: `Orchestrator/StaffPhoto/Tests/Feature/StaffPhotoTest.php` (AC10-AC16), `Settings/Tests/Feature` (AC17), `tests/Feature/QueryBudgetTest.php` (AC18), `ArchitectureTest` (AC21). AAA em todos.

## 6. Frontend (Vue)
- Telas/rotas: modal de agendamento (`BookingModal.vue`, só repassa props; contrato do `StaffPicker` com `v-model`, `staff`, `isLoading`, `label` inalterado) e `/painel/equipe` (`TeamView.vue`).
- Componentes do DS reutilizados: `HorizontalScroller` (já no picker), `ImageUploader` (shape `circle`), `SmartImage`, `BaseCard`/tokens (`rounded-card`, `ring-line`, `bg-raised`, `bg-accent`).
- Componentes novos (passam por linkcut-evoluir-design-system): `StaffCard` (card de profissional: foto/fallback, nome com gradiente, estado selecionado, slot de ícone para "Qualquer um"). Nasce em `Domain/Schedule` e só sobe para `components/ui` se outro uso aparecer (decisão do DS: não verificada, `base-ds.md` não foi relido nesta rodada). Passar pelo skill antes de implementar.
- Estados: carregando (placeholders na altura do card, AC7), vazio (seletor não aparece com menos de 2 barbeiros, comportamento atual), erro (lista falha: cai em "Qualquer um", comportamento atual de `loadEligibleStaff`; confirmar na R3), sucesso (AC1-AC6). Equipe: enviando (ImageUploader `isBusy`), erro (AC20).
- API front: `team.api.ts` ganha `setStaffPhoto(id, imageId|null)`; `team.store.ts` atualiza o membro; `uploadImage` vem de `settings.api.ts` (importar Settings a partir de Team no front: checar a regra de import do front antes; senão mover o helper para `http`/`utils`).
- Testes: `StaffPicker.test.ts` (AC1-AC8), `TeamView.test.ts` (AC19, AC20), `team.api.test.ts` (chamada do PUT), i18n (AC9). `npm run typecheck`, `npx vitest run`, `npm run build`.

## 7. Riscos e decisões
Riscos:
- Fronteira de domínio: foto do barbeiro mistura Team e Settings (Image). Resolvida só em Orchestrator; Prune de Settings passa a conhecer a tabela `staff` por nome (precedente: `products`).
- Mover barbeiro entre unidades (`MoveStaff.php:103` copia `avatar`): a imagem pertence ao tenant de origem e, por TenantScope, não resolve no destino. No MVP a foto não acompanha; o card cai no fallback até o dono do destino enviar outra (D1 = A). Registrar na `docs/decisoes` ao fechar.
- Foto de pessoa é dado pessoal: URL pública da imagem em disco `public` (mesmo padrão das demais imagens). Remover a foto só desvincula; o arquivo sai no próximo Prune (até `older_than_hours`).
- Largura do modal não foi medida: quantos cards cabem por vez depende de D4.

Decisões (dono, 2026-12-08: "seguir recomendações"):
- D1 = A: nova coluna `staff.avatar_image_id` reaproveitando `Image` (mesmo upload `POST /api/settings/images`, WebP, Prune). Cruza Team↔Settings: **gate T0 com a skill `arquiteto-software`** confirma a fronteira (Orchestrator/StaffPhoto + Prune de Settings conhecendo `staff`) antes da T1. Se o arquiteto recusar, a spec volta para revisão.
- D2 = A: só o dono sobe/remove a foto, no painel de equipe.
- D3 = B: o barbeiro-dono não herda a foto de perfil (que vira logo nos e-mails, BookingEmails.php:65); sem foto própria, fallback com inicial.
- D4 = A: card em retrato grande (proporção 3:4, cerca de 2 visíveis), igual ao Figma, que o dono adotou como projeto modelo; "Qualquer um disponível" no mesmo tamanho, com ícone de grupo e legenda. (Sem recomendação técnica na rodada; escolhido por seguir a referência adotada.)
- D5 = A: ignorar `staff.avatar` agora (nenhuma criação grava valor; produção não verificada) e removê-la em migration posterior (Fora do MVP).

Gate T0 (arquiteto-software, 2026-12-08): **aceito com ajuste, sem ADR novo.** É aplicação direta do ADR 0001 (composição no `Orchestrator`), com precedente idêntico em produção: `products.image_id` com FK para `images` (`2026_11_03_100000_create_products_table.php:20`), validação por `Settings\Actions\EnsureImagesExist` em `Orchestrator/Catalog/Actions/CreateCatalogProduct.php:40`, URLs por `Settings\Actions\ListImageUrls` em `PresentCatalogProducts.php:56` e `PruneUnusedImages.php:35` consultando `products` por nome. Ajuste: o `Orchestrator/StaffPhoto` **não** lê o Model `Image`; usa só essas duas Actions públicas do Settings (ADR 0001, leitura por contrato). `Team` guarda apenas o inteiro `avatar_image_id` e não importa nada de Settings. `ArchitectureTest` cobre.

## 8. Tarefas sugeridas
R1 backend base: migration + Team (`SetStaffAvatarImage`, leitura do id) + Prune; pare ao terminar (AC17).
R2 API + testes: `Orchestrator/StaffPhoto` (PUT foto, lista pública com URL), QueryBudget e isolamento; pare ao terminar (AC10-AC16, AC18, AC21).
R3 telas: `StaffCard` + `StaffPicker` + i18n, depois upload no `TeamView`; pare ao terminar (AC1-AC9, AC19, AC20).
R4 polimento: acessibilidade (foco, check), revisão visual contra o Figma, registro em `docs/decisoes`; pare ao terminar.
