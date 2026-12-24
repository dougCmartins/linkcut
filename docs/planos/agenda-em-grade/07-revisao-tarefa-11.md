# Revisão independente: 0007 T11 (acabamento: 375 px, contraste e acessibilidade)

Data: 24/12. Revisor: G5/G6/G10, sem participação na implementação. Base: `03-tarefas.md:358-380` (T11), `02-spec.md:96,107-110`, `02b-design-system.md`, M1 de `07-revisao-tarefa-10.md:32`, `CLAUDE.md`.
Escopo: diff não commitado dos 6 arquivos, lido inteiro. Saídas recebidas: G3 verde (typecheck 0; Vitest 129 arquivos, 1000 testes; build 0). Medições no Chromium com API falsa, feitas pelo executor depois da última edição do código (arquivos às 16:51:14, saídas "after" a partir de 16:51:51).
O revisor leu scripts, saídas e 7 capturas. Não executou testes, scripts nem mutações.

## Veredito: **APROVADA**

5 ACs provados e M1 da T10 fechado. Condições para fechar a tarefa:
1. Levar ao dono o contraste de `danger` no tema claro (P1), como manda `03-tarefas.md:366`.
2. Copiar a tabela de contraste para `06-gates-tarefa-11.md` (exigência do AC18; o arquivo ainda não existe) e anexar as capturas de 375 px à PR (exigência do AC28; hoje só estão no scratchpad).

## ACs

| AC | Evidência | O que prova | |
|---|---|---|---|
| AC28 | `ac28-after.txt:1-4,9-12`; capturas `ac28-375x812-*`, `ac28-375x667-*`; `AgendaGrid.test.ts:198` | Com rolagem de 150 px e 200 px, o eixo segue em x=16 e o cabeçalho em y=214. Colunas de 140 px, células de 44 px, evento mais baixo de 44 px. `scrollWidth` da página = 375 em todas as posições. | ✅ |
| AC18 | `contrast-after.txt:2-13`; `agendaStatusStyle.test.ts:8,16,25,33`; `AgendaGrid.test.ts:228,302` | Todo texto de status, intervalo, coluna fechada e eixo passa de 4,5:1 nas 12 combinações (menor valor: 5,18). Antes, cancelado, intervalo e fechado reprovavam em ocean light (4,37) e forest light (4,48). | ✅ |
| AC31 | `focus-after.txt:1-20`; `AgendaGrid.test.ts:313,330,344,382,395` | Um só ponto de tabulação; setas, Home e End deixam o item visível, fora do menu flutuante. VoiceOver e TalkBack: não verificado. | ✅ |
| AC30 | `focus-after.txt:21-30`; `BaseSheet.test.ts:13-167`; `AgendaActionSheet.test.ts:276,292` | Foco entra na folha, Tab fica preso, Esc fecha e devolve o foco à célula ou ao evento. Depois de cancelar, o foco vai ao link do WhatsApp. | ✅ |
| AC29 | Busca do revisor em `Agenda*.vue` e `BaseSheet.vue`; G3 recebido | Nenhum texto solto; o aviso novo usa chaves já existentes (`AgendaActionSheet.vue:114-117`). | ✅ |

**Total: 5 ✅ / 0 ❌.**

**M1 da T10: fechado.** O pedido de confirmação está em região viva fora do botão (`AgendaActionSheet.vue:234`), e o foco não se perde mais: antes caía no `BODY` (`focus-before.txt:28`), agora vai ao link (`focus-after.txt:28`).

## Contraste por combinação (menor valor, `contrast-after.txt`)

