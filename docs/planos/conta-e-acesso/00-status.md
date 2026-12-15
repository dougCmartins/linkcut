# Conta e acesso — status

Status: **Aplicado** (15/12, rotina 13:45; relatório `09-relatorio.md`; T1 ✅ `2489657`, T2 ✅ `4710eee`, T3 ✅ `a32d045`, T4 ✅ `29bfa14`, T5 ✅ `abc69bb`, T6 ✅ `c5ae21d`, T7 ✅ `13c8452`, T8 ✅ `f46a22a`, T9 ✅ `6235921`, T10 ✅ `ebcea87`, T11 ✅ `8889770`); spec aprovada (2026-12-07). Spec: `02-spec.md`. Tarefas: `03-tarefas.md`. Decisão: `04-decisao-rascunho.md` (0010). Concorrência: `01-concorrencia.md`. Mapa do código: `00-mapa-codigo.md`.

Escopo: F13, F65, F123/F169, F231. F124 está no módulo `agenda-recorrente-e-encaixe`.

## Decisões (aceitas pelo dono em 2026-12-07, registro em `docs/planos/_registros/decisoes.md`)

D1 `phone`/`birthday` em `staff` · D2 opcionais · D3 só a dona edita · D4 remover com futuros é recusado com a lista · D5 removido perde o acesso · D6 trocar senha encerra as outras sessões · D7 só a senha atual · D8 senha de 8 a 72 · D9 troca de dono em dois passos (7 dias) · D10 dona antiga vira barbeiro ativo · D11 novo dono é barbeiro da equipe · D12 botão "Remover" + aba "Removidos" · D13 termos "dono da conta" e "Removidos".

## Tarefas (cada uma até 1 dia; ordem e dependências em `03-tarefas.md`)

| Tarefa | Entrega | Estado |
|---|---|---|
| T1 | Removido/desativado perde o acesso (segurança) | ✅ 11/12 `2489657` (wip `2ee35d4`) |
| T2 | Lixeira: `removed_at`, backfill, remover/restaurar | ✅ 12/12 `4710eee` (wip `34fd3ac`, `f4ecb20`) |
| T3 | Lixeira: recusa com futuros, `STAFF_ACTIVE_ELSEWHERE` | ✅ 12/12 `a32d045` |
| T4 | Lixeira: tela | ✅ 12/12 `29bfa14` |
| T5 | Trocar a própria senha: backend | ✅ 13/12 `abc69bb` |
| T6 | Trocar a própria senha: tela | ✅ 13/12 `c5ae21d` (wip `038b8ef`) |
| T7 | Ficha: telefone e aniversário, backend | ✅ 13/12 `13c8452` |
| T8 | Ficha: tela | ✅ 14/12 `f46a22a` |
| T9 | Dono da conta: pedido/consulta/cancelamento | ✅ 14/12 `6235921` (wip `1565035`) |
| T10 | Dono da conta: aceitar e recusar | ✅ 15/12 `ebcea87` (wip `4acc1ec`) |
| T11 | Dono da conta: tela e fechamento | ✅ 15/12 `8889770` (wip `441e055`, `8908ff5`) |

## Notas da T1

- Desenho: contrato `Identity\Contracts\StaffAccessGate` implementado por `Orchestrator\SignIn\Support\TeamStaffAccessGate` (chama `Team\Actions\IsStaffRemovedInUnit`), ligado no `AppServiceProvider`; `ArchitectureTest` sem edição. Barra quando há ficha na unidade de entrada (`users.tenant_id`) e nenhuma ativa; dona nunca é barrada.
- Checado em `StartLogin` (depois da senha correta: senha errada segue 401), `CompleteSignIn` (2º passo) e `RefreshSession` (antes do "token revogado", para dar 403 no lugar de 401). `UpdateTeamStaffActive` revoga tokens, refresh tokens e desafios 2FA abertos só na transição ativo→inativo, na mesma transação.
- Texto `errors.api.staffInactive` ("Seu acesso a esta barbearia foi removido.") é rascunho do executor: revisar a redação.
- MENOR aceitos (M1, M5, N1, N2) em `06-gates-tarefa-1.md`.
- **Smoke G8 opcional para o dono:** `dona@cortefino.app` → Equipe → desativar um barbeiro com login → no outro navegador o `barbeiro@cortefino.app` logado cai na próxima ação (401/refresh 403) e o login mostra a mensagem de acesso removido → reativar → o barbeiro volta a entrar. Celular 375 px e desktop.

