# 01 - Auditoria do SelectField (design system linkcut)

Escopo: so o seletor. Somente leitura. Paths relativos a `frontend/src`. Checklist aplicado: Tokens, Componentes, Duplicacao, Acessibilidade, Uso nas telas, Testes (Responsivo e Documentacao so onde citado).

## Contagem
bloqueante 2 | importante 5 | menor 3

## a) Ja existe componente com lista estilizada?
Nao. Unico `<select>` do frontend: `components/ui/SelectField.vue:18`. Nao ha `role="listbox"`/`combobox` em .vue (verificado pelo caller; `Grep <select|<option` so devolveu SelectField.vue:18,26,27). Base para estender: o proprio SelectField (mantem API `label/options/placeholder/error` + `v-model`, linhas 5-10). Padroes reaproveitaveis de `components/ui/InfoTooltip.vue`: clique fora via `pointerdown` no document (63-65, 67-75), Esc com `stopPropagation` (56-61), `z-30` + `shadow-float` + `rounded-card` (106), `keepOnScreen` (20-28), `aria-expanded` (84). Nao e reuso direto (InfoTooltip e tooltip, role="tooltip", abre por hover); e extensao de padrao. Estender SelectField > criar componente novo.

## b) Achados

### Bloqueante
B1. `components/ui/SelectField.vue:23` - a lista aberta e a nativa do navegador (popup do SO, cor azul do UA). Deveria: painel com `bg-surface`, `ring-1 ring-line`, `shadow-float`, item ativo em `bg-raised`/`accent` (tokens de `styles/core.css:5` da base-ds; `--shadow-float` core.css:67). Hoje fora do DS e nao tematizavel (nem `data-theme` nem modo escuro). Consumidores: todos os 10 usos (lista em "Consumidores").
B2. `SelectField.vue:23` - seta nativa colada na borda: `px-5` simetrico, sem `appearance-none` e sem icone proprio; a seta e desenhada pelo navegador na borda direita. Deveria: `appearance-none`/botao proprio com `pr` maior + chevron SVG fino `currentColor` afastado da borda (padrao de icone SVG inline como em InfoTooltip.vue:90-93, `stroke-width` 2.2, `aria-hidden`). Medida exata do afastamento = decisao do desenvolvedor (Figma nao tem valores).

### Importante
I1. `SelectField.vue:23` `rounded-full` fixo, enquanto o DS tem `rounded-button` (`styles/core.css:257-259`, formula `--control-height * --button-roundness`). Ver (d)/(e). Campo nao acompanha `data-button-shape` escolhido em Aparencia.
I2. `SelectField.vue:23` `h-11` sem `[--control-height:2.75rem]`. Hoje coincide com o default `2.75rem` (core.css:258), mas ao usar `rounded-button` convem declarar como BaseButton (`BaseButton.vue:43-44`) para nao quebrar se a altura mudar.
I3. A11y/teclado: ao trocar por lista propria, e preciso reproduzir o que o nativo da (ver f). Padrao ARIA (combobox/listbox) ainda nao existe no projeto; nao ha teste de a11y para ele. Foco visivel hoje: `focus:ring-2 focus:ring-accent` (23); manter igual a TextField.vue:55.
I4. Testes: SelectField nao tem teste proprio (base-ds.md: so BaseTabs, buttonSkin, HorizontalScroller, InfoTooltip, OtpInput, ShareSheet tem). Checklist "Testes" - criar `components/ui/SelectField.test.ts` (AAA).
I5. Documentacao: comentario do componente (`SelectField.vue:4`) diz "styled like TextField"; ao mudar de forma, atualizar o comentario (checklist "Documentacao" - sem Storybook).

### Menor
M1. `SelectField.vue:17,29` e `TextField.vue:41,58` repetem o bloco label/mensagem de erro (`pl-2 text-xs`, `mt-1.5`). Duplicacao pequena; so extrair se a rodada tocar nos dois. Nao obrigatorio.
M2. Option "placeholder" depende de `value=""` (SelectField.vue:26); em lista propria vira estado do botao, nao item selecionavel (ver f).
M3. API de erro: SelectField nao tem `hint` (TextField.vue:7,34 tem). Inconsistencia entre irmaos; nao e queixa, so registrar.

