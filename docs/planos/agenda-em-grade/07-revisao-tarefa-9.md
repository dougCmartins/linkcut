# Revisão independente: 0007 T9 (`AgendaActionSheet`: bloquear e desbloquear)

Data: 23/12. Revisor: G5/G6/G10, sem participação na implementação. Base: `03-tarefas.md:315-336` (T9), R11 (`03-tarefas.md:49`), `02-spec.md:98-103,142-145`, `CLAUDE.md`, base do linkcut e fronteiras do `arquiteto-software`.
Escopo lido inteiro (não commitado): os 7 arquivos da tarefa. Apoio: `agendaGrid.store.ts`, `organization.store.ts`, `useQueryOverlay.ts`, `BaseSheet.vue`, `AgendaGrid.vue`, `AgendaEvent.vue`, `staffSchedule.api.ts`, `router.ts`, `ManageStaffSchedule.php`, `CreateStaffTimeBlockData.php`.
Testes não executados pelo revisor. Saídas recebidas: typecheck exit 0; Vitest 841/841 (123 arquivos); build ok; `npm audit --omit=dev` com 0. G1, G2, G7 n.a.; G8 não executado (roteiro abaixo).

## Veredito: **APROVADA** (mantido no Ciclo 1, ver a seção própria)

Sem CRITICAL nem IMPORTANTE. Seis MENORES, que não bloqueiam. O M1 merece a decisão do dono.

## ACs

`Sheet` = `AgendaActionSheet.test.ts`, `View` = `AgendaGridView.test.ts`, `Target` = `agendaSheetTarget.test.ts`, em `frontend/src/Domain/Schedule/__tests__/`. Linhas da primeira passada; as atuais estão no Ciclo 1.

| AC | Teste (caso) | O que prova | |
|---|---|---|---|
| AC20 | Sheet :57, :68, :86; View `blocks the tapped time on the day of the grid and shows the block` (:374) | Início tocado e fim +30 min; corpo completo do `POST`, no dia da grade (24/12, não hoje); fim igual ou anterior mostra erro sem chamada; a grade recarrega o mesmo dia e mostra o bloqueio. | ✅ |
| AC21 | Sheet :99, :113; View `unblocks a tapped block` (:412) | Intervalo na folha, `DELETE` no caminho certo, bloqueio some da grade; aviso semanal só no semanal. | ✅ |
| AC22 | View `barber $name...` (:462-466), 3 casos | Com `role = barber`: sem a chave e na coluna do colega, horário e bloqueio não abrem nada e a URL não muda; com a chave na própria coluna, os dois abrem. | ✅ |
| AC24 | View :430-433 (`OWNER_REQUIRED`, `STAFF_FORBIDDEN`), :447 (desbloquear) | Folha aberta com o texto do erro em `role="alert"`; grade igual; no bloquear, sem nova leitura. | ✅ |
| AC-T9a | View `warns how many bookings the new block covers` (:400); ausência com zero em :374 | `role="status"` com a quantidade, no texto de `team.agenda.blocks.conflict`. | ✅ |
| AC-T9b | Sheet :113, caso `multi-day` | Aviso de vários dias só quando `multiDay`. | ✅ |
| AC-T9c | Target :28, :38, :49, :59; View :374 e :412 (URL), :495 (voltar), :510 (abre pela URL), :522 (sai da URL) | Leitura e escrita do valor; coluna sem permissão e bloqueio inexistente não resolvem; voltar fecha e fica na agenda. | ✅ |
| AC-T9d | Sheet :126-129, dois casos | Botão desabilitado durante o envio; dois toques, uma chamada. | ✅ |
| AC-T9e | Sheet :144 | `max-h-[70dvh]` e `overflow-y-auto` no contêiner dentro do slot. | ✅ |

**Total: 9 ✅ / 0 ❌.**