| Combinação | Confirmado | Aguardando | Concluído | Cancelado | Bloqueado | Intervalo | Fechado | Eixo |
|---|---|---|---|---|---|---|---|---|
| default dark | 10,68 | 10,68 | 10,34 | 6,91 | 13,96 | 13,96 | 13,96 | 6,91 |
| default light | 12,15 | 12,15 | 14,15 | 5,38 | 16,61 | 16,61 | 16,61 | 5,38 |
| classic dark | 10,73 | 10,73 | 8,91 | 6,69 | 12,23 | 12,23 | 12,23 | 6,69 |
| classic light | 11,02 | 11,02 | 11,92 | 5,62 | 13,91 | 13,91 | 13,91 | 5,62 |
| ocean dark | 9,86 | 9,86 | 9,39 | 6,66 | 12,91 | 12,91 | 12,91 | 6,66 |
| ocean light | 12,14 | 12,14 | 12,65 | 5,18 | 14,81 | 14,81 | 14,81 | 5,18 |
| forest dark | 9,64 | 9,64 | 9,30 | 7,25 | 12,89 | 12,89 | 12,89 | 7,25 |
| forest light | 11,32 | 11,32 | 11,94 | 5,38 | 13,99 | 13,99 | 13,99 | 5,38 |
| wine dark | 11,22 | 11,22 | 10,68 | 6,98 | 14,25 | 14,25 | 14,25 | 6,98 |
| wine light | 11,29 | 11,29 | 12,55 | 5,77 | 14,61 | 14,61 | 14,61 | 5,77 |
| minimal dark | 9,04 | 9,04 | 10,39 | 6,76 | 14,20 | 14,20 | 14,20 | 6,76 |
| minimal light | 12,12 | 12,12 | 14,13 | 5,33 | 16,57 | 16,57 | 16,57 | 5,33 |

## Pontos decididos

**(a) `text-danger` e `text-accent` reprovam? Sim, os dois. Não é do AC18; é pendência de design system.**
- `text-danger` na folha: 4,04 a 4,37 nas seis paletas claras (`contrast-after.txt:16-63`). Atinge "Cancelar agendamento", "Recusar", "Desbloquear", os avisos de bloqueio e o erro do formulário. O modo escuro passa.
- `text-accent` em "Voltar ao painel": 4,42 só em classic dark (`contrast-after.txt:64-66`; `AgendaGridView.vue:238`).
- O AC18 trata das cores de status, e nenhum status usa esses tokens como cor de texto (`agendaStatusStyle.ts:18-32`). Os textos já existiam antes do diff, e a cor do botão vem do kit (`BaseButton.vue:37`).

**(b) O AC28 está provado com o menu flutuante na tela? Sim, no navegador.**
- O menu real do painel aparece em todas as capturas da grade. Na posição inicial ele cobre o fim da grade (grade até y=782, menu a partir de y=740).
- Rolando a página, a grade fica inteira acima do menu: 568 contra 740 em 375x812, e 467 contra 595 em 375x667, com cabeçalho e eixo visíveis (`ac28-after.txt:4,12`).
- Na folha, nenhum botão ou campo fica coberto (`ac28-after.txt:5-7,13-15`).
- Limite: a rolagem foi feita por script (`ac28.js:29`). Dedo, gesto de "voltar" na borda e área segura do iPhone ficam para o smoke.

**(c) Os testes novos falhariam sem a correção? Cinco dos seis, sim, por leitura do código anterior.**

| Teste | Sem a correção |
|---|---|
| `AgendaActionSheet.test.ts:256` | Falha: a região `agenda-sheet-prompt` não existia. |
| `AgendaActionSheet.test.ts:276` (2 casos) | Falha: o foco ficava no `BODY`. A conferência de "Cancelado" já passava antes. |
| `AgendaActionSheet.test.ts:292` | Passa. É uma proteção: falha se a correção roubar o foco de quem já o moveu. |
| `agendaStatusStyle.test.ts:25` | Falha: a classe era `bg-raised/60`. |
| `AgendaGrid.test.ts:302` | Falha: os rótulos eram `text-muted`. |
| `AgendaGrid.test.ts:313` | Falha: `scrollIntoView` não era chamado. O efeito real está em `focus-after.txt:11-20`. |

