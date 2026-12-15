# 0010. Conta e acesso

- **Status:** Aplicado (2026-12-15)
- **Data da decisão:** 2026-12-07
- **Origem:** chat do arquiteto (dono aceitou as 13 recomendações D1-D13 em 2026-12-07: "Aceito todas")
- **Base:** `docs/planos/conta-e-acesso/02-spec.md`; decisões 0003 (movimento e empréstimo de barbeiro) e 0008 (telas da dona só para a dona); `docs/planos/_registros/decisoes.md` (entrada de 2026-12-07)

## 1. Contexto
A dona e o barbeiro não conseguem trocar a própria senha no painel; a ficha do profissional não tem telefone nem aniversário; desligar um profissional não o remove de verdade (sem lista "Removidos") e, pior, ele continua entrando no painel; e a dona não tem como passar a conta para outra pessoa. O módulo fecha F13, F65, F123/F169 e F231 do catálogo de concorrentes. A spec completa está em `docs/planos/conta-e-acesso/02-spec.md`; as tarefas em `docs/planos/conta-e-acesso/03-tarefas.md`.

## 2. Decisões do dono
- Telefone e aniversário ficam na ficha da unidade (`staff`), opcionais, editados só pela dona; o barbeiro vê só a própria ficha.
- Remover = desativar, nunca apagar; aba "Removidos" com "Restaurar"; botão "Remover" no lugar do toggle.
- Remover quem tem atendimentos pendentes/confirmados futuros é recusado com a lista.
- Removido perde o acesso: sessões revogadas e login recusado (`STAFF_INACTIVE`) até restaurar.
- Trocar a própria senha: só com a senha atual, 8 a 72 caracteres, encerra as outras sessões e mantém a atual.
- Trocar o dono da conta: em dois passos (a dona pede com a senha; o barbeiro aceita com a senha dele em até 7 dias); o novo dono é barbeiro da equipe com login e ficha ativos; a dona antiga vira barbeiro ativo com as 3 chaves da equipe no padrão do convite.
- Termos na tela: "dono da conta" e "Removidos"; o dono do produto revisa a redação final.

## 3. Referências
- **`barber-saas`:** nenhuma.
- **Concorrência:** `docs/planos/conta-e-acesso/01-concorrencia.md` (AppBarber/AppBeleza: lixeira "Removidos", Alterar Senha, Troca de Titularidade, ficha com celular e aniversário).
- **Código existente a reaproveitar:** `Client/Actions/ChangeClientPassword.php` (modelo da troca de senha), `Orchestrator/StaffMove/Actions/MoveStaff.php` (lista de atendimentos futuros), `Team/Actions/UpdateStaffActive.php`, `Orchestrator/StaffInvite/Actions/UpdateTeamStaffActive.php`, `EnsureUserPassword`, `PlaceStaffInUnit`.
- **Telas:** `Domain/Settings/SecuritySettingsTab.vue`, `Domain/Team/TeamView.vue`; sem Figma.

## 4. Como aplicar
Detalhe de cada passo (ACs literais, arquivos, testes, gates, comandos) em `docs/planos/conta-e-acesso/03-tarefas.md`. Um passo por tarefa, na ordem; o primeiro é correção de segurança.

- [x] **P1 — T1: removido perde o acesso.** `RevokeUserSessions`, recusa de login/refresh com `STAFF_INACTIVE`.
  - **Aceite:** AC22 (`test_removed_barber_cannot_sign_in_and_can_after_restore`) e `ArchitectureTest` verdes. Ver `03-tarefas.md` T1.
- [x] **P2 — T2: lixeira, `removed_at` e backfill.** Migration, remover/restaurar, lista com `removed_at`.
  - **Aceite:** AC17-AC20, AC23, AC24, AC26, AC27; `QueryBudgetTest` verde. Ver `03-tarefas.md` T2.
- [x] **P3 — T3: recusa com atendimentos futuros e `STAFF_ACTIVE_ELSEWHERE`.**
  - **Aceite:** AC21 e AC25; testes de `StaffMove` da 0003 continuam verdes. Ver `03-tarefas.md` T3.
- [x] **P4 — T4: tela da lixeira.** Abas Ativos/Removidos, confirmação, lista do 409, restaurar.
  - **Aceite:** AC47 (`TeamView.test.ts`) e smoke no navegador com dona e barbeiro. Ver `03-tarefas.md` T4.
- [x] **P5 — T5: trocar a própria senha, backend.** `POST /api/me/password`.
  - **Aceite:** AC1-AC8 e conferência da regra de senha do cadastro (D8). Ver `03-tarefas.md` T5.
- [x] **P6 — T6: trocar a própria senha, tela.** Cartão "Senha" na aba "Segurança".
  - **Aceite:** AC45 (`SecuritySettingsTab.test.ts`) e smoke. Ver `03-tarefas.md` T6.