## Achados

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| M1 | MENOR (decisão do dono) | `AgendaGridView.vue:190`, `agendaSheetTarget.ts:19-23` | A URL da folha não tem o dia, e a tela sempre abre em hoje. Quem recarrega com a folha de amanhã 09:00 aberta passa a ver a folha de **hoje** 09:00, e "Salvar" bloqueia hoje. O dia aparece escrito na folha (`AgendaActionSheet.vue:88`). | O AC-T9c e a R11 são cumpridos ao pé da letra. Sugestão: pôr o dia na URL, ou fechar a folha de bloquear ao recarregar. Vale decidir antes da T10, que usa o mesmo formato. |
| M2 | MENOR | `agendaSheetTarget.ts:39` | `bloquear.<staffId>.<HHmm>` só confere `canBlock`. Pelo "avançar" do navegador ou por URL antiga, a folha abre sobre horário já ocupado, intervalo ou fora do expediente, e permite um segundo bloqueio igual. | "Valor que não bate com a grade carregada fecha a folha" (R11). O AC literal só pede `can_block`; por isso é menor. |
| M3 | MENOR | `AgendaActionSheet.vue:52-53` | Se a pessoa fecha a folha durante o envio e a API recusa, o erro fica no componente já desmontado: ninguém vê. O sucesso é tratado (`done` roda mesmo com a folha fechada). | Erro sempre visível (`02-spec.md:145`). Ex.: não fechar durante o envio, ou mostrar o erro na tela. |
| M4 | MENOR | `AgendaGridView.vue:141-143,165-172` | (a) Se a pessoa fecha a folha durante o envio e troca de dia, o aviso de conflito se perde quando o novo dia carrega, ou aparece sobre o outro dia sem dizer a qual se refere. (b) Se a unidade ativa passa de nula para conhecida durante o envio, `done` é ignorado e a folha reabre após a carga, como se não tivesse salvo. | Aviso ligado ao dia do bloqueio (AC-T9a); em (b), nulo para a primeira unidade não é troca, como já faz o `watch` em :179. Janela muito curta nos dois. |
| M5 | MENOR | `frontend/src/router.ts:248`, acionado por `AgendaGridView.vue:129` | Toda mudança de query rola a página ao topo; abrir e fechar a folha pode fazer a tela pular. A rolagem interna da grade não é afetada. Comportamento anterior à tarefa. | Conferir no G8; se incomodar, manter a posição quando só a query muda. |
| M6 | MENOR | `AgendaActionSheet.vue:40` | Com início ou fim vazio a mensagem é "Informe o dia, o início e o fim." (`pt-BR.ts:1321`), mas a folha não tem campo de dia. Sem teste desse caso. | Texto próprio em `agendaGrid.sheet.*`, sem citar o dia. |

Abertos na primeira passada: CRITICAL 0 · IMPORTANTE 0 · MENOR 6. Situação atual no Ciclo 1.

## Conferências

- **Troca de unidade:** a folha fecha e o valor sai da URL (`AgendaGridView.vue:177-182`). View :535 usa a mesma coluna nas duas unidades, então falharia sem esse fechamento. Resposta de ação da unidade anterior não mexe na nova (:141).
- **Troca de dia e recarga:** outro dia fecha a folha e apaga o aviso (:165-172). A folha some durante o esqueleto (:152). Ao voltar para a aba, a recarga mantém a folha e o que foi digitado (`:key` é o valor da URL); se o bloqueio sumiu, ela fecha (:160). O fechamento por troca de dia e a recarga com a folha aberta não têm teste próprio.
- **Isolamento por tenant:** sem leitura nova. O backend confere dona, ou barbeiro com a chave na própria ficha (`ManageStaffSchedule.php:154-174`); `can_block` só decide o que a tela oferece.
- **i18n:** nenhum texto solto nos arquivos da tarefa. `bloquear` e `desbloquear` são valores de URL definidos na R11.
- **Fronteiras:** `Schedule` usa `createStaffBlock` e `deleteStaffBlock` de `Team` no front, como a tarefa manda (`03-tarefas.md:331`). Nenhum arquivo de "Não tocar" alterado.
- **Segredo, throttle, cache, N+1, migração:** nenhum segredo; o resto n.a. (só frontend).

## Ciclo 1 (23/12): correções de M1 e M6

**Veredito: APROVADA.** M1 e M6 resolvidos; nenhum AC quebrado, por leitura. Um MENOR novo (M7, documentação).
Escopo: só as correções e o efeito delas nos ACs. O revisor não rodou os testes e não recebeu saídas de gates desta rodada: os 841/841 acima são anteriores às correções. Falta anexar typecheck, Vitest e build novos.

