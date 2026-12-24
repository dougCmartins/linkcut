# Revisão independente: menu do painel (0014, T1 a T3)

Data: 24/12/2026. Revisor sem participação na implementação. Base: `02-spec.md` (AC1 a AC9), `03-tarefas.md`, `CLAUDE.md`, `.cursor/rules/`.
Escopo: todas as mudanças não commitadas de `frontend/`, comparadas com `HEAD`.
Executado pelo revisor: `npx vitest run src/Dashboard src/composables/useCountUp.test.ts`, 8 arquivos, 82 testes verdes. Suíte completa, typecheck e build não foram repetidos, e suas saídas não foram recebidas. Nenhuma saída de smoke foi recebida.

## Veredito: **CORRIGIR**

Dois achados IMPORTANTES (I1 e I2). AC6, AC8 e AC9 dependem ainda, no todo ou em parte, do smoke no navegador.

## ACs

`Nav` = `PanelNav.test.ts`, `Sheet` = `PanelMoreSheet.test.ts`, `Access` = `usePanelAccess.test.ts`, `View` = `DashboardView.test.ts`, em `frontend/src/Dashboard/__tests__/`. `Count` = `frontend/src/composables/useCountUp.test.ts`.

| AC | Prova | O que prova | |
|---|---|---|---|
| AC1 | Nav :29, :54-80 | Cinco itens com nome; um só `aria-current` e um só rótulo aberto em 12 telas. O rótulo visível é conferido pela classe. | ✅ |
| AC2 | Nav :140 | Com o `App` real: aparece em `/painel`; não aparece em onboarding, `/entrar`, `/privacidade`, `/navalha` e `/navalha/account`. | ✅ |
| AC3 | Nav :82, :95; Sheet :37, :48, :63; Access :27-53 | Folha por papel e por chave; sem nenhuma chave, "Mais" some, mesmo com `?menu=1`. | ✅ |
| AC4 | Sheet :82, :99, :114 | Esc, toque fora e voltar fecham na mesma rota; depois de um destino, voltar leva à origem sem reabrir. Usa histórico real. Ver I2 sobre a rolagem. | ✅ |
| AC5 | Nav :109 | A `SaveBar` montada esconde o menu e zera a variável; ao desmontar, os dois voltam. As duas telas que a usam só a montam com alteração pendente (`SettingsView.vue:161`, `StaffAgendaView.vue:103`). Ver M1. | ✅ |
| AC6 | Nav :121 (parcial) | Só a classe do aviso é conferida. Nada prova que o fim de cada tela fica livre. Ver I1. | ❌ |
| AC7 | View :367, :409 | Ordem de alerta, filtro e quatro seções; sem os links antigos; resumo some sem `seePrices`. A posição do `PushPrompt` foi conferida só por leitura (`DashboardView.vue:322`). | ✅ |
| AC8 | Count :61 (parcial) | O valor final aparece direto. A ausência de animação no menu, na folha e nas seções foi conferida só por leitura. Ver M2. | ❌ |
| AC9 | nenhuma | jsdom não calcula layout. Pela soma das classes, os itens ocupam cerca de 272 dos 280 px disponíveis em 320 px (estimativa). Folga pequena: falta o smoke. | ❌ |

**Total: 6 ✅ / 3 ❌** (nos três, falta prova; o único defeito encontrado neles é o I1, no AC6, e o M2, no AC8).

