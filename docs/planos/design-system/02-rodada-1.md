# Rodada 1: SelectField no padrão do design + modo claro/escuro por barbearia

Auditoria: `01-auditoria.md` (mesma pasta). Repo: a raiz do repositório.
Caminhos abaixo relativos a `frontend/src/`. Código, comentários e nomes de teste em inglês.
Se este plano divergir das sugestões da auditoria, vale este plano.

## Regras para quem implementa
1. Sem `git add/commit/push`, amend, tag, PR ou deploy.
2. Alterar só os arquivos da lista. Se precisar de outro, parar e avisar.
3. Não mudar valor de token (`styles/core.css` não entra na rodada) nem prop/evento público do `SelectField`.
4. Não abrir `.env`, token, senha ou chave. Sem dependência nova.

## Referências
- Figma, nó 1-14522 ("Heffernan"): visto só como imagem, sem inspeção. Seta fina, da cor do texto, dentro do campo e afastada da borda. **O nó não mostra lista aberta e as medidas não foram lidas.** Espaçamentos abaixo são do linkcut, não do Figma.
- Pedido: a lista acompanha o campo; botão quadrado => campo e lista quadrados, com fundo do design.
- Forma: `rounded-button` (`styles/core.css`), com `data-button-shape` no `<html>` (`composables/useTheme.ts:42`).
- Comportamento de popover: `components/ui/InfoTooltip.vue:56-75` (Esc e clique fora).

## Arquivos
| Arquivo | Mudança |
|---|---|
| `components/ui/SelectField.vue` | Parte A |
| `components/ui/SelectField.test.ts` (novo) | testes da Parte A |
| `Domain/Tenant/__tests__/UnitSelector.test.ts` | trocar interação nativa |
| `BioLink/__tests__/BioLinkView.test.ts` | idem (:132) |
| `Dashboard/__tests__/DashboardTeam.test.ts` | idem (:136) |
| `composables/useTheme.ts`, `composables/useTheme.test.ts` | Parte B |
| `App.vue`, `components/ui/PaletteToggle.vue` | Parte B |

## Parte A: SelectField
Trocar o `<select>` por botão + lista própria, também no celular. Manter `label`, `options`, `placeholder`, `error` e `v-model` string.

**Campo**
- `<button type="button">`, `w-full min-w-0 h-11 [--control-height:2.75rem] rounded-button`, texto à esquerda com `truncate`. Manter fundo, anel, sombra, foco e cor de erro atuais.
- Seta em SVG inline, `size-4 shrink-0`, `stroke="currentColor"`, traço fino, `aria-hidden`, dentro do `px-5` do campo. Gira 180° aberta; respeitar `motion-reduce`.
- Sem opção correspondente ao valor: mostrar `placeholder` em `text-muted`, ou vazio, sem erro. O placeholder não entra na lista.

**Lista**
- `absolute w-full` num contêiner `relative` que envolve só botão e lista (mensagem de erro fora). Sem Teleport: nenhum consumidor atual está em modal.
- `bg-surface ring-1 ring-line shadow-float p-1 rounded-button [--control-height:2.75rem]`.
- Opções: `min-h-11 rounded-button [--control-height:2.25rem]`, quebra de linha para textos longos. Em "pílula", painel 22px menos `p-1` (4px) = item 18px; em "quadrado", tudo 0.
- Opção ativa/hover: `bg-raised`. Selecionada: `font-semibold` + ícone de check em `text-accent` (não depender só da cor).
- `z-[35]`: acima da SaveBar (`z-30`) e abaixo dos avisos (`z-40`).
- Altura máxima 16rem, com rolagem interna e `overscroll-contain` (27 UFs). Ao abrir, medir o espaço na tela: abrir para cima se não couber abaixo e houver mais espaço acima; limitar a altura ao espaço do lado escolhido. O `<main>` de `BioLinkView.vue` tem `overflow-hidden`: conferir na tela.

