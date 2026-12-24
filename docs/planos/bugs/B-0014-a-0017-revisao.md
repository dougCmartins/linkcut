# B-0014 a B-0017: revisão independente (G5, G6, G10)

Escopo: `ae7ec85..HEAD`, um commit por bug: `a50fe79` (B-0014), `54b8f97` (B-0015), `65fb7cf` (B-0016), `00db745` (B-0017).
Limite: revisão por leitura; o revisor não rodou nenhum teste. As saídas dos gates não foram recebidas. ✅ quer dizer que existe teste que prova o comportamento e que o código lido o sustenta, não que o teste passou aqui.

## Critérios de aceite

### B-0014: chave pública de notificação

| # | AC | Status | Evidência |
|---|----|--------|-----------|
| 1 | `GET /api/public/push-key` devolve 200 e a chave | ✅ | `ClientPushTest.php › test_the_public_key_of_the_server_is_given_without_signing_in` |
| 2 | Nenhuma rota fixa `public/<palavra>` volta a ser capturada | ✅ | `ClientPushTest.php › test_no_fixed_public_route_is_captured_by_the_barbershop_link` percorre as rotas GET registradas, inclusive as futuras |
| 3 | `/api/public/{slug}` e as demais públicas seguem | ✅ | Só mudou a ordem do `require` (`backend/routes/api.php:40-41`). `PublicPage` registra apenas `GET public/{slug}`, sem disputar com `public/{slug}/...`. Regressão a cargo da suíte existente |
| 4 | `push-key` reservado nos dois lados | ✅ | `ReservedSlugs.php:15` e `slug.ts:22`, usados por `CheckSlugAvailability.php:32` e `:51`. Sem caso próprio (achado 7) |

### B-0015: administrador com acesso total

| # | AC | Status | Evidência |
|---|----|--------|-----------|
| 1 | Admin tem acesso a tudo, sozinho ou com equipe | ✅ | `TeamStaffTest.php › test_owner_with_every_permission_off_still_sees_money`; `AgendaGridTest.php › test_owner_can_block_every_column_and_cancel_pending_or_confirmed`. O papel decide antes das permissões em `RedactMoneyForStaff.php:50`, `ResolveAgendaScope.php:33`, `PresentCommissionReport.php:39` e `ManageStaffSchedule.php:158` |
| 2 | Ficha dele sem controles, com "Administrador: acesso total" | ✅ | `TeamView.test.ts › an owner working alone gets "full access"...` e `› an owner with a team gets permission controls only on the other barbers...` |
| 3 | API recusa e não grava nada | ✅ | `TeamStaffTest.php › test_owner_permissions_cannot_be_changed_on_their_own_record`; a recusa vem antes do `updateOrCreate` (`UpdateStaffPermissions.php:26-30`) |
| 4 | Outros barbeiros e convites pendentes como antes | ✅ | `TeamStaffTest.php › test_owner_changes_the_permissions_of_a_barber`; o teste de equipe da `TeamView` usa membros com `pending_invite` |

### B-0016: tema da barbearia na área do cliente

| # | AC | Status | Evidência |
|---|----|--------|-----------|
| 1 | Mantém o tema em `/account` e `/conta/*`, inclusive após recarregar | ✅ | `appTheme.test.ts › keeps the theme of the barbershop from /<slug>/account to /account, also after a reload`, `› on a reload of /account...`, `› uses the visitor's light/dark choice...`. Ressalvas nos achados 2 e 4 |
| 2 | Sem barbearia visitada, tema padrão | ✅ | `› keeps the linkcut theme on its own pages and without a visited barbershop` |
| 3 | Trocar de barbearia troca o tema | ✅ | `› follows the barbershop visited last`. Ressalva no achado 2 |
| 4 | Painel usa o tema da conta | ✅ | `› keeps the panel with the theme of the account, not of the visited barbershop` |
| 5 | Tema guardado do painel nunca vale para outra conta ou unidade | ❌ | O caso normal está provado (`settings.store.test.ts › is never applied to another account or another unit`), mas trocar de unidade com `GET /settings` em andamento grava o tema da antiga em nome da nova. Achado 1 |
| 6 | Some ao sair | ✅ | `settings.store.test.ts › is removed on logout`; `App.vue:75-76` chama `clear` |
| 7 | Storage inválido ou bloqueado não quebra | ✅ | `appTheme.test.ts › falls back to the default theme when the kept one is...` e `› still opens with storage blocked` |
| 8 | `/`, `/entrar`, `/cadastrar` com o tema padrão | ✅ | `› keeps the linkcut theme on its own pages...` cobre `/entrar`; as três rotas têm a mesma `meta` (`router.ts:43-45`) |