## Consumidores (grep `SelectField`)
- `BioLink/BioLinkView.vue:101` (publica, tela "Unidade")
- `Dashboard/DashboardView.vue:308` (filtro "Barbeiro")
- `Domain/Finance/Commission/CommissionAdjustmentsPanel.vue:157,159,162,163` (4)
- `Domain/Finance/Commission/CommissionReportPanel.vue:92`
- `Domain/Finance/Commission/CommissionRulesPanel.vue:81` (com placeholder), `:82`
- `Domain/Settings/AddressEditor.vue:130` (UF, 27 opcoes, com placeholder e erro); AddressEditor e usado tambem em `Domain/Onboarding/OnboardingView.vue:143` e `Domain/Tenant/NewUnitView.vue:109`, alem de `LinkSettingsTab.vue:121`
- `Domain/Settings/LinkSettingsTab.vue:158` (icone do link, dentro de card `bg-raised`)
- `Domain/Tenant/UnitSelector.vue:56` (montado em `App.vue:105`, global em telas `requiresAuth`)

## c) Onde a lista aberta pode ser cortada ou ficar sob outra coisa
Premissa: painel `absolute` dentro do SelectField (como InfoTooltip.vue:106), `z-30`. Alternativa e render em `<Teleport to="body">` com posicao calculada, que elimina todos os cortes abaixo (decisao de implementacao, nao do DS).

- BioLinkView: `BioLinkView.vue:70` `<main ... overflow-hidden>`. O select esta em `:100` dentro de `div` `min-h-dvh ... pb-10` (`:85`). Painel absoluto estende para baixo sobre "outras unidades" (`:107`) e os botoes (`:118`); cortaria so se passar da base do `main`, improvavel (conteudo abaixo e maior que a lista de poucas unidades), mas marcas com muitas filiais em tela baixa podem passar. Risco: botoes `BaseButton elevated` abaixo (sombra/`relative`) podem pintar por cima se o painel nao tiver z-index; `ShareButton z-10` (`:82`) e `-z-10` do fundo (`:72`) nao conflitam. `PaletteToggle fixed z-40` (`App.vue:104`) fica no topo, nao sobrepoe.
- UnitSelector: `App.vue:105` fica fora de qualquer overflow; contexto = `div mx-auto max-w-md` (`UnitSelector.vue:55`). Painel abre sobre o conteudo da rota. Sem corte; z-30 igual ao `ClientLayout.vue:108` (nav fixa, so em area cliente) e SaveBar (`SaveBar.vue:11`), que vem depois no DOM e ganham no empate.
- Dashboard: `DashboardView.vue:307` `div mt-8` sem overflow. Sem corte. Abre sobre a agenda (`:311`).
- Commission: `CommissionView.vue:55` (`max-w-lg`), painel de aba `space-y-4` (`:72`), formularios `rounded-card bg-surface p-4` sem overflow (`CommissionAdjustmentsPanel.vue:155`, `CommissionRulesPanel.vue:80`, `CommissionReportPanel.vue:87`). Sem corte. Dois selects em `grid grid-cols-2` (`CommissionRulesPanel.vue:83`; Adjustments `:158`): coluna estreita (max-w-lg dividido em 2), o painel deve poder ter largura minima do campo e nao menos.
- Settings (AddressEditor / LinkSettingsTab): `SettingsCard` = `BaseCard` `rounded-card bg-surface ring-1` sem overflow (`BaseCard.vue:8`, `SettingsCard.vue:8`), grid `gap-4`. Sem corte. Mas `SaveBar` `fixed bottom-0 z-30` (`SaveBar.vue:11`) aparece quando ha alteracao (`SettingsView.vue:149-150`): se a lista abrir para baixo perto do rodape, o painel `z-30` fica sob a SaveBar (mesmo z, SaveBar vem depois) e o toast `z-40` (`SettingsView.vue:160`) fica por cima. Precisa de z maior que 30 ou abrir para cima (flip). Ver tambem toast `bottom-24`.
- UF em AddressEditor: `AddressEditor.vue:121` `grid-cols-[minmax(0,1fr)_7rem]`, coluna de 7rem (112px). `stateOptions` = `BRAZIL_STATES` (27 UFs, `settings.model.ts:72`; `AddressEditor.vue:26`). Painel de 27 itens precisa de `max-height` + rolagem interna e nao pode herdar a largura de 7rem se o texto for maior (UF e 2 letras: cabe). Altura 27 x ~2.5rem = ~67rem, maior que qualquer viewport: rolagem interna obrigatoria (a nativa ja faz). Em celular, perto do rodape, flip para cima ou rolagem da pagina.
- Modais: nenhum consumidor esta dentro de modal hoje (BookingModal `z-50`, `overflow-hidden`, `BookingModal.vue:302,311,357`; ReassignSheet `z-50`; ShareSheet `z-50`; LegalDialog `z-[60] overflow-y-auto`, `LegalDialog.vue:42` - nao contem SelectField, conferido pela lista de consumidores). Se um dia entrar num modal, o painel `absolute` sera cortado pelo `overflow-hidden`/`overflow-y-auto` desses containers; e uma restricao a documentar.
- LinkSettingsTab icone: dentro de `div ... rounded-2xl bg-raised` (`:142`); painel com `bg-surface` fica visivel sobre `bg-raised` com `ring`/sombra. Em `PhoneFrame.vue:25` (`overflow-y-auto`) so ha preview, sem select.
- Escala z-index existente: `-z-10`, `z-10`, `z-30` (tooltip, SaveBar, Portfolio StickyBookingBar `:10`, ClientLayout nav), `z-40` (PaletteToggle, toast, UndoToast, CookieBanner), `z-50` (modais), `z-[60]` (Legal). Nao ha token de z-index. Painel da lista: valor novo = decisao do desenvolvedor; para convivio com SaveBar (z-30) tem que ser > 30 e < 40 ou teleportado.