**Comportamento e acessibilidade**
- Botão `role="combobox"`, `aria-haspopup="listbox"`, `aria-expanded`, `aria-controls`, `aria-activedescendant` (só aberta), `aria-invalid`, `aria-describedby`. Manter `<label for>`.
- Lista `role="listbox"` nomeada pelo label; itens `role="option"` com `aria-selected` e id único. Foco sempre no botão; tocar numa opção não pode tirar o foco antes da seleção.
- Fechada: clique, Enter, Espaço, seta para baixo ou para cima abrem, com a opção selecionada ativa (senão, a primeira).
- Aberta: setas (sem dar a volta), Home e End movem; Enter/Espaço seleciona; Esc fecha com `stopPropagation`; Tab fecha **sem** selecionar e segue o foco. Clique fora ou perda de foco fecha sem selecionar.
- Digitar busca pelo início do texto, sem diferenciar maiúsculas e acentos; buffer de 500 ms. Fechada, abre a lista e só move a opção ativa. Espaço durante uma busca entra no texto.
- Opção ativa sempre visível na rolagem (`scrollIntoView?.({ block: 'nearest' })`; jsdom não implementa).
- Só emitir se o valor mudar. `options` vazia não quebra. Enter não envia o formulário.
- Remover ouvintes e temporizador ao desmontar.
- Atualizar o comentário do componente.

## Parte B: modo claro/escuro por barbearia
**Diagnóstico:** a API local devolve `corte-fino` com `palette=default, mode=dark`. Num navegador sem `linkcut.visitorMode`, a página abriu `data-mode=dark`. `useTheme.ts:8,59` lê uma chave única para todas as barbearias e `App.vue:43` a põe acima do tema. Um "Claro" antigo explica o print; o `localStorage` do Chrome do desenvolvedor não foi lido (confirmar em janela anônima).

**Correção (mantém o RF22, `docs/requisitos-configuracoes.md:88`)**
- Chave por slug: `linkcut.visitorMode.<slug>`. Não ler, migrar nem apagar a chave antiga `linkcut.visitorMode`.
- `useVisitorMode` recebe o slug reativo (`string | null`) e devolve o modo daquele slug. O estado é compartilhado: clicar no `PaletteToggle` atualiza o `App.vue` na hora. Trocar o slug relê a escolha; valor inválido = sem escolha.
- `App.vue` e `PaletteToggle.vue` passam o mesmo slug: `publicPageStore.slug`, que acompanha a barbearia/unidade do tema. Sem escolha, vale `publicPageStore.theme.mode`.
- `/convite/:token` pode não ter slug: com slug nulo, a escolha fica só em memória e não vale para nenhuma barbearia. Se o visitante já passou por uma barbearia, o store pode manter o slug dela, como já ocorre com o tema; não mudar isso nesta rodada.
- Storage bloqueado: a escolha continua valendo na visita atual.
- Painel e Configurações continuam sem a escolha do visitante.
- Efeito esperado: cada unidade tem tema próprio, então também guarda sua própria escolha. Trocar de unidade pode mudar o modo.

## Parte C: texto do interruptor na lista de ajustes (adendo)
Pedido do desenvolvedor durante a execução, com print: "texto ligar e desligar está ruim, muito grande". Implementador: este chat (mesma rodada).

**Diagnóstico:** `components/ui/ToggleSwitch.vue` sempre mostra o `label`. `Domain/Finance/Commission/CommissionAdjustmentsPanel.vue:185-189` passa "Ligar ou desligar {name}" (`i18n/pt-BR.ts:1100`) ao lado do nome já visível (`:179`). Único uso desse texto.

**Arquivos (além da tabela):** `components/ui/ToggleSwitch.vue`, `components/ui/ToggleSwitch.test.ts` (novo), `Domain/Finance/Commission/CommissionAdjustmentsPanel.vue`.

**Mudança**
- `ToggleSwitch`: nova prop opcional `hideLabel?: boolean` (padrão `false`), com comentário curto. Quando ativa, o bloco de textos (label e description) recebe `sr-only`, em vez do span interno, para não sobrar o espaço do `gap-4`. O `aria-labelledby` continua igual. Sem a prop, nada muda nos demais usos.
- `CommissionAdjustmentsPanel`: usar `hide-label` nesse interruptor. O texto do i18n continua o mesmo: é o nome lido pelo leitor de tela.
- Testes (AAA): com e sem `hideLabel`, o nome acessível é o mesmo; só com a prop o bloco tem `sr-only`; o clique emite o novo valor.

