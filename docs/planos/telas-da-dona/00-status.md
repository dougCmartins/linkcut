# telas-da-dona — status
- **Status:** Aplicado (08/12; T1-T4 ✅ na `main`; smoke G8 no navegador com o dono)
- **Decisão no repo:** `docs/decisoes/0008-telas-da-dona-so-para-a-dona.md` (Decidido, 2026-12-07; sem `02-spec.md`: a decisão é a spec)
- **Executor:** linkcut-implementador
- **Origem:** resposta do dono à pergunta 1 da 0001 (execução 8): "Não se ele estiver no modo de filiais, se ele for barbeiro individual aí sim" → regra pelo papel: `owner` altera, `barber` não.
- **Tarefas (ordem T1 → T2 → T3 → T4; detalhe em `03-tarefas.md`):**
  - T1 ✅ (08/12, `dcbab5e`, merge `5f45a56`) · Settings (5 rotas de escrita) e onboarding só da dona; `Settings/Support/AssertOwner` e `Tenant/Support/AssertOwner` novos, mesmo código `OWNER_REQUIRED` · 0,5 dia
  - T2 ✅ (08/12, `b64fa93`, merge `88d26c0`) · Produtos (4 rotas), avaliações (2) e despesas (9 Actions, inclui a leitura `GET finance/expenses`) só da dona; reaproveita `Finance/Support/AssertOwner` e `Team\Exceptions\OwnerRequiredException` · 1 dia · depois da T1
  - T3 ✅ (08/12, `6aa678b`, merge `b7cc0d4`) · App: `/painel/despesas` com `requiresOwner`, cartão de despesas sem link e aviso de endereço só para a dona, `SettingsView` com só "Segurança" para o barbeiro · 0,5 dia · depois da T2
  - T4 ✅ (08/12, registros; AC28 n.a.: cada rota já tem teste em T1/T2) · Fechamento: regressão completa, registros, `09-relatorio.md`, roteiro de smoke · 0,25 dia · por último
- **Esforço total:** ~2,25 dias.
- **Decisões pendentes (do dono):** nenhuma bloqueante; ver as perguntas abaixo (as tarefas seguem o padrão indicado em cada uma).
- **Próximo passo:** smoke G8 com o dono (roteiro abaixo); responder Q2 se quiser mudar o padrão aplicado (só UI, reversível). Relatório: `09-relatorio.md`.

## Perguntas
- **[PERGUNTA Q1] (técnica, não bloqueia):** onde mora a checagem de dono? As tarefas usam o padrão de Actions por domínio (Finance reusa `AssertOwner`; Orchestrator/Catalog e Review usam o bloco inline de `UpdateTeamStaffActive.php:22-26`; Settings e Tenant ganham um `AssertOwner` próprio porque não podem importar Team nem Finance, `ArchitectureTest.php:29,39-53`). Alternativa com menos arquivos: um middleware `owner` em `backend/app/Http/Middleware/` aplicado nas 5 rotas (precedente `RedactMoneyForStaff.php`), com a vantagem de recusar antes da validação do corpo (hoje corpo inválido de barbeiro dá 422 antes do 403). Se o dono preferir o middleware, T1 e T2 mudam de forma, não de ACs.
- **[PERGUNTA Q2]:** a decisão diz "sem o item Despesas no menu". Não existe menu: o único caminho é o cartão "Despesas" do painel (`DashboardView.vue:256-262`, só aparece com `see_prices`). A T3 tira o LINK e mantém o valor do mês visível ao barbeiro com `see_prices`. Quer esconder também o valor? Também: a T3 esconde o aviso "endereço da barbearia" (`DashboardView.vue:224-231`) do barbeiro, porque o link dele leva a uma aba que ele não vê. Confirmar ou vetar.
- **[PERGUNTA Q3] (baixa):** `auth.guard.ts:43` manda qualquer usuário de barbearia não concluída ao assistente de boas-vindas; o barbeiro receberia 403 ao concluir. Hoje só acontece se um barbeiro entrar numa unidade nunca concluída (`CreateUnit.php:73` já marca as filiais como concluídas; `CreateTenant.php:30` deixa `null` só no cadastro da dona). Não verificado se algum fluxo (transferência/empréstimo) leva um barbeiro a tenant não concluído. Nada a fazer agora; anotado para o dono decidir se o guarda deve pular o assistente para o barbeiro.

## Roteiro de smoke G8 (P3 da decisão; dono, navegador, 375 px e desktop; logins do `make seed`)
1. Entrar como `barbeiro@cortefino.app` (barbeiro da conta demo da marca): não conseguir abrir Despesas (cartão sem link no painel; `/painel/despesas` volta para `/painel`).
2. Ainda como barbeiro: "Configurações" mostra só a aba "Segurança" (`?aba=link` e `?aba=produtos` caem nela); a Segurança funciona.
3. Entrar como `dona@cortefino.app`: as sete abas aparecem; alterar página, horário, tema, produto, destacar avaliação e cadastrar/editar/excluir/restaurar despesa funciona como antes.
4. Anotar o que a tela mostra se algum 403 aparecer (tratamento do 403 na tela é Fora do MVP).

## Onde parou
- 08/12 13:45: T3 (`6aa678b`, merge `b7cc0d4`) e T4 fechadas; módulo Aplicado. Regressão: backend 2349 asserções 0 falhas (com `APP_LOCALE=pt_BR APP_FALLBACK_LOCALE=pt_BR` no shell: sem `.env` na nuvem o locale padrão é `en` e não há `lang/en`), front 496 testes.
- 08/12 08:45: T1 e T2 fechadas (gates verdes, revisor aprovou). Parou pelo teto do disparo, sem trabalho aberto. Próximo: T3.
- Para a T3/T4 (revisão da T2, MENOR): `Team/Exceptions/OwnerRequiredException.php:13` diz "manage the team" também nas rotas de produto e avaliação; conferir que nenhuma tela mostra esse texto. Falta o caso `GET /api/finance/expenses` sem sessão → 401 em `ExpensesOwnerOnlyTest` (não é AC).
