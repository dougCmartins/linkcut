# 0008 · Telas da dona só para a dona — relatório final

- **Fechado em:** 2026-12-08 (rotina 13:45) · **Status:** Aplicado · **Executor:** linkcut-implementador (rotina)
- **O que o produto ganhou:** o barbeiro da equipe não altera mais a página, os horários, o tema, as imagens, o
  portfólio, os produtos, as avaliações nem as despesas, nem conclui o onboarding (API: 403 `OWNER_REQUIRED`); no app,
  não abre Despesas e em Configurações vê só "Segurança". O barbeiro individual (dono da conta) continua com tudo.

| Tarefa | Commit | Testes | Revisão |
|---|---|---|---|
| T1 Settings e onboarding só da dona | `dcbab5e` (merge `5f45a56`) | `SettingsOwnerOnlyTest`, `OnboardingOwnerOnlyTest` | `07-revisao-tarefa-1.md` (1 ciclo) |
| T2 Produtos, avaliações e despesas só da dona | `b64fa93` (merge `88d26c0`) | `ProductsOwnerOnlyTest`, `ReviewsOwnerOnlyTest`, `ExpensesOwnerOnlyTest` | `07-revisao-tarefa-2.md` |
| T3 App: sem Despesas e só "Segurança" | `6aa678b` (merge `b7cc0d4`) | vitest: `auth.guard`, `DashboardView`, `SettingsView` (+5) | `07-revisao-tarefa-3.md` |
| T4 Fechamento | registros | regressão completa | — |

- **ACs:** AC1-AC27 provados (detalhe nos pareceres 07 e gates 06); AC28 n.a. (cobertura por rota).
- **Suíte final:** backend 2349 asserções, 0 falhas (`ArchitectureTest`, `QueryBudgetTest`); front 496 testes; build ok.
- **Pendente com o dono:** smoke G8 no navegador (roteiro no `00-status.md`); Q2 aplicada no padrão do plano (valor das despesas segue visível ao barbeiro com `see_prices`; aviso de endereço escondido dele), só UI e reversível.
- **Fora do MVP (anotado):** tratar o 403 na tela; Q1 (middleware `owner` em vez de `AssertOwner` por domínio); Q3 (guarda do onboarding para barbeiro).
- **Achados menores sem bloqueio:** `SettingsView.vue:46` libera as 7 abas sem sessão (a rota já exige dona); cast `as never` no helper do teste do barbeiro em `SettingsView.test.ts`; texto "manage the team" de `OwnerRequiredException.php:13` também nas rotas de produto/avaliação.
