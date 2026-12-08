# 0008. Telas da dona: só quem é dono da conta altera

- **Status:** Aplicado (08/12; smoke no navegador com o dono)
  <!-- Decidido → Em execução → Aplicado. Bloqueado: o executor parou por uma pergunta aberta (ver "Execução"). -->
- **Data da decisão:** 2026-12-07
- **Origem:** chat do arquiteto (resposta do dono à pergunta 1 da 0001, execução 8)
- **Base:** nenhum (relacionadas: `docs/decisoes/0001-filiais-e-equipe.md`, `docs/decisoes/0002-filiais-e-equipe-telas.md`)

<!--
Seções 1 a 6: escreve o CHAT DO ARQUITETO. O executor não as altera.
Seção 7: escreve o EXECUTOR (skill executar-decisoes). O arquiteto só lê.
-->

## 1. Contexto
A execução 8 da 0001 mostrou que a API deixa o barbeiro da equipe **alterar** a página e os horários da barbearia
(`/api/settings/*`), os produtos, as avaliações em destaque e as despesas, e concluir o onboarding. O app também deixa
ele abrir "Configurações" (abas da barbearia) e "Despesas".

Pergunta: "O barbeiro pode alterar a página da barbearia, os produtos e as despesas?" Resposta do dono: "Não se ele
estiver no modo de filiais, se ele for barbeiro individual aí sim."

No código, o barbeiro individual é o dono da conta (`UserRole::Owner`, "the barber who signed up"); o barbeiro que
entrou pela equipe (filiais e equipe) é `UserRole::Barber` (`backend/src/Domain/Identity/Enums/UserRole.php`). Logo a
regra é pelo papel: `owner` altera, `barber` não.

## 2. Decisões do dono
- O dono da conta (`owner`), inclusive o barbeiro individual, continua alterando tudo como hoje.
- O barbeiro da equipe (`barber`) **não altera**: página e horários da barbearia, tema, imagens e portfólio
  (`/api/settings/*` de escrita), produtos (criar, editar, ordenar, excluir), avaliações (destacar e ocultar), despesas
  fixas e avulsas (criar, editar, excluir, restaurar) e a conclusão do onboarding.
- O barbeiro da equipe não vê a tela "Despesas" nem a lista de despesas (`GET finance/expenses`): são valores da dona.
- Verificável: com `barber`, cada escrita acima devolve 403 no envelope de erro e nada muda; com `owner`, segue 200.
  No app, o barbeiro não vê o item "Despesas" nem as abas da barbearia em "Configurações"; a aba "Segurança" (a conta
  dele) continua.

## 3. Referências
- **`barber-saas`:** não se aplica.
- **Rotas (evidência de 07/12):**
  - `backend/src/Domain/Settings/Routes/api.php:13-17` (`profile`, `portfolio`, `schedule`, `theme`, `images`);
  - `backend/src/Domain/Orchestrator/Catalog/Routes/api.php:10-15` (produtos);
  - `backend/src/Domain/Orchestrator/Review/Routes/api.php:10-11` (ocultar e destacar avaliação);
  - `backend/src/Domain/Finance/Routes/api.php:14-24` (despesas);
  - `backend/src/Domain/Tenant/Routes/api.php:10` (`tenant/onboarding/complete`).
- **Padrão existente:** `Domain/Finance/Support/AssertOwner.php` + `OwnerRequiredException` (sem importar Identity, por
  causa do `ArchitectureTest`); as Actions do Orchestrator que já travam a dona (ex.: `CreateUnit`, `InviteStaff`).
  Reaproveitar o mesmo código de erro em vez de criar outro.
- **Frontend:** `auth.user?.role === 'owner'` já é usado em `DashboardView.vue:47`, `UnitsCard.vue:14`,
  `CommissionView.vue:24`.
- **Figma, telas e prints:** nenhum.

## 4. Como aplicar
- [x] **P1 — Travar as escritas na API.** Cada rota de escrita da seção 2 recusa `barber` com 403 (código de erro do
  dono já existente). As leituras públicas e o `GET settings` continuam como estão (o app do barbeiro usa).
  - **Aceite:** um teste Feature por grupo (settings, produtos, avaliações, despesas, onboarding), AAA, com `barber` →
    403 e banco inalterado, e `owner` → sucesso; `php artisan test`, `vendor/bin/pint --test` e `ArchitectureTest`
    verdes.
- [ ] **P2 — Esconder as telas no app.** Para `barber`: sem o item "Despesas" no menu e com a rota redirecionando ao
  painel; em "Configurações", só a aba "Segurança". Textos em `pt-BR.ts` se algum novo for preciso.
  - **Aceite:** testes vitest do menu e de `SettingsView` com `barber` e `owner`; `npm run typecheck`,
    `npx vitest run` e `npm run build` verdes.
