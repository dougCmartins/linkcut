# Caixa diário: passe do design system (estender > criar)
Data: 2026-12-25. Caminhos relativos a `frontend/src` (F) salvo indicação. Só leitura de código; nada foi executado; nenhum valor novo de token proposto. A spec (`02-spec.md`) não foi alterada: divergências na seção "Divergências".
Referências: `.claude/skills/linkcut-evoluir-design-system/references/base-ds.md`, `checklist-ds.md`. Modelo de formato: `../agenda-em-grade/02b-design-system.md`.

## Resumo
**Os componentes existentes cobrem as telas. Nenhum componente novo em `components/ui`.** `CashierView`, `CashierHistoryView`, `CashSessionView`, `CashMovementSheet`, `CashierCloseForm` e `CashMovementRow` são de domínio (`Domain/Cashier`), por composição.

Achados: **0 bloqueantes, 5 importantes, 5 menores** (seção "Achados").

`BaseSheet` já existe (`components/ui/BaseSheet.vue:16-99`, com teste `BaseSheet.test.ts`). `base-ds.md:7-8` ainda não o lista.

## Por elemento de tela

### Comum às três telas
| Elemento | Usar / copiar | Referência |
|---|---|---|
| Contêiner | `<main class="mx-auto w-full max-w-2xl px-4 pt-6 pb-28">` | `Domain/Finance/Expenses/ExpensesView.vue:105` |
| Cabeçalho com voltar (44 px, `aria-label`) | copiar inline | `ExpensesView.vue:106-120` |
| Carregando | esqueleto + `role="status"` + texto `sr-only` + `aria-busy` | `Domain/Finance/History/HistoryView.vue:178-185` |
| Erro com "Tentar de novo" | caixa `bg-danger/10` + `<p role="alert">` + `BaseButton variant="secondary" size="lg"` | `Domain/Schedule/AgendaGridView.vue:255-258` |
| Vazio | `rounded-card bg-surface px-4 py-8 text-center text-sm text-muted ring-1 ring-line` | `HistoryView.vue:189-191` |
| Erro de ação | `errors.api.${messageKey(caught)}` em `role="alert"` | `ExpensesView.vue:41-51,126-128` |

`ExpensesView.vue:122` é só o alerta de falha de carga (sem botão) e `:173` é só o texto de vazio. Não há ali carregando, "Tentar de novo" nem confirmação (ver V1).

### `/painel/caixa`, sem caixa aberto
| Elemento | Componente e props | Observação |
|---|---|---|
| Formulário | `<form novalidate @submit.prevent>` como `Domain/Finance/Expenses/ExpenseForm.vue:55` | |
| Valor inicial | `TextField v-model label inputmode="decimal" placeholder="0,00" :error :hint` (`components/ui/TextField.vue:4-30`; uso em `ExpenseForm.vue:64-70`) | `open.suggestionHint` vai em `hint`. Converter com `parseMoneyInput` (`utils/currency.ts:9-16`) |
| Observação | `TextField :maxlength="120"` | |
| Botão | `BaseButton type="submit" size="lg" block elevated` (`BaseButton.vue:9-30`) | |

Cuidado com o zero: `formatMoneyInput(0)` devolve `''` (`utils/currency.ts:19-21`) e `parseMoneyInput('')` devolve `null` (`:11`). Com sugestão 0, o campo aparece vazio; a tela precisa preencher `0,00` ou tratar vazio como 0 na abertura. No fechamento, `counted` vazio deve ser erro, não 0.

