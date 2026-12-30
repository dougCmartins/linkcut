# Comanda — gates da T10 (entrada pela agenda, fecha a F2 e o MVP)

Execução da rotina de 2026-12-30, disparo das 18:45 (Brasília). Branch `claude/rotina-linkcut-zboqoj`,
commit `8d58f2a`. Base: `ee5b88c` (`origin/main`).

| Gate | Resultado | Evidência |
|---|---|---|
| G1 estilo backend | ✅ | `vendor/bin/pint --test` → `{"tool":"pint","result":"passed"}`, exit 0 |
| G2 suíte backend | ✅ | `php artisan test` → **1208 testes, 0 falhas (6463 asserções)**, 39,12s; inclui `ArchitectureTest` (AC15) e `QueryBudgetTest` (AC16, AC29) |
| G3 frontend | ✅ | `npm run typecheck` sem erros; `npx vitest run` → **145 arquivos, 1211 testes, 0 falhas**; `VITE_API_URL=/api npm run build` → "built in 1.00s", 945 módulos |
| G4 dependências | ✅ | `composer audit --no-dev` → "No security vulnerability advisories found."; `npm audit --omit=dev --audit-level=high` → "found 0 vulnerabilities". A fase não acrescentou dependência |
| G5 ACs provados | ✅ | `07-revisao-tarefa-10.md`: **APROVADA**, 10 ACs ✅ / 0 ❌ / 1 pendente do G8 |
| G6 fronteiras, isolamento, i18n | ✅ | mesma revisão; papel do ACN12 confere com o backend (`OpenTabFromAgenda.php:31-47`, `AssertCanActOnBooking.php:39-41`) |
| G7 performance | n.a. | nenhuma rota pública foi tocada (tarefa só de frontend do painel) |
| G8 navegador | n.a. | não há navegador nesta execução na nuvem; roteiro de 6 passos para o dono em `00-status.md` |
| G9 build | ✅ | incluído no G3 |
| G10 padrão do projeto | ✅ | revisão: código e testes em inglês, AAA, sem over-engineering |

## Ambiente: por que o G1 e o G2 voltaram a rodar

Nos disparos da T8 e da T9 o G1 e o G2 ficaram `n.a.` por falta de ambiente de backend. Nesta execução os dois rodaram.
O que faltava, para o próximo disparo não repetir a descoberta:

1. `apt-get update` **antes** de `apt-get install -y php8.3-gmp` — sem o `update`, o pacote não é encontrado
   ("Unable to locate package php8.3-gmp") e a instalação parece impossível quando é só o índice desatualizado.
2. `composer install` em `backend/`.
3. `cp .env.example .env && php artisan key:generate --force` — **este é o passo que estava faltando**. Sem ele a suíte
   quebra em massa: a primeira tentativa deu 996 falhas de `MissingAppKeyException` e, com uma chave só no processo,
   ainda deram 50 falhas de texto (assunto de e-mail, anonimização, "Avulso", "cliente"), porque sem `.env` o app não
   sobe com a configuração de locale e de e-mail do projeto. Com o `.env` criado do `.env.example`, a suíte fecha com
   0 falhas. Nada disso era regressão da T10: `git status --short -- backend` está vazio nesta tarefa.

`backend/.env` é ignorado pelo git (`backend/.gitignore:9`) e não entra em commit.

## Um ciclo de correção (menores da revisão)

A revisão aprovou no ciclo 0 com 5 menores; 4 foram fechados antes do commit, o M5 ficou como está.

- **M1** `DashboardView.vue:145,260`: `isOpeningTab` era um ref único da agenda inteira, então abrir uma comanda
  desabilitava o botão "Comanda" de todos os cartões. Virou `openingTabRequestId`, por atendimento (`:145`, `:151-152`,
  `:157-158`, `:261`).
- **M2** `AgendaTabEntry.test.ts:84,98`: o caso de falha de rede passava `message: null` e não conferia o texto, então
  cair em `errors.api.unexpected` não derrubaria o teste. Passou a afirmar "Sem conexão com o servidor. Verifique a
  internet e tente de novo." (`i18n/pt-BR.ts:1325`).
- **M3** `DashboardView.vue:151`: a guarda de toque duplo não tinha teste. Caso novo `asks for the tab once when the
  button is tapped twice` (`:106`), com `holdFirstRequest` e dois `button.click()` nativos — com `fireEvent` o próprio
  `disabled` seguraria o segundo toque e o teste passaria sem a guarda.
- **M4** `DashboardView.vue:147-148,155`: `isLeft`/`onBeforeUnmount` não tinham teste. Caso novo `does not take the
  screen when the answer arrives after the dashboard was left` (`:143`), espiando `router.push`.
- **M5 (fica como está)** `AgendaTabEntry.test.ts:44,48`: `lets a team barber open it too` não exercita a guarda de
  rota, porque `renderWithPlugins` monta o router sem guardas (`frontend/src/utils/testRender.ts:21`). A evidência do
  ACN12 é estrutural (`frontend/src/router.ts:102-106`: a rota `/painel/comandas/:id` não tem `requiresOwner`).

**Cada correção foi provada contra regressão** (o implementador desfez uma de cada vez, rodou e restaurou; em cada
rodada falhou só o teste esperado, 1 de 8): guarda de `:151` removida → `asks for the tab once...`; `:261` voltando a
bloquear todos → `blocks only the button...`; `if (!isLeft)` removido → `does not take the screen...`; texto trocado
pelo de `unexpected` → `...when the network fails`. Esse cuidado veio da lição da T9, em que um teste de navegação
passava mesmo com a correção desfeita.

## Os 8 casos de `AgendaTabEntry.test.ts`

1. `opens the tab of today's appointment`
2. `lets a team barber open it too`
3. `does not show the button on completed or cancelled appointments`
4. `stays on the dashboard with an error when the API refuses (409)`
5. `stays on the dashboard with an error when the network fails`
6. `asks for the tab once when the button is tapped twice`
7. `blocks only the button of the appointment whose tab is opening`
8. `does not take the screen when the answer arrives after the dashboard was left`

Nenhum assert de teste existente foi alterado: `git diff --stat -- frontend/src/Dashboard/__tests__
frontend/src/Domain/Sales/__tests__` saiu vazio.

## Não verificado

- **375 px e qualquer aspecto visual** (AC34, parte de tela): não há navegador na nuvem. O que sustenta o resultado é
  o botão `block` = `w-full` (`frontend/src/components/ui/BaseButton.vue:64`), `size="lg"` = `h-11 px-5` (`:45`), dentro
  de `max-w-md px-4` (`DashboardView.vue:171`), sem largura fixa, `nowrap` nem `grid-cols` novo; o rótulo longo vai no
  `aria-label`. Fica para o G8 do dono.
- Os 6 roteiros de navegador do plano (`03-tarefas.md:346`), em especial produto + "Concluir" em um toque, o barbeiro
  da equipe na própria comanda e cancelar atendimento com comanda aberta.
- Nada rodou em MySQL: as travas do módulo seguem só com SQLite (roteiro em `08-roteiro-mysql-travas.md`).