| # | Situação | Conferência |
|---|---|---|
| M1 | Resolvido (R18) | O valor leva o dia da grade (`AgendaGridView.vue:133`, `agendaSheetTarget.ts:18,22`), e dia diferente do da grade não resolve (`agendaSheetTarget.ts:42`): a folha não abre e o valor sai da URL (`AgendaGridView.vue:164-166`). Testes: Target :74 e View :535, que falhariam sem a comparação do dia. O formato antigo, sem dia, também é descartado (Target :43). `desbloquear` segue sem dia, sem risco: o id identifica o bloqueio. |
| M6 | Resolvido | Texto próprio "Informe o início e o fim." (`AgendaActionSheet.vue:40`, `pt-BR.ts:1008`). Teste Sheet :99, com início e com fim vazios, sem chamada. O texto da tela da equipe não mudou (`pt-BR.ts:1322`). |

ACs após as correções (linhas atuais):

| AC | Teste | |
|---|---|---|
| AC20 | Sheet :57, :68, :86; View :374 (dia 24/12 na URL, no corpo e na recarga) | ✅ |
| AC21 | Sheet :112, :126; View :412 | ✅ |
| AC22 | View :462-466 | ✅ |
| AC24 | View :430-433, :447 | ✅ |
| AC-T9a | View :400, :374 | ✅ |
| AC-T9b | Sheet :126 | ✅ |
| AC-T9c, com a R18 no modo bloquear | Target :28, :38, :59, :69; View :374, :412, :495, :510, :522, :535 | ✅ |
| AC-T9d | Sheet :139 | ✅ |
| AC-T9e | Sheet :157 | ✅ |

**Total: 9 ✅ / 0 ❌.** O AC-T9c é avaliado com a R18, não com o formato literal do texto.

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| M7 | MENOR | `03-tarefas.md:49,325,386` | A R11, o AC-T9c e o contrato para a 0011 T16 ainda dizem `bloquear.<staffId>.<HHmm>`, formato que o código agora descarta. A R18 não está escrita em `docs/`. | Registrar a R18 (revisável) em `03-tarefas.md` e em `docs/planos/_registros/decisoes.md`, como a R16 e a R17, e atualizar o contrato da T16 antes de ela começar. |

M2 a M5 seguem abertos, fora do escopo destas correções. O M2 ficou mais estreito: só vale para horário do mesmo dia da grade (`agendaSheetTarget.ts:42`).

Abertos: CRITICAL 0 · IMPORTANTE 0 · MENOR 5 (M2, M3, M4, M5, M7).

## Roteiro de smoke (G8) para o dono

No celular ou em 375 px, com dois barbeiros e um atendimento confirmado no dia. Passos 3 e 8 ajustados no Ciclo 1.

1. Como dona, toque em 14:00 livre: a folha abre com 14:00 e 14:30. Salve: o bloqueio aparece na coluna.
2. Vá para o próximo dia e bloqueie um horário: ele aparece nesse dia, não em hoje.
3. Ponha o fim antes do início e salve: aparece o erro e nada é criado. Apague o fim e salve: aparece "Informe o início e o fim."
4. Toque num horário livre logo antes de um atendimento e estenda o fim por cima dele: depois de salvar, aparece o aviso com a quantidade de agendamentos.
5. Toque num bloqueio e em "Desbloquear": ele some.
6. Toque num bloqueio semanal e num de vários dias (criados na tela da equipe): cada um mostra seu aviso. Feche sem desbloquear.
7. Com a folha aberta, use o "voltar" do celular: só a folha fecha.
8. Recarregue com a folha de um horário livre de hoje aberta: ela reabre. Repita em amanhã: a tela volta em hoje, sem folha, e o `folha=` sai do endereço.
9. Toque em "Observação": o teclado não pode impedir o acesso ao botão "Salvar".
10. Role a página e abra e feche a folha: veja se a tela pula (M5).
11. Como barbeiro sem a permissão de bloquear, toque num horário livre e num bloqueio: nada abre.
12. Ligue `manage_own_blocks` para ele na equipe e recarregue: ele bloqueia e desbloqueia só a própria coluna.
13. Com duas unidades, bloqueie um horário e troque de unidade: o bloqueio da primeira não aparece na segunda.
