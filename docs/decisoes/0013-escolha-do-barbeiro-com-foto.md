# 0013. Escolha do barbeiro com foto no agendamento

- **Status:** Em execução
- **Data da decisão:** 2026-12-08
- **Origem:** chat de projeto de módulo (skill `linkcut-projetar-modulo`) com o dono
- **Base:** `docs/adr/0001` (monólito modular; fronteiras). Gate T0 com `arquiteto-software`: aceito com ajuste, sem ADR novo (2026-12-08).

## 1. Contexto
No modal "Agendar horário" do link da bio, o seletor de barbeiro é uma fileira de chips com o nome e uma inicial. O dono: "fica difícil até mesmo localizar que ali é um bloco de seleção de profissionais"; pediu fotos dos barbeiros, não apenas o nome. Hoje não há como cadastrar foto de barbeiro: `staff.avatar` existe, mas nada grava nele (upload adiado em `docs/decisoes/0002-filiais-e-equipe-telas.md:175`).
O dono adotou o Figma "Barber app (Community) (Copy)" como referência de fluxo e visual do produto daqui em diante.

## 2. Decisões do dono
- O seletor do agendamento vira cards com foto, em retrato 3:4, cerca de 2 visíveis, nome sobre a foto (como no Figma); "Qualquer um disponível" é o primeiro card, mesmo tamanho, com ícone de grupo.
- Sem foto, o card mantém o formato e mostra a inicial.
- A foto do barbeiro usa o mecanismo `Image` já existente: coluna `staff.avatar_image_id`, upload por `POST /api/settings/images`, limpeza por `PruneUnusedImages` (D1 = A).
- Só o dono sobe ou remove a foto, no painel de equipe (D2 = A).
- O barbeiro-dono não herda a foto de perfil da barbearia (D3 = B).
- A coluna `staff.avatar` fica sem uso e sai em migration futura (D5 = A).

## 3. Referências
- **Spec:** `docs/planos/escolha-do-barbeiro/02-spec.md` (aprovada; 21 ACs). **Tarefas:** `docs/planos/escolha-do-barbeiro/03-tarefas.md` (T0–T5).
- **Figma (referência do produto):** https://www.figma.com/design/hSoYi7zoSMQMkWGhP3nToJ/Barber-app--Community---Copy-?node-id=1003-8056 — frame "Início-carregado", bloco "Conheça os barbeiros": cards em retrato, foto inteira, nome embaixo à esquerda. Nota, favoritar e "Ver mais" do Figma não entram. Resumo em `docs/planos/escolha-do-barbeiro/01-concorrencia.md`.
- **Código:** `frontend/src/Domain/Schedule/StaffPicker.vue`, `BookingModal.vue:391-393`; `backend/src/Domain/Team/Actions/ListPublicStaff.php`; `Settings/Actions/UploadImage.php`, `PruneUnusedImages.php`.
- **Resultado do gate T0 (arquiteto-software, 2026-12-08):** aceito com ajuste, sem ADR novo. Aplica o ADR 0001 como o `Orchestrator/Catalog` faz com `products.image_id`: validar a imagem com `Settings\Actions\EnsureImagesExist` (`Orchestrator/Catalog/Actions/CreateCatalogProduct.php:40`), resolver URLs com `Settings\Actions\ListImageUrls` (`PresentCatalogProducts.php:56`), Prune consultando a tabela por nome (`PruneUnusedImages.php:35`). O `Orchestrator/StaffPhoto` não lê o Model `Image`; o `Team` só guarda o inteiro.

## 4. Como aplicar
- [x] **P1 — Gate de arquitetura (T0).** Confirmar com `arquiteto-software` a fronteira Team↔Settings (`Orchestrator/StaffPhoto`, Prune conhecendo `staff`).
  - **Aceite:** resultado escrito na seção 3; se recusado, parar e marcar Bloqueado.
- [x] **P2 — Coluna e Prune (T1).** Migration `staff.avatar_image_id`, `SetStaffAvatarImage`, Prune considera a coluna.
  - **Aceite:** testes do Prune (mantém imagem em uso como foto; apaga quando sem uso) verdes; `php artisan test` e `pint --test` verdes.
- [x] **P3 — API da foto e rotas de leitura (T2).** `PUT /api/team/staff/{id}/photo` (só dono); `GET /api/public/{slug}/staff` e `GET /api/team/staff` com URL resolvida.
  - **Aceite:** `StaffPhotoTest` (AC10–AC16) e caso novo do `QueryBudgetTest` (AC18) verdes; `ArchitectureTest` verde.
- [x] **P4 — Foto no painel de equipe (T3).** `TeamView` mostra foto ou inicial; dono troca/remove com `ImageUploader`.
  - **Aceite:** `TeamView.test.ts` (AC19, AC20) e `team.api.test.ts` verdes; typecheck e build verdes.
- [ ] **P5 — Seletor em cards (T4).** `StaffCard` + `StaffPicker` em radiogroup. Roda antes da T4 da 0006; se ela já estiver aplicada, preservar `showAny`.
  - **Aceite:** `StaffPicker.test.ts` (AC1–AC8) e `BookingModalStaff.test.ts` verdes; nenhum texto solto (AC9); smoke em 375 px.