## d) `data-button-shape`: onde e aplicado e se os consumidores herdam
- Aplicado em `<html>` por `applyThemeToDocument` (`composables/useTheme.ts:37-42`, `dataset.buttonShape`), chamado por `App.vue:43` com `publicPageStore.theme` em rotas publicas e `settingsStore.theme` no painel (`App.vue:42`). Logo todo o app, publico e painel, herda `--button-roundness` (`core.css:246-255`: pill 0.5, rounded 0.2222, square 0; default `:root` 0.5).
- Tambem aplicado localmente em previews: `PhoneFrame.vue:11,23` (`v-bind="themeAttributes"`), `ButtonShapePicker.vue:24`, `ButtonStylePicker.vue:24`. Nenhum contem SelectField.
- Todos os 10 consumidores estao sob `<html>`, portanto herdam. Nao ha consumidor em subarvore que reaplique forma. Ressalva: o painel do dashboard usa a forma salva pelo barbeiro (`App.vue:42`), entao o seletor interno mudaria de formato conforme o barbeiro configurou, nao so na pagina publica.
- Raio do painel da lista: `rounded-button` e `--control-height` (`core.css:258`) calcula raio = altura x roundness. Se o painel usar `rounded-button` com a altura do campo (2.75rem) herdada, em pill o raio e 1.375rem, adequado para uma barra de 2.75rem mas desproporcional num painel de varios itens (painel de 10rem com raio 1.375rem fica "inchado" e corta os cantos dos itens). Opcoes sem mudar valor: (1) `rounded-card` (`--radius-card: 1rem`, core.css:68) fixo para o painel, ja usado em cards, tooltip (`InfoTooltip.vue:106`) e formularios; funciona em qualquer forma exceto que em `square` ficaria arredondado enquanto o campo e quadrado; (2) `rounded-button` no painel com `--control-height` explicito menor (ex.: altura de um item) via `[--control-height:...]` como BaseButton faz (`BaseButton.vue:43-44`), assim square=0, rounded/pill proporcionais ao item; escolha do valor = decisao do desenvolvedor. Recomendacao: item ativo e painel usam `rounded-button` com `--control-height` do item; so cair em `rounded-card` se o dev quiser painel sempre suave. Nao ha utilitario de raio de painel dedicado hoje.
- O Figma (so imagem, sem medidas): pilula com contorno fino e seta fina; nao mostra lista aberta; "Iris" tem cantos arredondados + sombra dura (`button-hard-shadow`, core.css:272-275, ja existe). Nao inventar valores.