## Notas da T2

- Migration `2026_12_12_100000_add_removal_to_staff_table` (`removed_at`, `removed_by` sem FK, índice `(tenant_id, active, removed_at)`, backfill: inativas fora de `staff_moves` ganham `removed_at = COALESCE(updated_at, created_at, now)`). Rodou só em SQLite (testes); em MySQL não verificado — conferir no primeiro deploy.
- Invariante: ficha ativa nunca tem `removed_at`. Remover marca só na transição ativo→inativo (`UpdateStaffActive`); restaurar, transferência (`PlaceStaffInUnit`) e fim de empréstimo (`CloseLoan`) limpam a marca.
- `GET /api/team/staff` devolve `removed_at`; a tela (T4) separa Ativos/Removidos.
- MENOR abertos em `06-gates-tarefa-2.md` (3, 4, 6, 7). O 6 (`LinkStaffUser` no aceite de convite) pode entrar na T3 ou numa limpeza.
- G8 n.a. (sem tela). Sem smoke nesta tarefa.

## Notas da T3

- Remover (ativo→inativo) chama `Schedule\Actions\ListUpcomingStaffBookings` (a mesma do `MoveStaff`, sem extrair nada) dentro da transação, antes de desativar e de revogar sessões; recusa com a `StaffHasUpcomingAppointmentsException` do `StaffMove` (409, `data.appointments`). A própria ficha da dona pula a checagem e mantém o 422 (AC20).
- Restaurar com `user_id` que já tem ficha ativa em outra unidade → `Team\Exceptions\StaffActiveElsewhereException` (409 `STAFF_ACTIVE_ELSEWHERE`). Texto `errors.api.staffActiveElsewhere` é rascunho do executor.
- 4 MENOR abertos em `06-gates-tarefa-3.md`. G8 n.a. (sem tela).

## Notas da T4

- `TeamView.vue`: abas Ativos | Removidos (`BaseTabs`, só para a dona, separação por `removed_at`); botão "Remover" com confirmação em `BaseSheet` no lugar do toggle; 409 lista data · hora · cliente e o profissional continua em Ativos. `RemovedStaffList.vue` com "Restaurar" (erros pelo `errors.api.*`). Barbeiro sem abas e sem botões. `team.store.ts` sem mudança.
- Textos `team.tabs.*`, `team.remove.*`, `team.removed.*` são rascunho do executor (só "Removidos" e "Remover" vêm da D13).
- 4 MENOR abertos em `06-gates-tarefa-4.md`; o 1 (ficha `active=false` sem `removed_at`, por movimento de filial, fica sem controle na aba Ativos: antes o toggle a reativava) vale conferir no smoke.
- **Smoke G8 para o dono:** `dona@cortefino.app` → Equipe → aba Ativos → "Remover" um barbeiro sem atendimentos futuros → confirmar → ele aparece em Removidos → "Restaurar" → volta a Ativos. Repetir com um barbeiro com atendimento futuro: a folha lista os atendimentos e nada muda. Como `barbeiro@cortefino.app`: sem abas nem botões. Celular 375 px e desktop.

## Notas da T5

- `POST /api/me/password` (`Identity/Actions/ChangeUserPassword.php`, `UserPasswordChangeData` 8-72, limiter `password-change` 5/min por usuário). Senha atual errada → 422 `current_password`, nada muda. Sucesso revoga **todas** as sessões (inclusive o token da chamada, via `RevokeUserSessions` da T1) e devolve um par novo (`SessionData`, 200): a T6 deve guardar o access e o refresh da resposta.
- D8 conferida: cadastro da dona e aceite de convite já usam 8 a 72.
- 3 MENOR abertos em `06-gates-tarefa-5.md`. G8 n.a. (sem tela).

## Notas da T6