## Achados

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| I1 | IMPORTANTE | `frontend/src/components/ui/UndoToast.vue:8` | O invólucro do aviso ocupa a largura toda, em `z-40`, e aceita toques também no `padding` transparente de baixo. Esse padding fica sobre o menu (`z-30`). Cenário: iPhone com área segura de 34 px; a dona conclui um atendimento e, nos 5 s do aviso, toca na metade de cima de um item. O invólucro cobre de 64 a 98 px da base e os itens vão de 38 a 86 px: 22 dos 48 px não respondem. Sem área segura, são 4 px. | Aviso acima do menu, sem cobri-lo (AC6). Correção: `pointer-events-none` no invólucro e `pointer-events-auto` no cartão, como já faz `PanelNav.vue:67,71`. |
| I2 | IMPORTANTE | `frontend/src/Dashboard/PanelNav.vue:85`, com `frontend/src/router.ts:248` | "Mais" abre com `router.push({ query })`, e `scrollBehavior` devolve sempre `top: 0`, inclusive quando só a query muda. Cenário: a dona rola o Histórico até o meio, abre "Mais" e fecha: a tela volta ao topo. A causa já existia e afetava outras folhas; agora há um botão fixo em todas as telas que a dispara. Conferido por leitura do vue-router instalado, não em navegador. | Fechar deixa a pessoa onde estava (AC4). Correção: em `scrollBehavior`, devolver `false` quando `to.path === from.path`, com teste. Vale conferir as telas que trocam a query de propósito, como as abas de Ajustes. |
| M1 | MENOR | `frontend/src/Domain/Settings/SettingsView.vue:74,162` | A barra Salvar segue só a aba ativa. Cenário: alterar "Link", trocar para "Aparência": a barra some e o menu volta, com alteração pendente. Não há perda silenciosa: sair pede confirmação (:102). | O texto do AC5 diz "alteração não salva em Ajustes". Decidir se vale por aba (e ajustar a spec) ou para a tela toda. |
| M2 | MENOR | `frontend/src/Dashboard/DashboardView.vue:339-351` | As transições `.request-*` das solicitações ignoram `prefers-reduced-motion`. Já era assim em `HEAD`. | "Não há animação" no `/painel` (AC8). Envolver em `@media (prefers-reduced-motion: no-preference)`. |
| M3 | MENOR | `frontend/src/components/ui/MetricCard.vue:4-17,31,43-49` | `badge`, os tons `danger` e `success` e o slot `info` ficaram sem uso: só o cartão antigo de Margem os usava. | KISS (`CLAUDE.md`, regra 2): remover. |
| M4 | MENOR | `frontend/src/Dashboard/usePanelAccess.ts:29` | O rótulo "Adicionar barbeiro", com menos de dois na equipe, não tem teste. O fixture tem sempre dois membros (`panelFixtures.ts:27`). Não é cobertura perdida: antes também não havia. | Caso com um só membro em `PanelMoreSheet.test.ts` (AC3, "Equipe / Adicionar barbeiro"). |
| M5 | MENOR | `docs/planos/README.md:38,41` | As perguntas ao dono citam textos do painel que saíram: `agendaGrid.openFromDashboard` ("Ver agenda em grade") e `dashboard.newAppointment`. | Atualizar as duas linhas no fechamento. |
| M6 | MENOR | `.claude/launch.json:1` | Arquivo novo de preview local, fora do escopo e não ignorado pelo git. | Deixar fora do commit, ou incluir por decisão explícita. |

CRITICAL 0 · IMPORTANTE 2 · MENOR 6.

## Conferências

- **Acesso por papel:** as quatro regras de `usePanelAccess.ts:11-16` são idênticas às de `HEAD` (`DashboardView.vue:47-53`). Comissão, Minha agenda e Equipe mantêm as condições dos links antigos. Histórico e Despesas seguem as do resumo. Mudança prevista na spec: sem `seePrices`, some também o título do resumo, que antes ficava sozinho.
- **Troca de unidade:** o menu não remonta, mas `organization.store.ts:115-122` limpa e recarrega a equipe, então "Mais" se recompõe.
- **Carga da equipe em paralelo:** `ensureLoaded` volta na hora se já houver carga em andamento. `AppointmentNewView.vue:139` e `MyAgendaView.vue:52` observam a store e não dependem dessa espera.
- **Histórico:** o destino usa `replace`; a tela atual só fecha a folha, sem entrada duplicada.
- **`--bottom-nav-offset`:** criada com o menu, removida quando a `SaveBar` entra e quando o menu desmonta. Páginas públicas ficam com `0px`.
- **Camadas:** folhas em `z-50` cobrem o menu. O aviso de Ajustes (`bottom-24`) fica acima dele e não recebe toques. O aviso de cookies cobre o menu, risco já aceito na spec.
- **Acessibilidade:** itens inativos mantêm o nome; `BaseSheet` prende e devolve o foco; o link do Faturamento anuncia o valor real durante a contagem. Pelos tokens de `core.css`, o contraste do menu foi estimado à mão em cerca de 4,8:1 no pior caso visto (item ativo, `classic` escuro). Cor de destaque personalizada não foi conferida.
- **Cobertura dos testes alterados:** links da grade e de novo agendamento foram para Nav :42; "Minha agenda" por papel, para Sheet :37 e :48. Nada se perdeu.
- **i18n:** as três chaves removidas não têm uso restante; as cinco `panelNav.*` são usadas. Nenhum texto solto.
- **Idioma:** nomes e comentários do código em inglês.
- **Backend, migração, throttle, N+1, segredo:** n.a. ou nada encontrado.

## Smoke que falta

1. 320, 375 e 1280 px, claro e escuro: os cinco itens cabem, com "Ajustes" e "Agenda" ativos (AC9). Repetir em 320 px com a fonte do sistema aumentada.
2. Fim de cada tela do painel, com e sem o aviso "Desfazer" (AC6), em aparelho com área segura.
3. Concluir um atendimento e tocar no menu durante o aviso (I1).
4. Rolar o Histórico, abrir e fechar "Mais" (I2).
5. Com movimento reduzido no sistema: menu, folha, seções e aceite de solicitação sem animação (AC8).
6. Resumo em 320 px com lucro negativo de cinco dígitos (risco da spec).


## Depois da revisão (24/12/2026)
I1, I2, M2, M3, M4 e M6 corrigidos; M1 esclarecido no AC5 da spec; M5 mantido. AC9 conferido no navegador em 320 px. Detalhe na seção 7 da decisão 0014.