- [x] **P7 — T7: ficha com telefone e aniversário, backend.**
  - **Aceite:** AC9-AC16; `PublicStaffData` sem os campos; `QueryBudgetTest` verde. Ver `03-tarefas.md` T7.
- [x] **P8 — T8: ficha, tela.**
  - **Aceite:** AC46 (`TeamView.test.ts`) e smoke. Ver `03-tarefas.md` T8.
- [x] **P9 — T9: dono da conta, pedido/consulta/cancelamento.**
  - **Aceite:** AC28-AC32, AC41, AC43, AC44 e o cancelar do AC38. Ver `03-tarefas.md` T9.
- [x] **P10 — T10: dono da conta, aceitar e recusar.**
  - **Aceite:** AC33-AC37, AC39, AC40, AC42 e o recusar do AC38. Ver `03-tarefas.md` T10.
- [x] **P11 — T11: dono da conta, tela e fechamento.**
  - **Aceite:** AC48 (`OwnershipCard.test.ts`); `pint --test`, `php artisan test`, typecheck, vitest e build verdes; smoke de troca de dono de ponta a ponta. Ver `03-tarefas.md` T11.

## 5. Fora do escopo
- Cadastro de e-mail/senha do profissional pela dona; endereço, apelido, DDI na ficha.
- Excluir ficha de verdade e esvaziar a lixeira.
- Bloquear acesso sem remover.
- Troca de e-mail do login; "esqueci minha senha" do painel; aviso por e-mail de senha alterada; lista de aparelhos.
- 2FA na troca de senha ou de dono.
- Titularidade por CPF/CNPJ; transferir a conta para pessoa sem conta.
- Mudança na página pública ou aviso ao cliente.
- F124 (módulo `agenda-recorrente-e-encaixe`).

## 6. Perguntas abertas
- Redação final dos textos longos que o cliente lê (aviso ao remover, e-mails de pedido e aceite do dono da conta): o executor usa só os termos "dono da conta" e "Removidos" e o dono do produto revisa.
- Se a regra de senha do cadastro da dona não for 8 a 72 (T5), o dono decide se alinha o cadastro.
- Se a recusa de login do removido não couber no `ArchitectureTest` sem edição (T1), o dono decide o desenho.

## 7. Execução
<!-- Preenchido pelo executor. Uma entrada por execução, a mais nova em cima. -->

### 2026-12-15 (rotina 13:45) — P11 (T11) aplicado · módulo fechado
- **Feito:** cartão "Dono da conta" na aba Segurança: a dona passa a conta para um barbeiro da equipe com a senha e pode cancelar o pedido; o alvo vê o convite e aceita com a senha ou recusa; barbeiro sem convite não vê o cartão; vazio (barbeiro individual), carregando, erro e sucesso tratados; erros `OWNERSHIP_TRANSFER_*` e senha errada traduzidos.
- **Commits:** `441e055`, `8908ff5` (wip), `8889770`.
- **Provas:** `frontend/src/Domain/Settings/__tests__/OwnershipCard.test.ts` (AC48, 15 testes); vitest 581 testes, 0 falhas; typecheck e build ok; passada final: `pint --test` ok, `php artisan test` 629 testes, 0 falhas (com `ArchitectureTest` e `QueryBudgetTest`). Gates em `planos/conta-e-acesso/06-gates-tarefa-11.md`, revisão em `07-revisao-tarefa-11.md` (APROVADA no ciclo 1). Relatório do módulo: `planos/conta-e-acesso/09-relatorio.md`.
- **Pendente:** smoke no navegador com o dono (roteiro em `planos/conta-e-acesso/00-status.md`); redação dos textos `account.ownership.*`.

### 2026-12-15 (rotina 08:45) — P10 (T10) aplicado
- **Feito:** troca de dono, segunda metade: o alvo aceita com a senha dele (transação com lock no pedido): a organização passa a ter o novo dono, os papéis trocam e a dona antiga continua como barbeiro ativo na unidade dela; os dois recebem e-mail. O alvo pode recusar. Pedido vencido, de outra organização, de quem não é o alvo ou com alvo que deixou de ser elegível não muda nada.
- **Commits:** `4acc1ec` (wip), `ebcea87`.
- **Provas:** `AcceptOwnershipTransferTest` (13 testes: AC33-AC37, AC39, AC40 em sequência, AC42, isolamento, senha errada, alvo inelegível, dona sem ficha) e o recusar/cancelar do AC38 em `RequestOwnershipTransferTest`; suíte 629 testes, 0 falhas; `ArchitectureTest` verde. Gates em `planos/conta-e-acesso/06-gates-tarefa-10.md`, revisão em `07-revisao-tarefa-10.md` (APROVADA, ciclo 0).
- **Pendente:** 2 MENOR em `06-gates-tarefa-10.md`; textos do e-mail de aceite são rascunho; a tela é a T11.

