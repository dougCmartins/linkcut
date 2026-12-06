# Painel do linkcut

Planos, tarefas e registros do projeto, versionados para a rotina diária executar. Conduzido pela skill
`linkcut-orquestrador` (`.claude/skills/`), com os subagentes `linkcut-*` (`.claude/agents/`).

- **Como o trabalho anda:** o dono decide no chat → o módulo ganha `docs/planos/<modulo>/` (spec e `03-tarefas.md`) e
  uma decisão `Decidido` em `docs/decisoes/` → a rotina diária executa até 1 tarefa por dia (2 se forem pequenas),
  roda os gates, faz merge na `main` e atualiza este painel. O módulo só fecha com todas as tarefas ✅.
- **O que a rotina não faz:** decidir pelo dono. Spec em rascunho e perguntas abertas esperam a resposta abaixo.
- **Material bruto de concorrência:** fica só no PC do dev (`~/Documentos/linkcut-plans/concorrencias/`); aqui está o
  catálogo (`concorrencia/00-catalogo.md`) e as lacunas (`concorrencia/01-lacunas.md`).

Atualizado: 2026-12-06 · Meta: **2027-03-31** (flexível, decisão do dono) · Dias úteis de 07/12 a 31/03: 83 (sem feriados)
Backlog do foco: **55 dias** · cabe, com folga para revisão e correções

**Foco:** fechar as lacunas da concorrência (`concorrencias/01-lacunas.md`). Esforço = estimativa do orquestrador
(P 1-2, M 3-5, G 6-10 dias), confirmada na spec de cada módulo. A ordem segue dependência e valor, não uma data.

## Em andamento
- Nada em execução. **0003 aplicada e integrada com a `main` na branch `claude/rotina-linkcut` (06/12); o merge na `main` espera o dono (push recusado pelo ambiente).** 3 specs em rascunho e a correção 0 esperam decisões do dono; nada executável sem resposta.

## Perguntas para o dono
| Desde | Item | Pergunta | Bloqueia |
|---|---|---|---|
| 2026-12-05 | 0 | P2: barbeiro vê só a própria agenda e a dona libera a unidade por `see_unit_agenda`? | correção de privacidade |
| 2026-12-05 | 2, 4 | P3: o barbeiro pode bloquear a própria agenda (contraria 0002:34)? | bloqueios e agenda em grade |
| 2026-12-05 | 3 | Preço D1: qual preço o cliente vê ao escolher "qualquer barbeiro"? | preço por profissional |
| 2026-12-05 | 3 | Preço D2: a página pública mostra o preço por barbeiro? | preço por profissional |
| 2026-12-06 | 1 | Fazer o merge de `claude/rotina-linkcut` na `main` (ou da PR #72): o push da `main` pela rotina foi recusado pelo ambiente | 0003 em produção |
| 2026-12-02 | 0001 | O barbeiro pode alterar a página e os horários da barbearia (`/api/settings/*`), os produtos, as avaliações em destaque e as despesas? Hoje a API deixa (0001, execução 8) | trava das telas da dona |
| 2026-11-30 | 1 | 0003, pergunta 2: durante um empréstimo, a origem oferece o barbeiro para datas depois da volta? | não bloqueia |

## Backlog do foco
| # | Módulo | Cobre | Valor | Esforço | Depende de | Status | Pasta |
|---|---|---|---|---|---|---|---|
| 0 | **Correção: barbeiro vê só a própria agenda** | 0002:62,155; `ListBookingRequests.php:24-29`, `ShowTodayAgenda.php:21-25` sem filtro | crítico: privacidade (LGPD) | P 1 | — | achado, [DECIDIR P2] | — |
| 1 | Transferência e empréstimo de barbeiro | docs/decisoes/0003 | alto: fecha filiais e equipe | M 4 | — | ✅ aplicado · falta o merge na `main` (branch `claude/rotina-linkcut`) | docs/decisoes/0003 |
| 2 | Bloqueios e disponibilidade | F05 F49 F55 | médio | P 2 | P3 | spec rascunho | bloqueios-e-disponibilidade/ |
| 3 | Preço e tempo por profissional | F25 F26 F27 | alto: muda o agendamento público | M 4 | — | spec rascunho | preco-e-tempo-por-profissional/ |
| 4 | Agenda em grade | F01 F04 F06 F07 F10 F12 | alto: tela do dia da barbearia | G 8 | 0, 2 | spec rascunho | agenda-em-grade/ |
| 5 | Comanda e caixa | F37-F43 | alto; domínio novo (ATAM/CBAM/ADR) | G 9 | 3 | ideia | — |
| 6 | Pagamento de comissão | F31 F32 F34 F36 | médio: recibo, "pago", gorjeta, salário | M 4 | 5 | ideia | — |
| 7 | Agendamento recorrente | F08 F09 | médio | M 4 | 4 | ideia | — |
| 8 | Equipe: recepção, rodízio e fila | F11 F15 F17 F19 F20 F21 | médio: barbearia de ordem de chegada | G 7 | 4 | ideia | — |
| 9 | CRM: ficha, retorno e campanhas | F45 F51 F53 F54 | médio; módulo pago do roadmap | G 7 | — | ideia | — |
| 10 | Importação de dados | F57 | médio: trazer barbearia de outro sistema | M 5 | — | ideia | — |

## Fora do foco
| Item | Motivo |
|---|---|
| Billing (roadmap 12), Bilíngue (13), Painel admin (14) | não vêm da concorrência; decisão do dono de 2026-12-05 |
| Módulo fiscal (F58), zerar financeiro (F44), app nativo (F22) | baixo valor agora |
| Pagamento online (F56), créditos WhatsApp (F52) | fora do produto por decisão do dono |

## Riscos
- **Privacidade:** a API do painel (`/schedule/requests`, `/schedule/today`) devolve ao barbeiro os agendamentos de todos da unidade; `see_unit_agenda` não tem efeito; nenhum teste cobre (explorador, 2026-12-05).
- **P3:** a decisão 0002:34 diz que o barbeiro não bloqueia a própria agenda; a spec de bloqueios propõe o contrário. As specs de bloqueios e de agenda dependem da resposta.
- Comanda e caixa é domínio novo: passa por `arquiteto-software` antes da rodada 1.
- 0001 está `Aplicado` desde 02/12 (execução 8: P4 fechado pela 0002 e a nota LGPD feita).