## e) SelectField seguindo `rounded-button` vs TextField/TextArea `rounded-full`
`TextField.vue:55` e `TextArea` (grep) usam `rounded-full`. Em forma `square`/`rounded`, o SelectField mudaria e inputs ao lado nao. Lugares com campos lado a lado: `AddressEditor.vue:121` (cidade TextField + UF Select), `CommissionRulesPanel.vue:83` / `CommissionAdjustmentsPanel.vue:158` (grids de 2), `CommissionReportPanel.vue:89-92` (date + select), `LinkSettingsTab.vue:143-163` (Text, Text, Select empilhados).
Opcoes:
1. Manter `rounded-full` no campo e so estilizar a lista (seta + painel). Zero risco, nada muda para o pedido "se o botao for quadrado, fica quadrado" (nao atende).
2. SelectField `rounded-button` e TextField/TextArea continuam `rounded-full` (o que foi pedido literalmente): campos desencontrados em forma square/rounded. Pior consistencia.
3. SelectField, TextField e TextArea passam todos a `rounded-button` (com `[--control-height:2.75rem]`): formulario coerente, mas e mudanca sistemica (afeta todos os formularios, ~todas as telas; `TextArea` tem altura variavel, onde `rounded-button` com altura grande vira quase circulo em pill: precisaria de `--control-height` fixo). Exige aprovacao.
Recomendacao: opcao 3 se a intencao e "campo acompanha o design"; senao 1 como primeira rodada e deixar a decisao de forma dos campos para uma rodada propria. Decisao do desenvolvedor. Nao altero nada.
Nota: `rounded-button` e documentado em core.css:240-245 como forma "dos botoes"; Settings descreve que vale para "link, portfolio e agendamento" (`i18n/pt-BR.ts:695`), nao para formulario do painel; usar nos campos amplia o significado da config.

## f) Comportamento do select nativo que precisa ser mantido
- Label associado: `<label :for="id">` + `useId` (`SelectField.vue:12,17,19`); o botao novo precisa do mesmo `id`/`aria-labelledby` (testes usam `getByLabelText('Unidade')`).
- Placeholder desabilitado: `<option value="" disabled>` (`:26`), usado por `CommissionRulesPanel.vue:81` e `AddressEditor.vue:134`. No custom: mostra texto do placeholder quando `model===''`, item nao selecionavel/ausente da lista.
- Erro/aria: `aria-invalid` e `aria-describedby` -> `messageId` (`:21,22,12`), `<p :id>` `text-danger` (`:29`); `ring-danger` (`:24`). Manter em botao/combobox.
- Valor inexistente: nativo mostra vazio quando `model` nao esta nas opcoes (ex.: `UnitSelector.vue:36` devolve `''` quando `activeUnitId` nulo; `BioLinkView` `selectedUnitSlug`). Custom: mostrar placeholder/vazio, sem lancar.
- Teclado: setas, Home/End, Enter/Espaco abre/seleciona, Esc fecha, Tab sai; hoje gratis. Reproduzir com `role="combobox"`/`listbox` + `aria-activedescendant` ou usar botao + lista de `role="option"`.
- Busca por digitacao (type-ahead): nativo salta ao item pela primeira letra; importante em UF (27 itens). Implementar buffer de caracteres.
- Celular: o select nativo abre roleta/folha do SO (otima para toque e teclado virtual). Opcoes: manter `<select>` nativo por baixo em dispositivos de toque (fallback), ou lista propria com alvos de toque >= altura do campo e rolagem interna. Decisao do desenvolvedor; recomendo manter a lista propria so quando hover/pointer fine, se quiser preservar UX de celular.
- Eventos: `v-model` via `defineModel<string>({ required: true })` (`:10`), `@update:model-value` usado em `BioLinkView.vue:105`, `AddressEditor.vue:136`, `LinkSettingsTab.vue:162`. Emitir igual (nao mudar prop publica).
- Desabilitado: SelectField nao tem prop `disabled` hoje (nenhum consumidor usa); nao criar sem pedido.