### B-0017: confirmar e recusar na folha

| # | AC | Status | Evidência |
|---|----|--------|-----------|
| 1 | Pendente: Confirmar e Recusar (dois toques), sem Cancelar | ✅ | `AgendaActionSheet.test.ts › offers "Confirmar" and "Recusar", and no cancel...` e `› rejects only on the second tap, once` |
| 2 | Confirmado só tem Cancelar; colega sem permissão não vê ação | ✅ | `› has no answer buttons when $status without can_answer` |
| 3 | Após confirmar, status e grade mudam sem recarregar | ✅ | `AgendaGridView.test.ts › the block turns confirmed at once, without loading the grid again` |
| 4 | Recusado some da grade | ✅ | `AgendaGridView.test.ts › a rejected request leaves the grid and its sheet closes`; `agendaGrid.store.test.ts › removes a rejected request from the grid, and keeps it out` |
| 5 | Clique duplo envia um pedido | ✅ | `AgendaActionSheet.test.ts › confirms once on a double tap...`; trava em `agendaGrid.store.ts:74` |
| 6 | Recusa da API na folha ou na página | ✅ | `AgendaActionSheet.test.ts › shows the refusal $code in the sheet...`; `AgendaGridView.test.ts › tells the refusal on the page when the sheet was closed while sending` |
| 7 | `INVALID_STATUS_TRANSITION` atualiza a grade e tem mensagem compreensível | ✅ | `AgendaGridView.test.ts › already confirmed elsewhere...` e `› already rejected elsewhere...`. Ressalva no achado 5 |
| 8 | Nenhuma consulta a mais | ✅ | `ShowAgendaGrid.php:154` só lê o que já estava carregado; no front, o teste do item 3 conta uma carga da grade |
| 9 | Mesma regra de `AssertCanActOnBooking` | ✅ | `AgendaGridTest.php › test_can_answer_follows_role_and_status_and_matches_the_accept_route` compara com a resposta real da rota (403 e 200) |
| 10 | Concluir segue fora | ✅ | A folha só oferece aceitar, recusar e cancelar (`AgendaActionSheet.vue`); decisão registrada em `0007-agenda-em-grade.md:63` |

Contagem: 25 ✅ / 1 ❌.

## Watcher novo do `App.vue`

- **Requisições duplicadas:** `App.vue` e `usePublicPage` pedem o mesmo slug, mas `load` ignora a segunda chamada em `Loading` ou `Ready` (`publicPage.store.ts:46-47`). A exceção é a falha rápida (achado 3).
- **Marca com várias unidades:** trocar a unidade não muda `route.params.slug`, então o watcher não desfaz a escolha. Ao ir para `/account`, o último slug visitado é o da unidade escolhida.
- **Slug inexistente:** não é gravado como visitado e fica no tema padrão.
- **Rota sem slug:** não carrega nada.
- **Corrida entre rotas:** a resposta de um slug que deixou de ser o atual é descartada (`publicPage.store.ts:62` e `:70`). Resta o achado 2.

## Pontos conferidos sem achado

- **Isolamento:** `UpdateStaffPermissions` lê `Staff` pelo escopo do tenant; `can_answer` só sai em agendamentos já filtrados por `ResolveAgendaScope`; aceitar e recusar passam por `AssertCanActOnBooking`.
- **Fronteiras:** `Team` não importa `Identity`: recebe o id do dono por parâmetro, vindo de `Orchestrator`.
- **Segurança:** `push-key` mantém `throttle:public` e só expõe a chave pública. O tema guardado é validado antes do uso (`themeCache.ts:14-23`) e está em `docs/privacidade.md`.
- **i18n e erro:** textos novos em `pt-BR.ts`; `OWNER_PERMISSIONS_LOCKED` tem código e mensagem traduzida. Código em inglês.
- Sem migração, N+1 ou segredo no diff.