### `/painel/caixa`, com caixa aberto
| Elemento | Componente e props | Observação |
|---|---|---|
| Saldo previsto | `MetricCard class="col-span-2" tone="accent" :label :value` (`MetricCard.vue:2`; uso em `HistoryView.vue:157-161`) | Sem `hint`: ele desenha uma seta de link (`MetricCard.vue:18-23`) |
| Entradas, saídas | 2 x `MetricCard` (tom padrão) em `grid grid-cols-2 gap-3` | `tone` só aceita `default` e `accent`; não criar tom `success`/`danger` |
| Valor inicial, vendas em dinheiro | `<dl>` de linhas como `ExpensesView.vue:135-140` | `text-ink` (ver A2 sobre `accent`) |
| Avisos (noCashSales, overnight, reopened, unassigned) | inline: `rounded-card bg-raised px-4 py-3 text-sm text-ink ring-1 ring-line` (caixa de `ExpenseForm.vue:55`); `role="status"` como `Domain/Settings/ScheduleSettingsTab.vue:132` | Não há token de aviso (`styles/core.css:55-64`). Não usar `danger` |
| "Incluir no caixa" (Fase B) | `BaseButton variant="secondary" size="lg" block` dentro do aviso | |
| Lista de movimentos | `<ul class="divide-y divide-line ... rounded-card bg-surface">` (`Domain/Finance/History/HistoryList.vue:34`) | |
| `CashMovementRow` | layout de `Domain/Finance/Expenses/ExpenseItem.vue:12-44` | Primeira linha: rótulo do tipo + valor com sinal (`+`/`−`), `tabular-nums`. Segunda: descrição e/ou `staff_name`. Cor só em ponto/ícone `aria-hidden`; valor em `text-ink` (A2) |
| Remover | botão de ícone como `ExpenseItem.vue:32-41`, com `size-11` | `aria-label` com tipo e valor (a descrição pode ser nula). Só em caixa aberto |
| "Novo movimento" | `BaseButton size="lg" block` | |
| "Fechar caixa" | `BaseButton variant="secondary" size="lg" block` | |
| "Histórico" | `BaseButton variant="ghost" :to="{ name: ... }"` (`BaseButton.vue:16,66-69`) | |

### `CashMovementSheet`
| Elemento | Componente e props | Observação |
|---|---|---|
| Casca | `BaseSheet :title="t('cashier.movement.new')" @close` (`BaseSheet.vue:16-17`), aberto por `useQueryOverlay` (`composables/useQueryOverlay.ts:16-35`) | Envolver o conteúdo em `max-h-[70dvh] overflow-y-auto overscroll-contain`, como `Domain/Schedule/AgendaActionSheet.vue:219`: o `BaseSheet` não rola sozinho. Ver A1 |
| Tipo | `ChoiceChips v-model :options :label` (`ChoiceChips.vue:7-8`), `h-11` | Precisa de `label` visível: texto "Tipo" falta na spec |
| Dicas por tipo | `<p class="text-xs text-muted">` logo abaixo dos chips | |
| Profissional (vale) | `SelectField v-model :label :options placeholder :error` (`SelectField.vue:8-11`); `value: String(id)` como `Domain/Finance/Commission/CommissionAdjustmentsPanel.vue:54` | Pôr acima da descrição: a lista não usa Teleport e pode ser cortada pela rolagem (`base-ds.md:13`) |
| Valor, descrição | `TextField inputmode="decimal"`; `TextField :maxlength="40"` | |
| Confirmação de saldo negativo | dois toques + região `sr-only aria-live="polite"` (`AgendaActionSheet.vue:128-134,258,266-275`) | A pergunta é longa para rótulo de botão: mostrar o texto em `<p>` e usar botão curto |
| Enviando | botão `:disabled`; devolver o foco se cair no `body` (`AgendaActionSheet.vue:136-148`) | Senão o Tab escapa da armadilha (`BaseSheet.vue:55-66` só trata primeiro e último) |
| Erro da API | `<p class="text-sm font-semibold text-danger" role="alert">`, folha continua aberta (`AgendaActionSheet.vue:229`) | |

**Barbeiro emprestado em `useTeamStore` (conferido): sim, nos dois sentidos.** `team.store.ts:14-26` chama `GET /team/staff` (`team.api.ts:62-65`); para a dona, `PresentStaffList.php:29-30` usa `ListStaff` sem filtro (`backend/src/Domain/Team/Actions/ListStaff.php:15-22`).
- Emprestado para esta unidade: tem linha própria aqui (`backend/src/Domain/Team/Models/Staff.php:52-63`, `to_staff_id`), logo vem.
- Emprestado para fora: a linha de origem fica `active = false` (`Team/Actions/DeactivateStaffForMove.php:15`; `Staff.php:72-79`) e vem também.
- Vêm ainda os removidos (`removedAt != null`, `team.model.ts:20-21`) e os transferidos (inativos). O `StaffMember` (`team.model.ts:12-27`) não tem campo que separe transferido de emprestado.
- Sugestão: opções = `members.filter(m => m.removedAt === null)`. Não filtrar por `active` (AC7). Removidos: decidir (V9).
- Chamar `team.ensureLoaded()` e tratar falha: ela é engolida e deixa a lista vazia (`team.store.ts:19-22`); com carga em andamento retorna sem esperar (`:15`), então derivar as opções por `computed`.