- [ ] **P6 — Fechamento (T5).** Registrar na seção 7 e atualizar o índice.
  - **Aceite:** seção 7 preenchida; `docs/decisoes/README.md` com status atualizado.

## 5. Fora do escopo
- Nota/estrela por barbeiro, favoritar, "Ver mais", perfil do barbeiro com foto grande.
- Avatar no resumo da reserva; foto em agenda, e-mails ou painel do cliente.
- Barbeiro subir a própria foto; recorte da foto no navegador.
- Foto acompanhar o barbeiro ao mudar de unidade (`MoveStaff.php:103`): no destino aparece a inicial.
- Remover a coluna `staff.avatar`.
- Aplicar o Figma em outras telas (entrada, painel do cliente): serão módulos próprios.

## 6. Perguntas abertas
- Nenhuma.

## 7. Execução
<!-- Executor desta decisão: Cursor, tarefa a tarefa, com revisão do Claude. A rotina agendada não a executa. -->

### 2026-12-08 — T1 (P2) feita pelo Cursor, revisada pelo Claude
- **Feito:** migration `2026_12_08_100000_add_avatar_image_id_to_staff.php` (coluna + índice; FK `nullOnDelete` para `images` só fora do SQLite), `Staff` com `avatar_image_id` (fillable, cast int), `Team/Actions/SetStaffAvatarImage.php` (não conhece `Image`), `PruneUnusedImages` considera `staff.avatar_image_id`.
- **Testes:** `ImageUploadTest::test_prune_keeps_an_image_used_as_barber_photo` e `::test_prune_removes_it_once_unused` passam; `ArchitectureTest` verde; `pint --test` verde. Suíte completa: as mesmas 29 falhas da `main` (`171a13e`) no container de teste sem `.env`, nenhuma nova.
- **Observação:** sem FK no SQLite (testes), a coluna não vira null se a imagem for apagada; na prática o Prune não apaga imagem referenciada. Em MySQL a FK existe.
- **Próximo:** T2 (P3).

### 2026-12-10 — T2 (P3) feita pelo Cursor, revisada pelo Claude
- **Feito:** `PUT /api/team/staff/{id}/photo` (só dono; `Orchestrator/StaffPhoto`, usa só `EnsureImagesExist` e `ListImageUrls`); `GET /api/team/staff`, `GET /api/public/{slug}/staff` e os `PATCH .../active` e `.../permissions` devolvem `avatar` com a URL resolvida (uma chamada para a lista toda, em `StaffPhoto/Support/StaffPhotoUrls.php`). `PublicStaffData` esconde o `avatar_image_id`. O antigo `StaffInvite/Actions/PresentStaffList.php` saiu (substituído pelo de `StaffPhoto`).
- **Revisão:** a primeira entrega (`b73d1fc`) deixava os `PATCH` sem foto (a store do front troca o barbeiro pela resposta e a foto sumiria) e tinha a resolução de URL copiada em três lugares; o Cursor corrigiu em `d046d77`, com `StaffPhotoTest::test_toggling_active_or_permissions_keeps_the_photo_url`.
- **Testes:** `StaffPhotoTest` (AC10–AC16), `QueryBudgetTest` (AC18), `ArchitectureTest` e `ImageUploadTest` verdes; `pint --test` verde. Merge com a 0005 (T1/T7) teve conflito só no `QueryBudgetTest` (dois testes novos no mesmo ponto; ficaram os dois). Suíte completa após o merge: as mesmas 29 falhas de ambiente da `main`, nenhuma nova.
- **Próximo:** T3 (P4, foto no painel de equipe) e T4 (P5, seletor em cards), independentes entre si.

### 2026-12-10 — T3 (P4) feita pelo Cursor, revisada pelo Claude
- **Feito:** `TeamView.vue` mostra a foto do barbeiro (ou a inicial) em cada card; o dono troca ou remove pelo `ImageUploader` (`shape="circle"`), que envia o arquivo por `uploadImage` (`Settings/settings.api.ts`, importação entre domínios já usada por Catalog, Client e outros) e grava com `PUT /team/staff/{id}/photo` (`team.api.ts` `setStaffPhoto`, `team.store.ts` `setPhoto`). Erro de envio aparece no próprio uploader e a foto anterior fica. Texto novo `team.photo` em `pt-BR.ts`.
- **Testes:** `TeamView.test.ts` (`shows each barber photo or initial`, `only the owner sees the change photo control`, `keeps the previous photo when the upload fails`) e `team.api.test.ts` (`sends PUT team/staff/{id}/photo`). `npm run typecheck`, `npx vitest run` (504/504) e `vite build` verdes. Numa das rodadas `MoveStaff.test.ts` falhou 2 casos por carga (jsdom lento); passa isolado e na rodada seguinte, igual na `main`.
- **Observação para a T5:** o dono vê a foto duas vezes no card (o avatar de 48 px no topo e o círculo de 96 px do uploader logo abaixo). Conferir no smoke G8 e, se incomodar, mostrar o avatar do topo só para quem não é dono.
- **Próximo:** T4 (P5, seletor em cards), depois T5.