## Achados

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| M1 | MENOR | `frontend/src/Domain/Schedule/agendaStatusStyle.ts:30-31` | Intervalo e fechado seguem com `text-muted` no mapa, e a grade passou a escrever esses rótulos em `text-ink` por conta própria (`AgendaGrid.vue:257,292`). Não há falha visível hoje: na legenda a classe só pinta o quadradinho. Quem usar o mapa para texto volta a 4,37. | O mapa é a fonte única das cores (`agendaStatusStyle.ts:4`; AC18 manda ajustar nele). Trocar para `text-ink` nas duas linhas. |
| M2 | MENOR | `frontend/src/Domain/Schedule/AgendaGridView.vue:253,257,264` | Os avisos da página (erro de carga, conflito, recusa) usam `text-danger` sobre `bg-danger/10` e não foram medidos: o script só abre a grade sem erro. Cálculo do revisor pelos tokens: cerca de 3,5:1 em default light, pior que na folha. | Incluir esses três avisos na medição e na decisão P1. |
| M3 | MENOR | `frontend/src/Domain/Schedule/AgendaActionSheet.vue:122-130` | A devolução do foco também vale para confirmar pedido, recusa da API e erro ao bloquear ou desbloquear, mas só o cancelamento com sucesso tem teste. | Um caso com a API recusando: foco no diálogo e mensagem em `role="alert"` (`CLAUDE.md`, regra 4). |
| M4 | MENOR | `frontend/src/components/ui/AgendaGrid.test.ts:317,327` | O `scrollIntoView` falso é removido na última linha do teste; se uma conferência falhar antes, ele vaza para os testes seguintes. | Remover em `afterEach`. |

CRITICAL 0 · IMPORTANTE 0 · MENOR 4. Nenhum bloqueia.

## Pendência para o dono

**P1. Contraste de `danger` no claro e de `accent` em classic dark.** O conserto é em `core.css:92` (`--danger: #d0453d`) e `core.css:137` (`--accent: #e0473a`), proibidos nesta tarefa. Escurecer o `danger` do modo claro resolve a folha e os avisos, mas muda todas as telas que usam o token: 64 arquivos `.vue` citam `text-danger`. Recomendação: tarefa própria de design system, com nova medição nas 12 combinações.

## Conferências

- **Script de contraste:** pinta as camadas de fundo reais, testa o evento sobre `surface` e sobre `raised` e guarda o pior valor. As capturas confirmam a troca de tema. Não mede o brilho do `hover`.
- **Fronteiras e "Não tocar":** só os 6 arquivos permitidos; `core.css` e backend intactos; `AgendaGrid.vue` continua sem conhecer agendamento.
- **Cor de cancelado:** agora tem o mesmo fundo do horário livre; distingue-se pela borda, pelo texto riscado e pelo rótulo.
- **Fora do escopo:** o botão "Fechar" tem 40 px (`BaseSheet.vue:118`), abaixo dos 44 px de alvo de toque recomendados; já era assim.
- **Segredo, throttle, cache, N+1, migração, tenant:** n.a. (só frontend, sem chamada nova à API).

## Roteiro de smoke (G8) para o dono

No celular, em `/painel/agenda`, com um atendimento confirmado, um pendente e um bloqueio semanal.

1. Role a grade com o dedo nos dois sentidos: horas e nomes ficam fixos, a página não anda para o lado e o gesto na borda não volta de tela.
2. Role a página até o fim: a última linha da grade fica acima do menu flutuante.
3. Cancele um atendimento em dois toques: aparece "Cancelado" e "Avisar no WhatsApp", sem nada coberto.
4. Abra um horário livre e toque num campo: o teclado não cobre "Salvar".
5. Com VoiceOver ou TalkBack, repita o passo 3: devem ser lidos "Toque de novo para confirmar" e "Cancelado".
6. No tema claro, com uma paleta verde: os status se distinguem e "Intervalo" e "Sem horário de trabalho neste dia" são legíveis. Olhe também o vermelho de "Cancelar agendamento" (P1).
7. No computador: Tab entra na grade uma vez, as setas andam sem o item sumir sob o menu, Enter abre a folha e Esc volta ao mesmo lugar.
8. Siga o restante do roteiro em `03-tarefas.md:370-379`.