### `CashierCloseForm`
| Elemento | Componente e props | Observação |
|---|---|---|
| Campos | 2 x `TextField inputmode="decimal"` + `TextField :maxlength="120"` | `carry_over > contado` em `:error` |
| Diferença ao digitar | `<p aria-live="polite">` com `close.matches/over/short` | O texto distingue; cor não é necessária |
| Confirmação | dois toques (mesmo padrão acima) ou `role="group"` com confirmar e desistir (`Domain/Client/ClientAppointmentCard.vue:126-139`) | Preferir o grupo com `BaseButton size="lg"` (os botões de lá são `h-10`) |
| Resumo pós-fechamento | `<dl>` (`ExpensesView.vue:135-140`) + `role="status"` + `BaseButton size="lg" block` "Abrir novo caixa" | |

Não usar `window.confirm` (como `Domain/Catalog/ProductsPanelView.vue:162`): foge da aparência e AC29/AC30 pedem teste.

### `/painel/caixa/historico`
| Elemento | Componente e props | Observação |
|---|---|---|
| Abas | `BaseTabs v-model :tabs id-prefix="cashier" :label` (`BaseTabs.vue:11-12`) | Criar os painéis `cashier-panel-<id>` com `role="tabpanel"` e `aria-labelledby="cashier-tab-<id>"` (`:47,52`) |
| Período | reaproveitar `Domain/Finance/History/HistoryPeriodFilter.vue:8-10` (`v-model:period`, `v-model:customRange`, `maxDate`, `error`) com `periodRange` e `customRangeError` (`historyPeriod.ts:25-55`) | É componente de domínio de Finance, sem dependência de store. Passar o `today` da API, não `new Date()` (V4) |
| Filtro de tipo | `ChoiceChips` com "Todos" + 4 tipos | "Todos" falta na spec |
| Totais por tipo | `<dl>` de linhas | Não usar 4 `MetricCard` em 375 px |
| Lista de caixas | `<ul>` de `RouterLink`, linha como `HistoryList.vue:35-42` | Mostrar Aberto/Fechado por texto (`bg-raised text-muted`); textos faltam |
| Paginação | **recomendado:** cursor + "Carregar mais" como `HistoryView.vue:80-95,194-203` | Ver abaixo |
| Resposta atrasada | contador `generation` (`HistoryView.vue:50-77`) ou `clears` (`Domain/Settings/settings.store.ts:26-27,68-108`) | Linhas da spec conferidas: corretas |

**Paginação (conferido).** `HistoryView` usa cursor: `history.api.ts:26-29`, `next_cursor` (`:49`), e no backend `cursorPaginate` com 50 por página (`backend/src/Domain/Finance/Actions/ListHistory.php:22,28`). `ExpensesView.vue` não pagina (lista o mês inteiro, `:192-213`). A busca por `paginate|forPage|'page'` no backend não achou outro formato. A spec pede `page` e 30 (AC14): ver V2. Scroll infinito (`HistoryView.vue:99-110`) é dispensável no caixa; só o botão.

### `/painel/caixa/historico/:id`
Resumo em `<dl>`, movimentos com `CashMovementRow` sem remover, vendas em dinheiro (Fase B) em lista como `HistoryList.vue:34-43`, "Reabrir caixa" = `BaseButton variant="secondary" size="lg" block` com confirmação (mesmo padrão do fechamento). Erro `CASH_SESSION_ALREADY_OPEN` em `role="alert"`.