Testes a adaptar
- `Domain/Tenant/__tests__/UnitSelector.test.ts:49,102,124,148` `user.selectOptions` (so funciona com `<select>`); `:123` `as HTMLSelectElement).value`; `:105,138,160,169,179` `getByRole('option'...)` assumem option sempre no DOM (nativo); em lista fechada as options nao existem. Reescrever: abrir o combobox (click/Enter), clicar `role="option"`, e checar `aria-expanded`/texto do botao em vez de `.value`.
- `BioLink/__tests__/BioLinkView.test.ts:132` `fireEvent.update(getByLabelText('Unidade'), 'filial-centro')` (nativo muda o valor via evento `change`); precisa virar abrir + clicar opcao.
- `Dashboard/__tests__/DashboardTeam.test.ts:136` `fireEvent.update(findByLabelText('Barbeiro'), '2')` - mesmo ajuste (nao estava na lista do caller; conferir).
- Se o `<select>` nativo for mantido como camada (a11y/mobile), `selectOptions` continua valendo e esses testes sobrevivem. Esta e uma opcao a pesar na implementacao: menor churn de testes.
- Novo `SelectField.test.ts` (AAA): label, placeholder, erro/aria, valor inexistente, teclado, Esc, clique fora, busca por digitacao.

## Backlog sugerido
| Item | Severidade | Esforco |
|---|---|---|
| Seta propria (chevron SVG, afastada da borda, cor do texto) mantendo `<select>` ou botao | bloqueante (B2) | P |
| Lista propria estilizada (painel bg-surface, ring, shadow-float, item ativo, a11y + teclado + type-ahead) | bloqueante (B1) | G |
| Decidir forma do campo (e): opcao 1/2/3 (decisao do dev) | importante | P (decisao) / M (aplicar) |
| Raio do painel e z-index/flip contra SaveBar e BioLink main (c, d) | importante | P |
| Lista longa de UF: max-height + rolagem + type-ahead | importante | P |
| Estrategia mobile: nativo sob toque ou lista propria | importante | P (decisao) |
| Adaptar testes (UnitSelector, BioLinkView, DashboardTeam) + criar SelectField.test.ts | importante | M |
| Atualizar comentario do componente; considerar hint/disabled; extrair label/erro comum | menor | P |

## O que ja esta bom (nao mexer)
- API `label/options/placeholder/error` + `defineModel` (`SelectField.vue:5-10`), `useId`, associacao label-for, `aria-invalid`/`aria-describedby`.
- Tokens de cor/sombra/anel: `bg-surface`, `text-ink`, `ring-line|ring-danger`, `focus:ring-accent`, `shadow-soft` (identicos a TextField.vue:55).
- Altura `h-11` = default `--control-height` (2.75rem, core.css:258).
- Mecanismo de forma (`rounded-button`, `--button-roundness`, `data-button-shape` no `<html>`, `useTheme.ts:37-42`) e padrao de popover do InfoTooltip: reaproveitar, nao reescrever.
- Todos os 10 consumidores passam so as props existentes; nenhum precisa mudar se a API for mantida.

## Nao consegui confirmar
- Medidas, raio e comportamento da lista aberta no Figma (so imagem; sem lista aberta no no 1-14522).
- Se o `AddressEditor`/`SelectField` aparece dentro de algum container com `overflow` em `OnboardingView.vue` e `NewUnitView.vue` (so li o ponto de uso; nao segui os pais).
- Comportamento visual real (clipping, z-order) - analise estatica, nao rodei o app.
- Se `TextArea.vue` tem `rounded-full` (grep so retornou TextField; TextArea nao casou - pode usar raio diferente; conferir antes da decisao (e)).