- `PasswordCard.vue` dentro de `SecuritySettingsTab.vue` (dona e barbeiro); `authApi.changePassword` → `POST /me/password`; `auth.store.changePassword` guarda o par da resposta.
- Achado da revisão (corrigido): outra aba com o par antigo levava 401, o refresh falhava e apagava `linkcut.session`, deslogando o aparelho. `doRefresh` agora adota o par salvo mais novo, só se for do mesmo usuário e unidade; senão limpa como antes.
- Textos `settings.security.password.*` são rascunho do executor ("Senha", "Trocar senha", "Senha atual incorreta.", "Senha alterada. Os outros aparelhos foram desconectados.").
- **Smoke G8 para o dono:** `dona@cortefino.app` → Configurações → Segurança → cartão "Senha": botão desabilitado com nova < 8; senha atual errada mostra "Senha atual incorreta."; trocar com a certa → campos limpos, continua logada, F5 continua logada; outro navegador logado com a mesma conta cai no login. Com duas abas abertas, trocar numa e navegar na outra: nenhuma das duas desloga. Repetir com `barbeiro@cortefino.app`. Celular 375 px e desktop. Depois, voltar a senha de demonstração.

## Notas da T9

- `Orchestrator/OwnershipTransfer`: `GET/POST /api/organization/ownership-transfer` e `POST .../cancel`. Pedido só da dona, com a senha dela (limiter `password-change`, 5/min por usuário, compartilhado com a troca de senha), para barbeiro com ficha ativa da própria organização; e-mail em fila ao alvo (`lang/pt_BR/ownership_mail.php`). Expira em 7 dias na leitura.
- Pedido único: `pending_organization_id` UNIQUE, NULL ao resolver. **T10 deve zerá-lo ao aceitar/recusar** e provar o 404 do AC38 na rota `accept`.
- Chaves `errors.api.ownershipTransfer*` (rascunho) sem mapeamento em `apiErrorCode.ts`/`useApiErrors.ts`: entra na T11.
- 3 MENOR abertos em `06-gates-tarefa-9.md`. G8 n.a. (sem tela).

## Notas da T10

- `AcceptOwnershipTransfer`: transação com `lockForUpdate` no pedido; vencido vira `expired` e o 422 `OWNERSHIP_TRANSFER_EXPIRED` sai depois do commit; depois do lock reconfere que o alvo ainda é candidato (D11) e que o dono atual é quem pediu (senão `canceled` + 422 `OWNERSHIP_TRANSFER_INVALID_TARGET`); senha do alvo (`EnsureUserPassword`, throttle `password-change`). Troca `owner_user_id` (`Tenant\ChangeOrganizationOwner`), papéis (`Identity\ChangeUserRole`), e a dona antiga fica barbeiro ativo (`PlaceStaffInUnit` na unidade dela; sem ficha, ganha agenda padrão). `users.tenant_id` não muda; sessões não são revogadas (papel lido a cada request).
- `DeclineOwnershipTransfer`: sem senha, só `pending`, zera `pending_organization_id`. Só o aceite manda e-mail (aos dois, `afterCommit`).
- AC40 provado em sequência (SQLite não exercita o lock); no MySQL conferido por leitura.
- Textos do e-mail de aceite e `errors.api.ownershipTransferExpired` são rascunho do executor.
- 2 MENOR abertos em `06-gates-tarefa-10.md`. G8 n.a. (sem tela).

## Notas da T11