### Menu, rotas, unidade, erros
| Ponto | O que fazer | Referência |
|---|---|---|
| Item "Caixa" | `'cashier'` no tipo e na lista, `isVisible: isOwner`; o `name` é o nome da rota | `Dashboard/usePanelAccess.ts:21,29-37` |
| Ícone | chave `cashier` em `ICONS` (o `Record` é tipado, sem ela não compila) | `Dashboard/PanelMoreSheet.vue:16-22` |
| "Mais" ativo | incluir as 3 rotas em `MORE_ROUTES` (A3) | `Dashboard/PanelNav.vue:31` |
| Rotas | `requiresAuth` + `requiresOwner` | `router.ts:71-75` |
| Troca de unidade | `useCashierStore().clear()` e recarga (A4) | `Domain/Tenant/organization.store.ts:109-124` |
| Erro com data | `t('errors.api.cashSessionClosed', { date })`, lendo `ApiError.data` como `attemptsLeft` | `composables/useApiErrors.ts:5-67,91-94` |

## Lacunas reais (nenhuma pede componente novo)
| Lacuna | Solução sem componente novo |
|---|---|
| Sem componente de aviso, vazio, carregando, confirmação | padrões inline acima. Componentizar é rodada própria do DS |
| `MetricCard` sem tom de entrada/saída | rótulo "Entradas"/"Saídas" + tom padrão |
| Sem token de aviso | `raised` + `line` + texto. Token novo: decisão do desenvolvedor |
| `BaseSheet` sem rolagem interna | wrapper `max-h` na folha, como `AgendaActionSheet.vue:219` |
| `SelectField` dentro de `BaseSheet` | correção em componente existente (A1) |

## Tokens
- Só os de `core.css:55-68`: `page, surface, raised, ink, muted, line, accent, on-accent, danger, success`, `rounded-card`, `shadow-soft/float`; `rounded-button` via `BaseButton`/`SelectField`.
- Spec seção 7 (cores): entrada `success`, saída `danger`, valor inicial `accent`, fora do caixa `muted`. Aplicar como marca decorativa junto do rótulo, não como cor de texto pequeno (A2).
- Opacidades já usadas e reaproveitáveis: `bg-danger/10`, `ring-danger/40` (`ExpensesView.vue:122`), `bg-success/10` (`HistoryView.vue:172`).

## Acessibilidade
- **Foco:** `BaseSheet` foca o diálogo, prende Tab e devolve o foco (`BaseSheet.vue:42-66,81-92`). `BaseButton`, `ChoiceChips`, `BaseTabs` têm `focus-visible`. Botões e links inline novos precisam de `focus-visible:outline-2 outline-accent` (como `PanelMoreSheet.vue:43`); `ExpenseItem.vue:22-41` não tem, não copiar essa omissão.
- **Roles:** erro `role="alert"`; aviso e sucesso `role="status"`; diferença e confirmação `aria-live="polite"`; chips `radiogroup`; abas `tablist`/`tabpanel`.
- **Cor:** nunca única pista (AC28): rótulo do tipo e sinal no valor.
- **Contraste conhecido:** `text-danger` mede 4,04 a 4,37 nos seis temas claros e `text-accent` 4,42 em classic escuro (`../agenda-em-grade/06-gates-tarefa-11.md:31-32`). Pendente com o dono; o caixa não deve aumentar o uso em texto de valor.
- **Campos:** `TextField` liga erro por `aria-describedby` (`TextField.vue:53-60`) sem `role="alert"`: ao falhar o envio, focar o primeiro campo inválido.
- Leitor de tela e aparelho real: não verificado.

## 375 px
- `MetricCard`: saldo em `col-span-2`, entradas e saídas em 2 colunas, como `HistoryView.vue:157-161`. Valores grandes (perto de R$ 1.000.000,00) em `text-[22px]` numa meia coluna: não medido; se estourar, empilhar.
- `ChoiceChips`: 4 ou 5 chips quebram em 2 linhas (`flex-wrap`, `ChoiceChips.vue:14`). Aceitável.
- Folha: teclado virtual cobre o formulário; `max-h-[70dvh]` com rolagem interna.
- Linhas: `min-w-0 flex-1` + `break-words` no texto e `shrink-0 tabular-nums` no valor (`ExpenseItem.vue:13-17`).
- `pb-28` na página para o menu flutuante; botões principais empilhados com `block`.
- Nada disso foi medido em navegador (smoke G8).