- [ ] **P3 — Fechamento.** Atualizar a pergunta 1 da 0001 (execução 8) como respondida por esta decisão.
  - **Aceite:** suítes completas verdes; smoke: entrar como barbeiro da conta demo da marca e não conseguir abrir
    Despesas nem as abas da barbearia; entrar como dona e alterar normalmente.

## 5. Fora do escopo
- Permissão nova para liberar alguma dessas telas a um barbeiro da equipe (o dono não pediu).
- Mudar o que o barbeiro vê da própria agenda, horários e bloqueios (0004 e 0005 cuidam disso).

## 6. Perguntas abertas
- Nenhuma.

## 7. Execução
<!-- Preenchido pelo executor. Uma entrada por execução, a mais nova em cima. -->

### Execução 2 — 2026-12-08 (rotina 13:45) — P2 e P3 (tarefas T3 e T4)
- **Feito:** T3 (`6aa678b`, merge `b7cc0d4`): rota `/painel/despesas` com `requiresOwner` (`router.ts:72`); cartão "Despesas" do painel só é link para a dona, o barbeiro com `see_prices` vê só o valor (`DashboardView.vue:257`); aviso de endereço só para a dona (`DashboardView.vue:225`); `SettingsView` mostra ao barbeiro da equipe só a aba "Segurança", qualquer `?aba=` cai nela (`SettingsView.vue:46-62`). T4: regressão completa e registros; AC28 n.a. (cada uma das 20 rotas de escrita + `GET finance/expenses` já tem teste de 403 em T1/T2).
- **Provas:** vitest `auth.guard.test.ts`, `DashboardView.test.ts` e `SettingsView.test.ts` (5 testes novos, existentes sem edição); front 92 arquivos/496 testes, typecheck e build verdes; backend `pint --test` e `php artisan test` 2349 asserções, 0 falhas, `ArchitectureTest` e `QueryBudgetTest` verdes. Gates em `06-gates-tarefa-3.md` e `06-gates-tarefa-4.md`; revisão `07-revisao-tarefa-3.md` (aprovado, 2 MENOR).
- **Desvio:** sem sessão, `SettingsView` mostra as 7 abas (para manter os testes antigos sem edição); a rota já exige login de dona antes (`auth.guard.ts:47-48`).
- **Pergunta 1 da 0001 (execução 8):** respondida por esta decisão (barbeiro da equipe não altera; barbeiro individual = dono continua). Nota na seção 7 da 0001.
- **Falta:** só o smoke G8 com o dono (roteiro em `docs/planos/telas-da-dona/00-status.md`). Q2 aplicada no padrão do plano (só UI, reversível).

### Execução 1 — 2026-12-08 (rotina 08:45) — P1 (tarefas T1 e T2)
- **Plano:** `docs/planos/telas-da-dona/03-tarefas.md` (T1 settings e onboarding, T2 produtos/avaliações/despesas, T3 app, T4 fechamento), gerado pelo `linkcut-projetista` a partir desta decisão.
- **Feito:** T1 (`dcbab5e`, merge `5f45a56`): `Settings/Support/AssertOwner` e `Tenant/Support/AssertOwner` (exceções próprias, mesmo código `OWNER_REQUIRED`, 403) como 1ª instrução de `UpdateProfileSettings`, `UpdatePortfolioSettings`, `UpdateScheduleSettings`, `UpdateThemeSettings`, `UploadImage` e `CompleteOnboarding`. T2 (`b64fa93`, merge `88d26c0`): `Finance/Support/AssertOwner` nas 9 Actions de despesas (inclui `ListExpenses`, o `GET finance/expenses`); bloco de dono (`Team\Exceptions\OwnerRequiredException`) nas 4 Actions de produtos e nas 2 de avaliações. Leituras (`GET settings`, `GET products`, `GET reviews`) seguem abertas.
- **Provas:** `SettingsOwnerOnlyTest`, `OnboardingOwnerOnlyTest`, `ProductsOwnerOnlyTest`, `ReviewsOwnerOnlyTest`, `ExpensesOwnerOnlyTest` (barbeiro → 403 e banco inalterado; dona → status exato; sem sessão → 401); suíte completa 0 falhas; `ArchitectureTest` e `QueryBudgetTest` verdes. Gates em `06-gates-tarefa-1.md` e `06-gates-tarefa-2.md`; revisões em `07-revisao-tarefa-1.md` (1 ciclo de correção dos testes) e `07-revisao-tarefa-2.md`.
- **Performance (G7):** n.a., sem consulta nova.
- **Falta:** P2 (T3, app) e P3 (T4, fechamento e smoke do dono). Pergunta Q2 do plano (cartão "Despesas" e aviso de endereço no painel) está no painel para o dono.