**Critério:** na linha aparecem só nome, detalhe e interruptor; nome longo continua truncado em 375px.

## Não tocar
- `TextField`, `TextArea` (raio próprio de `1.25rem`) e campos soltos, como os de `BookingForm.vue`: continuam como estão. No formato padrão (pílula), `SelectField` e `TextField` continuam iguais. Em "arredondado" ou "quadrado", só o `SelectField` muda; cidade/UF e os formulários de comissão terão formatos diferentes lado a lado. Padronizar os demais é mudança sistêmica e precisa de aprovação.
- `styles/core.css`, `buttonSkin.ts`, backend, seeds e layout da página pública. O campo segue só o **formato** do botão, não o estilo (contorno, sombra dura etc.).

## Testes (AAA)
- `SelectField.test.ts`: label, valor e placeholder; erro e atributos aria; valor ausente; lista vazia; seleção por clique; não emitir valor repetido; teclado (abrir, setas, Home/End, Enter, Espaço, Esc, Tab); clique fora; busca com acento; Enter não envia formulário; abertura para cima (simular `getBoundingClientRect`).
- Testes existentes: abrir pelo label e clicar na `option`. Em `UnitSelector.test.ts`, trocar `.value` pelo texto do campo. **Testes que verificam que uma opção não existe devem abrir a lista primeiro**; senão passam com a lista fechada sem testar nada.
- `useTheme.test.ts`: a escolha vale só para o slug; trocar de slug relê; a chave antiga é ignorada; slug nulo não grava; dois usos do composable ficam sincronizados. Limpar storage e estado entre testes.

## Critério de pronto
1. `make typecheck`, `make test-web` e `make build` passam. Há registro de timeouts antigos no vitest em `docs/decisoes/0001-filiais-e-equipe.md:286`: informar qualquer falha com a saída e rodar o arquivo isolado; não presumir que é antiga.
2. `git status --short` mostra só os arquivos da tabela.
3. Conferir na tela, em largura de celular e desktop, nos modos claro e escuro:
   - `/corte-fino`: seta afastada da borda, lista no padrão do design e sem corte;
   - `/painel`: seletor de unidade;
   - Configurações: UF com rolagem e lista acima da barra Salvar perto do rodapé;
   - Comissão: seletor em meia coluna;
   - formatos pílula, arredondado e quadrado: campo, lista e opções acompanham. Não salvar mudanças de aparência sem o ok do desenvolvedor; simular `data-button-shape` no navegador.
4. Tema: com `linkcut.visitorMode=light` (chave antiga), `/corte-fino` abre escura, igual ao painel. Clicar em "Claro" muda só aquela barbearia e continua após recarregar; outra barbearia/unidade segue o próprio tema.
5. O que não puder ser conferido deve ser informado como não conferido.

## Depois da verificação
Quem orquestra atualiza `references/base-ds.md` da skill com o padrão do `SelectField` e marca B1, B2, I1-I5 e o bug de tema como feitos aqui. Não faz parte da edição do Cursor. Se ficar versionado, avisar no resumo de commit.

## Prompt para o Cursor
```text
Execute exatamente o plano em docs/planos/design-system/02-rodada-1.md. Não saia dos arquivos listados, não altere valor de token existente nem API pública de componente fora do plano. Não faça commit nem push. Rode os comandos do critério de pronto e pare ao terminar.
```

## Resultado (2026-11-30)
- Feitos no código: B1, B2, I1-I5, modo por barbearia (Parte B) e texto do interruptor (Parte C). M1 e M3 continuam em aberto.
- Automático: typecheck ok; 90 arquivos e 471 testes ok; build ok. Escopo: 12 arquivos previstos.
- Navegador: página pública conferida (tema e formatos antes dos 5 ajustes da revisão; seta e cores do modo claro repetidas depois). Componentes reais testados em página simulada: UF, barra z-30, meia coluna e interruptor (375px, escuro, pílula).
- **Pendente:** telas reais do painel, Configurações e Comissão (login pede código), Safari e celular físico.