### 2026-12-14 (rotina 18:45) — P9 (T9) aplicado
- **Feito:** troca de dono, primeira metade: a dona vê os candidatos (barbeiros com ficha ativa da organização, com a unidade), pede a troca com a senha (limite de 5 tentativas por minuto), vê o pedido pendente e cancela; o alvo vê o convite e recebe e-mail. Um pedido pendente por organização (coluna única), expira em 7 dias, some ao excluir a conta. Ninguém muda de papel nesta tarefa.
- **Commits:** `1565035` (wip), `6235921`.
- **Provas:** `RequestOwnershipTransferTest` (15 testes: AC28-AC32, AC41, AC43, AC44, cancelar do AC38, expiração, throttle, UNIQUE no banco); `QueryBudgetTest` com o caso dos candidatos; suíte 0 falhas. Gates em `planos/conta-e-acesso/06-gates-tarefa-9.md`, revisão em `07-revisao-tarefa-9.md` (APROVADA, ciclo 0).
- **Pendente:** 3 MENOR em `06-gates-tarefa-9.md`; aceitar/recusar é a T10, a tela é a T11.

### 2026-12-14 (rotina 13:45) — P8 (T8) aplicado
- **Feito:** "Minha equipe" com "Editar ficha" (só a dona) abrindo a ficha em folha (`?ficha=<id>`): telefone e aniversário, vazio apaga, erro 422 sob cada campo. O cartão mostra telefone e aniversário quando o backend os devolve; o barbeiro vê só os da própria ficha, sem botão, e a query não abre o formulário para ele.
- **Commits:** `f46a22a`.
- **Provas:** `TeamView.test.ts` (dona salva, 422 por campo, limpar com `null`, barbeiro sem botão, barbeiro com `?ficha=`); vitest 562 testes, 0 falhas; typecheck e build ok. Gates em `planos/conta-e-acesso/06-gates-tarefa-8.md`, revisão em `07-revisao-tarefa-8.md` (APROVADA, ciclo 0).
- **Pendente:** smoke no navegador com o dono (roteiro em `planos/conta-e-acesso/00-status.md`); textos `team.profile.*` são rascunho; formato da data do aniversário (MENOR 3).

### 2026-12-13 (rotina 18:46, 2º disparo) — P7 (T7) aplicado
- **Feito:** ficha do profissional com `phone` e `birthday` (opcionais, por unidade): `PATCH /api/team/staff/{id}` só para a dona (barbeiro 403 `OWNER_REQUIRED`, outra unidade/barbearia 404), `null` limpa, telefone 10-15 dígitos e aniversário entre 1900 e ontem (422 no campo). A lista da equipe repete os campos (barbeiro vê só a própria ficha), a API pública não os expõe e "Baixar meus dados" os traz. Log com telefone mascarado.
- **Commits:** `13c8452`.
- **Provas:** `UpdateStaffProfileTest` (7 testes, AC9-AC15) e `BarbershopAccountTest::test_export_includes_staff_phone_and_birthday` (AC16); suíte 600 testes, 0 falhas; `QueryBudgetTest` verde. Gates em `planos/conta-e-acesso/06-gates-tarefa-7.md`, revisão em `07-revisao-tarefa-7.md` (APROVADA, ciclo 0).
- **Pendente:** 4 MENOR em `06-gates-tarefa-7.md`; a tela é a T8.

### 2026-12-13 (rotina 18:45) — P6 (T6) aplicado
- **Feito:** cartão "Senha" na aba "Segurança" (dona e barbeiro): botão desabilitado até senha atual e nova com 8+ (máx. 72), 422 `current_password` mostra "Senha atual incorreta.", sucesso limpa os campos e guarda o par novo devolvido pelo backend (o aparelho segue logado). `doRefresh` agora adota o par mais novo salvo por outra aba (só do mesmo usuário e unidade) em vez de apagar a sessão, para outra aba aberta não deslogar o aparelho depois da troca.
- **Commits:** `038b8ef`, `c5ae21d`.
- **Provas:** `SecuritySettingsTab.test.ts` (AC45, dona e barbeiro) e `auth.store.test.ts` (par novo, aba antiga, outro usuário, logout durante refresh); vitest 557 testes, 0 falhas; typecheck e build ok. Gates em `planos/conta-e-acesso/06-gates-tarefa-6.md`, revisão em `07-revisao-tarefa-6.md` (APROVADA no ciclo 2).
- **Pendente:** smoke no navegador com o dono (roteiro em `planos/conta-e-acesso/00-status.md`); textos `settings.security.password.*` são rascunho.