## Achados
| # | Sev. | Onde | Está | Deveria (padrão existente) | Consumidores (grep) |
|---|---|---|---|---|---|
| A1 | importante | `components/ui/BaseSheet.vue:35-40,89` x `SelectField.vue:127-132` | O `keydown` do sheet é em captura na `window` e chama `stopImmediatePropagation`: Esc com a lista do `SelectField` aberta fecharia a folha inteira e perderia o digitado. Lido no código, não executado | Esc fecha só a lista quando há `[aria-expanded="true"]` dentro da folha, como o `SelectField` já pretende (`stopPropagation`, `:130`). Ajuste no `BaseSheet` + teste | `BaseSheet`: `AgendaActionSheet.vue:207`, `PanelMoreSheet.vue:36`, `StaffProfileForm.vue:50`, `TeamView.vue:330`. Nenhum parece ter `SelectField` dentro (o de `TeamView.vue:309` está fora da folha): o caixa é o primeiro |
| A2 | importante | `core.css:93` (`--success #1f9d61` sobre `surface #ffffff`, `:121,143,165,187,209,231`) e `:92` | `text-success` no claro dá cerca de 3,5:1 (**calculado**, não medido no navegador); `text-danger` 4,04 a 4,37 (medido) | No caixa, valor e rótulo em `text-ink`; cor em ponto/ícone. Mudar token: decisão do desenvolvedor | `text-success`: 17 arquivos, 20 ocorrências; `text-danger`: 64 arquivos (`07-revisao-tarefa-11.md:81`) |
| A3 | importante | `Dashboard/PanelNav.vue:31` | Lista fixa de rotas do "Mais"; a spec (seção 7, "Editar") não cita o arquivo | Acrescentar `cashier` e as rotas do histórico e detalhe | `PanelNav` em `App.vue:133` |
| A4 | importante | `organization.store.ts:109-124`; `App.vue:130` | O seletor de unidade aparece em toda tela autenticada, inclusive no caixa. Só `clear()` deixa a tela montada sem dado | A tela observa a unidade (ou o status `Idle`) e recarrega, ou `reloadUnitData` chama o `load` como faz com agenda e mês (`:120-121`) | `selectUnit`: `UnitSelector.vue:48`, `NewUnitView.vue:73` |
| A5 | importante | `i18n/pt-BR.ts:428` | "Tudo o que sai do caixa entra no lucro e na margem." Com o módulo, é falso para sangria e vale (R8) | Novo texto de `expenses.subtitle` (dono/spec) | `ExpensesView.vue:118` |
| M1 | menor | `ChoiceChips.vue:14-31` | `radiogroup` sem setas nem tabindex itinerante | Como `BaseTabs.vue:22-33,53` | `HistoryPeriodFilter.vue:24`, `AgendaSeriesCancel.vue:92`, `AppointmentSeriesForm.vue:62`, `AppearanceSettingsTab.vue:56`, `ScheduleSettingsTab.vue:131,135` |
| M2 | menor | `BaseSheet.vue:115-118`; `ExpenseItem.vue:25,35` | Alvos de 40 px | 44 px (`BaseButton.vue:42`) | 4 usos do `BaseSheet`; `ExpensesView.vue` |
| M3 | menor | `MetricCard.vue:13` com `tone="accent"` | Rótulo `text-xs` com `opacity-75`: em classic escuro dá cerca de 3,7:1 (calculado) | Sem opacidade no tom `accent` | `MonthSummaryCard.vue:55`, `HistoryView.vue:158` |
| M4 | menor | `base-ds.md:7-8` | Não lista `BaseSheet`, `AgendaGrid`, `AgendaEvent`, `WeekdayChips` | Atualizar a referência | rodadas do DS |
| M5 | menor | `HistoryPeriodFilter.vue` em `Domain/Finance/History` | Passaria a ter uso em 2 domínios, com chaves `history.*` | Importar como está no MVP; mover só se surgir 3º uso | `HistoryView.vue:146` |