## Achados

1. **IMPORTANTE** (B-0016) `frontend/src/Domain/Settings/settings.store.ts:44-46`, com origem em `:66-83`
   - Está: `clear()` não descarta a carga em andamento, e `ensureLoaded` reaproveita a mesma promessa (`loading ??=`). O watcher grava o que chegar em nome do dono atual.
   - Cenário: a dona abre o painel na unidade A em rede lenta e troca para B antes de `GET /settings` responder (`organization.store.ts:100-119`). A resposta de A é aceita como sendo de B, e o tema de A é gravado com a chave de B. Na próxima abertura, B pinta com o tema de A até a API responder.
   - Mais grave e anterior a este diff: na mesma corrida, o painel inteiro de B fica com as configurações de A, e salvar uma seção grava os dados de A em B.
   - Deveria: ignorar a resposta pedida antes do último `clear` e abrir uma carga nova, como `agendaGrid.store.ts:75-80` já faz com `clears`. Falta o teste dessa troca.
2. **MENOR** (B-0016) `frontend/src/App.vue:54`
   - Está: em `/account` vale o último slug *carregado* (`publicPage.store.ts:67`), não o último aberto.
   - Cenário: quem já visitou `rafael` abre `/navalha/account/profile` em rede lenta e toca em "Outras barbearias" antes de a página carregar. `/account` abre com o tema de `rafael`, e a resposta de `navalha` é descartada.
   - Deveria: preferir o slug que está em carga na store.
3. **MENOR** (B-0016) `frontend/src/App.vue:53-59`
   - Está: `load` só ignora repetição em `Loading` e `Ready`. Em link direto para um slug inexistente, se o 404 chegar antes de o componente da rota montar, `usePublicPage.ts:10-16` pede tudo de novo: seis requisições em vez de três, contando no `throttle:public`.
   - Deveria: não repetir sozinho um slug que já deu `NotFound`.
4. **MENOR** (B-0016) `frontend/src/App.vue:43`
   - Está: antes da primeira navegação, `router.resolve` não segue `redirect`. `/conta` e `/conta/perfil` (`router.ts:142` e `:144`) resolvem sem `meta`, e o tema padrão pode piscar até o redirecionamento terminar.
   - Deveria: pôr `usesVisitedTheme` também nessas rotas antigas.
5. **MENOR** (B-0017) `frontend/src/i18n/pt-BR.ts:1075`
   - Está: "Este pedido já foi atualizado. Atualize a página.", mas a grade já se atualizou sozinha.
   - Deveria: na agenda, dizer que o pedido já tinha sido respondido e que a tela mostra a situação atual.
6. **MENOR** (B-0017) `frontend/src/Domain/Schedule/AgendaActionSheet.vue:211` e `:216`
   - Está: ao confirmar, o botão focado sai da tela e o novo status não é anunciado; ao recusar, a folha fecha sem aviso. Quem usa leitor de tela não sabe se deu certo.
   - Deveria: `role="status"` no texto do status e um aviso curto na página após recusar.
7. **MENOR** (B-0014) `backend/src/Domain/Orchestrator/Onboarding/Tests/Feature/SignUpTest.php:129`
   - Está: o teste de link reservado só usa `painel`; nada falha se `push-key` sair de uma das duas listas.
   - Deveria: um caso com `push-key` no backend e outro em `slug.test.ts`.
8. **MENOR** (B-0017) `backend/src/Domain/Orchestrator/AgendaGrid/Tests/Feature/AgendaGridTest.php:533`
   - Está: o comentário do Act diz "the barber goes first", mas quem consulta primeiro é o dono.
   - Deveria: corrigir ou remover o comentário.

Total: 0 CRITICAL, 1 IMPORTANTE, 7 MENOR.

## Veredito

| Bug | Veredito |
|-----|----------|
| B-0014 | **APROVADO** |
| B-0015 | **APROVADO** |
| B-0016 | **REPROVADO** (CORRIGIR): só pelo achado 1. O sintoma relatado, tema perdido em `/account`, está corrigido |
| B-0017 | **APROVADO** |

Os vereditos dependem dos gates completos, que rodam à parte.