### 2026-12-13 (rotina 08:45) — P5 (T5) aplicado
- **Feito:** `POST /api/me/password` para dona e barbeiro: confere a senha atual (422 em `current_password` se errada, nada muda), nova senha de 8 a 72, limite de 5 tentativas por minuto por usuário (429), revoga todas as sessões e devolve uma sessão nova ao aparelho atual; log `user_password_changed` só com `user_id`. A regra de senha do cadastro já era 8 a 72 (pergunta da seção 6 não se aplica).
- **Commits:** `abc69bb`.
- **Provas:** `ChangeUserPasswordTest` (8 testes, AC1-AC8); suíte 592 testes, 0 falhas. Gates em `planos/conta-e-acesso/06-gates-tarefa-5.md`, revisão em `07-revisao-tarefa-5.md` (APROVADA, ciclo 0).
- **Pendente:** 3 MENOR em `06-gates-tarefa-5.md`; a tela é a T6.

### 2026-12-12 (rotina 18:45) — P4 (T4) aplicado
- **Feito:** "Minha equipe" com abas Ativos/Removidos (dona), "Remover" com confirmação no lugar do toggle, lista dos atendimentos futuros no 409, "Restaurar" na aba Removidos com erro `STAFF_ACTIVE_ELSEWHERE` traduzido; barbeiro sem abas e sem botões.
- **Commits:** `29bfa14`.
- **Provas:** `TeamView.test.ts` (9 testes novos, AC47 com dona e barbeiro); vitest 543 testes, 0 falhas; typecheck e build ok. Gates em `planos/conta-e-acesso/06-gates-tarefa-4.md` (revisão APROVADA, ciclo 0).
- **Pendente:** smoke no navegador com o dono (roteiro em `planos/conta-e-acesso/00-status.md`); 4 MENOR; textos da tela são rascunho.

### 2026-12-12 (rotina 13:45) — P3 (T3) aplicado
- **Feito:** remover profissional com atendimentos pendentes/confirmados de hoje em diante é recusado (409 `STAFF_HAS_UPCOMING_APPOINTMENTS` com a lista; nada muda, sessões não são revogadas); restaurar ficha cujo login já está ativo em outra unidade é recusado (409 `STAFF_ACTIVE_ELSEWHERE`). Restaurar nunca é bloqueado por futuros.
- **Commits:** `a32d045`.
- **Provas:** `RemoveStaffTest` (19 testes: AC21, AC25, isolamento por profissional/unidade, AC20 mantido); suíte 584 testes, 0 falhas; G7 com queries constantes. Gates em `planos/conta-e-acesso/06-gates-tarefa-3.md`, revisão em `07-revisao-tarefa-3.md` (APROVADA, ciclo 0).
- **Pendente:** 4 MENOR em `06-gates-tarefa-3.md`; texto `errors.api.staffActiveElsewhere` é rascunho.

### 2026-12-12 (rotina 08:45) — P2 (T2) aplicado
- **Feito:** lixeira de profissionais: coluna `removed_at`/`removed_by` com backfill (inativas fora de `staff_moves`), remover grava a marca só na transição ativo→inativo, restaurar/transferência/fim de empréstimo limpam; `GET /api/team/staff` devolve `removed_at`; sem rota DELETE.
- **Commits:** `34fd3ac`, `f4ecb20`, `4710eee`.
- **Provas:** `RemoveStaffTest` (14 testes: AC17-AC20, AC23, AC24, AC26 com outra organização e filial da mesma marca, AC27 com `from`/`to` de `staff_moves`, volta por transferência); `QueryBudgetTest` da lista com removidos; suíte 579 testes, 0 falhas. Gates em `planos/conta-e-acesso/06-gates-tarefa-2.md`, revisão em `07-revisao-tarefa-2.md` (APROVADA no ciclo 2).
- **Pendente:** migração só testada em SQLite (MySQL não verificado); 4 MENOR em `06-gates-tarefa-2.md`.

### 2026-12-11 (rotina 18:45) — P1 (T1) aplicado
- **Feito:** removido perde o acesso: sessões, refresh tokens e desafios 2FA revogados ao desativar ficha com login; login (2 passos) e refresh recusados com 403 `STAFF_INACTIVE` enquanto a ficha da unidade atual está inativa; dona nunca barrada. Contrato `StaffAccessGate` no Identity, implementado pelo Orchestrator: coube no `ArchitectureTest` sem edição (a pergunta aberta da seção 6 sobre o desenho não foi necessária).
- **Commits:** `2ee35d4` (wip), `2489657`.
- **Provas:** `StaffInactiveAccessTest` (8 testes, AC22 + movido de filial + dona + unidade B + login começado antes da remoção); suíte 564 testes, 0 falhas. Gates em `planos/conta-e-acesso/06-gates-tarefa-1.md`, revisão em `07-revisao-tarefa-1.md` (APROVADA no ciclo 1).
- **Pendente:** redação do texto `errors.api.staffInactive` (rascunho); smoke opcional no navegador.