- `OwnershipCard.vue` na aba Segurança (`SecuritySettingsTab.vue`, depois do cartão da senha), com `useOwnershipTransfer.ts` (composable, estado local) e `ownership.api.ts` (rotas de `backend/src/Domain/Orchestrator/OwnershipTransfer/Routes/api.php:9-13`). Dona: escolhe barbeiro + senha, cancela pendente, aviso de barbeiro individual sem candidatos. Alvo: convite com aceitar (senha) e recusar; depois do aceite chama `auth.refreshProfile()`. Barbeiro sem convite não vê o cartão.
- Erros `OWNERSHIP_TRANSFER_{INVALID_TARGET,PENDING,NOT_FOUND,EXPIRED}` mapeados em `apiErrorCode.ts`/`useApiErrors.ts`; senha errada (422 em `password`) aparece no campo (`account.ownership.wrongPassword`). Senha limpa depois de qualquer envio.
- Textos `account.ownership.*` (`pt-BR.ts:472` em diante) são rascunho do executor; `description` e `noCandidates` ficaram longos (MENOR 4, com o dono).
- **Smoke G8 para o dono (fechamento do módulo):** `dona@cortefino.app` → Configurações → Segurança → cartão "Dono da conta" → escolher `barbeiro@cortefino.app` + senha → "Pedido enviado"; recarregar mostra "Aguardando… aceitar" com "Cancelar pedido"; senha errada mostra "Senha incorreta." no campo. Entrar como `barbeiro@cortefino.app` → Segurança → convite → senha errada (erro no campo) → senha certa → "Você agora é o dono da conta." e o menu de dona aparece sem recarregar. Voltar como a dona antiga: é barbeiro ativo, sem o cartão de pedido. Repetir "Recusar". Celular 375 px e desktop. (Troca de ponta a ponta nas contas de demonstração: desfaça passando a conta de volta.)

## Próximo passo

Módulo fechado. Pendente com o dono: smokes G8 (T4, T6, T8, T11) e as perguntas de texto do painel.

Itens a conferir na execução: consulta de atendimentos futuros reaproveitável de `MoveStaff.php` (T3); onde checar `STAFF_INACTIVE` sem violar o `ArchitectureTest` (T1; se não couber, parar e perguntar); permissões da ficha da dona antiga (T10); regra de senha do cadastro da dona (T5); campo de data no DS (T8).

## Notas da T7

- Migration `2026_12_13_100000_add_profile_to_staff_table` (`staff.phone` string(20) null, `staff.birthday` date null; só colunas, sem dado alterado). Rodou só em SQLite (testes).
- `PATCH /api/team/staff/{id}` (`UpdateTeamStaffProfile` com gate de dona → `Team\Actions\UpdateStaffProfile`); campo ausente não altera, `null` limpa; `phone` `^\+?[0-9]{10,15}$`, `birthday` Y-m-d entre 1900-01-01 e ontem. Log `staff_profile_updated` com telefone mascarado (`ContactMask`), sem aniversário.
- `StaffData` traz `phone`/`birthday` (também via `StaffPhotoUrls::forStaffList`); `PublicStaffData` intocado; a exportação traz os campos pelo `ListStaff`.
- 4 MENOR abertos em `06-gates-tarefa-7.md` (o 4: "hoje" em UTC, não no fuso da unidade).
- G8 n.a. (sem tela; a tela é a T8).

## Notas da T8

- `StaffProfileForm.vue` em `BaseSheet`, aberto por "Editar ficha" (só a dona, `v-if="isOwner"`) e pela query `?ficha=<id>` (`useQueryOverlay`); para o barbeiro a query não abre nada. `TextField` `type="tel"` e `type="date"` (o DS serviu). Campo vazio envia `null` e limpa. 422 aparece sob cada campo. O cartão mostra telefone e aniversário quando o backend os devolve (dona: todos; barbeiro: só a própria ficha).
- Textos `team.profile.*` são rascunho do executor ("Editar ficha", "Ficha de {name}", "Com DDD, só números. Ex.: 11999998888. Deixe vazio para apagar.", "Telefone inválido. Use de 10 a 15 números, com DDD.", "Data inválida. Use uma data passada, a partir de 1900." etc.).
- MENOR aberto: formato do aniversário com dia da semana (`06-gates-tarefa-8.md`).
- **Smoke G8 para o dono:** `dona@cortefino.app` → Equipe → "Editar ficha" de um barbeiro → telefone `11999998888` e um aniversário → Salvar → o cartão mostra os dois; telefone `123` mostra o erro no campo; esvaziar os dois e salvar apaga. Como `barbeiro@cortefino.app`: vê só o próprio telefone/aniversário, sem o botão; acrescentar `?ficha=<id>` à URL da tela Equipe não abre o formulário. Celular 375 px e desktop.