## Divergências com a spec (não alterada)
| # | Spec | Código / lacuna | Sugestão |
|---|---|---|---|
| V1 | `:214` "padrões inline (`ExpensesView.vue:122,173`)" para aviso, vazio, carregando e confirmação | Só há alerta de erro e vazio | Citar `HistoryView.vue:178-191`, `AgendaGridView.vue:255-258`, `AgendaActionSheet.vue:128-134` |
| V2 | AC14 e `:179,188`: `page`, 30 por página | A lista vizinha é cursor, 50 | Usar cursor (30 pode ficar) antes de escrever a Action |
| V3 | AC17: movimentos por período sem paginação | Lista sem limite num período longo | Paginar ou limitar o período (o filtro já limita a 366 dias, `historyPeriod.ts:8`; a spec não dá teto à API) |
| V4 | `:217` o front nunca calcula "hoje" | O filtro de período parte de hoje (`HistoryView.vue:16,21,41`) e os endpoints de histórico não devolvem `today` | Ler `today` de `cashier/current` antes de montar o período |
| V5 | `:213` arquivos a editar | Falta `Dashboard/PanelNav.vue` (A3) | Incluir |
| V6 | AC27 "Tentar de novo" e tabela `:220-247` | Faltam chaves: tentar de novo, carregando, falha de carga, voltar, "Histórico", rótulo "Tipo", "Todos", "Carregar mais", vazio de movimentos, Aberto/Fechado, contado/diferença no histórico, desistir da confirmação, erros de validação dos campos | Acrescentar `cashier.*`; as de período reaproveitam `history.*` |
| V7 | `open.suggestionHint` | Sem caixa anterior a sugestão é 0: "Ficaram R$ 0,00 do último caixa" | Ocultar quando 0 |
| V8 | `reopenedWarning`: "As vendas de hoje não entram nele" | Só vale se `business_date` for anterior a hoje (R6); aí `overnightWarning` também dispararia | Mostrar `reopenedWarning` com `reopened_at && is_from_previous_day` e omitir o outro |
| V9 | AC7: vale aceita inativo ou emprestado | Não diz se removido aparece; transferido é indistinguível de emprestado no front | Ocultar removidos; decidir os transferidos |
| V10 | `:216` valor inicial `accent`; entrada `success`; saída `danger` | Contraste (A2); `MetricCard` sem esses tons | Cor só como marca |
| V11 | `:267` "Não verificado: formato de paginação; empréstimo; contraste" | Respondidos aqui | Atualizar na próxima revisão da spec |

## O que já está bom (não mexer)
- `BaseSheet`: foco, Tab, Esc por pilha, trava de rolagem, id único, safe-area e teste (`BaseSheet.vue:35-99`); fora o A1, não tocar.
- `BaseButton` (`lg` 44 px, variantes, foco, `BaseButton.vue:40-64`), `BaseTabs` (teclado, `:22-33`), `SelectField`, `TextField`, `ChoiceChips` (`h-11`), `BaseCard`.
- `utils/currency.ts:4-21`, `formatDayMonth`/`fromIsoDate` (`utils/date.ts:19,60`), `useApiErrors`, `useQueryOverlay`, padrões de resposta atrasada (`settings.store.ts:26-108`).
- `HistoryPeriodFilter` e `historyPeriod.ts`: reaproveitar sem alterar. `UndoToast` não é necessário (a spec pede confirmação).

## Backlog sugerido
| Item | Sev. | Esforço | Quando |
|---|---|---|---|
| Esc do `SelectField` dentro do `BaseSheet` + teste (A1) | importante | P | na tarefa A6, antes da folha |
| Incluir `PanelNav.vue` e recarga na troca de unidade (A3, A4) | importante | P | A5 |
| Ajustar chaves de texto e paginação na spec (V2, V6) | importante | P | antes de A3 |
| Novo `expenses.subtitle` (A5) | importante | P | A6 |
| Contraste de `success`/`danger`/`accent` no DS (A2, M3) | importante | M | rodada própria, decisão do dono |
| Setas no `ChoiceChips` (M1) | menor | P | rodada do DS |
| Alvos de 44 px (M2) | menor | P | rodada do DS |
| Atualizar `base-ds.md` (M4) | menor | P | rodada do DS |

## Decisões do desenvolvedor
1. Token de contraste para `success`/`danger` (ou manter e usar cor só como marca, recomendado para o caixa).
2. Cursor (recomendado) ou `page` no histórico.
3. Vale para barbeiro transferido ou removido.
