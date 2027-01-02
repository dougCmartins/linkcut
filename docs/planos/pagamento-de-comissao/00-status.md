# Pagamento de comissão (módulo 9) — status

- **Status:** projetado, **0/26 tarefas**. Spec aprovada e decisão `Decidido` no repositório: **pronto para a rotina executar a partir da T1**. Projetado pela rotina em 2027-01-02 (13:46), **revisável pelo dono** (delegação de 2026-12-18).
- **Spec:** `02-spec.md` (51 ACs, regras R1 a R17, decisões D1 a D31). Design system: `02b-design-system.md` (**0 bloqueantes**, 7 importantes, 7 menores; nenhum componente novo). Mapa: `00-mapa-codigo.md` (com a "Reconferência de 2027-01-02"). Concorrência: `01-concorrencia.md`. **Nenhum ADR novo:** cabe nos 0001, 0004 e 0005.
- **Decisão no repo:** `docs/decisoes/0016-pagamento-de-comissao.md`. O passo `P<n>` é a tarefa `T<n>`; os passos P1 a P26 **não** se confundem com a pergunta P1 do dono.
- **Tarefas:** `03-tarefas.md`, 26 tarefas. Fase A: T1 a T14 (backend T1-T8, front T9-T13, fechamento T14). Fase B: T15 a T21. Fase C: T22 a T26. **Todas são P (≤ ½ dia), menos a T18, que é M** — então a rotina pode encadear duas por disparo em quase toda a fila.
- **Tarefas revisadas pelo Fable: ainda não.** Pela regra do Modo Rotina (item 2c), **antes de começar a T1** o `linkcut-projetista` em `fable` revisa e melhora o `03-tarefas.md` contra a spec e o código, e anota a linha aqui com a data. Conta como parte da tarefa, não como tarefa.
- **Executor:** `linkcut-implementador`; **`opus`** nas de complexidade alta (T1 a T8, T15 a T18, T22, T24) e `sonnet` nas de complexidade média ou baixa (T9 a T14, T19 a T21, T23, T25, T26).

## Bloqueios
- **Nenhum.** A Fase A não espera nada: nem o dono, nem outro módulo, nem a 0012 ou a 0015.
- A única pergunta aberta é a **P1 do dono** (repasse da taxa da bandeira do cartão, módulo 11) e ela **não bloqueia nenhuma fase**: a Fase A, a B e a C não dependem da resposta.

## Errata da spec, achada ao quebrar em tarefas (E1 a E4 de `03-tarefas.md`)
A spec **não foi editada**; o `03-tarefas.md` é a fonte para executar nestes quatro pontos:
1. **E1 — total negativo antes de "valores mudaram".** Na ordem da seção 4 da spec a recusa de total negativo nunca apareceria (o total esperado é sempre ≥ 0) e o **AC34 falharia**. A conferência do negativo passa a vir antes da de `COMMISSION_PAYOUT_STALE`.
2. **E2 — ordem das travas.** A seção 4 da spec trava o caixa e os vales **antes** das comissões, o que contraria a R17, o AC38 e o AC48. As comissões passam a ser travadas primeiro, por uma Action nova `LockPayableCommissionEntries`.
3. **E3 — `PresentCommissionReport.php:69-85`** monta o `Data` à mão e precisa passar `paid_at`; a spec não lista esse arquivo entre os a editar.
4. **E4 — front junto com o backend** nas T18 e T24: um campo novo obrigatório na API quebraria a tela já entregue, então o envio do front muda na mesma tarefa.

## O que a rotina decidiu sozinha (revisável pelo dono)
As 31 decisões estão na seção 9 da spec. As que mais mudam o produto:
- O pagamento é **independente do fechamento de período** (D3): pagar não exige fechar, e `closing_id` continua não sendo pagamento.
- Paga **todas as comissões não pagas do profissional no período**, sem escolher linha a linha (D4); sem pagamento parcial.
- **Só a dona** paga, desfaz e lança avulsos; o barbeiro vê os próprios recibos com `see_own_commission`; **nenhuma permissão nova de equipe** (D6).
- **Desfazer** mantém o recibo marcado como desfeito e apaga as linhas (D8); comanda com comissão paga **não reabre** antes disso (D9, F79).
- Pagamento de comissão **não é despesa** e não entra no resultado do mês (D10).
- Vale do caixa é descontado **inteiro e uma vez só** (D11, D12); total negativo é recusado, sem saldo devedor.
- **Fora do MVP:** salário fixo (F34), caixinha e gorjeta (F91), comissão de produto (F71, depende do módulo 10, que não existe), auxiliar (F66) e o "líquido" da taxa da bandeira (F72).

## Smoke para o dono
Ainda **não há nada para ver**: nenhuma linha de código foi escrita neste módulo. O roteiro de smoke nasce com a primeira tarefa de tela (T9 a T13, Fase A). Não há navegador na nuvem.

## Não verificado
- **Nada foi executado neste projeto:** nenhum teste, nenhuma contagem de consultas, nada em navegador nem em MySQL. Os tetos de consulta da spec e das tarefas são **calculados pelo desenho, não medidos** — a T1 manda medir o número atual antes de editar e parar se o medido não bater.
- As mutações "o teste cai se removida" foram deduzidas do desenho; só se confirmam na execução. Em `test_paying_twice_leaves_one_payout` (T5) nenhuma mutação isolada derruba o teste, porque há três guardas — a tarefa diz isso.
- Se existe **exclusão física de profissional** (uma FK em cascata apagaria comissões já pagas) e quantos **vales reais** já existem em produção: todos aparecerão como pendentes no primeiro pagamento da Fase B.
- O estouro das 4 abas em 375 px é estimativa da auditoria de DS, não medição em navegador.
- Boa parte dos `arquivo:linha` das tarefas vem da spec, do mapa e da auditoria, não de leitura direta de quem escreveu as tarefas.
