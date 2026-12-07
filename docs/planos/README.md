# Painel do linkcut

Planos, tarefas e registros do projeto, versionados para a rotina diária executar. Conduzido pela skill
`linkcut-orquestrador` (`.claude/skills/`), com os subagentes `linkcut-*` (`.claude/agents/`).

- **Como o trabalho anda:** o dono decide no chat → o módulo ganha `docs/planos/<modulo>/` (spec e `03-tarefas.md`) e
  uma decisão `Decidido` em `docs/decisoes/` → a rotina diária executa até 1 tarefa por dia (2 se forem pequenas),
  roda os gates, faz merge na `main` e atualiza este painel. O módulo só fecha com todas as tarefas ✅.
- **O que a rotina não faz:** decidir pelo dono. Spec em rascunho e perguntas abertas esperam a resposta abaixo.
- **Material bruto de concorrência:** fica só no PC do dev (`~/Documentos/linkcut-plans/concorrencias/`, com cópia dos
  relatórios por módulo no Drive do dono); aqui estão o catálogo (`concorrencia/00-catalogo.md`, F01-F232), as lacunas
  (`concorrencia/01-lacunas.md`) e o agrupamento em módulos e ondas (`concorrencia/02-modulos.md`).

Atualizado: 2026-12-07 (rotina 13:45) · **Sem data-alvo** (decisão do dono de 07/12): a rotina roda **3 vezes por dia** (08:45, 13:45, 18:45)
e o painel mostra a previsão pelo ritmo real, com **margem de 30%**.
Backlog do foco: **~150 dias de tarefa** em 3 ondas (onda 1 ~71 · onda 2 ~41 · onda 3 ~38 + estudo de pagamento); as specs de 07/12 subiram os módulos 5 (2→9) e 6 (5→13).
Previsão inicial: com ~2 tarefas fechadas por dia útil, ~75 dias úteis + 30% ≈ **98 dias úteis (fim de abr/2027)**.
Gargalo real: specs e decisões do dono, que precisam ficar ao menos 2 módulos à frente da rotina.

**Foco:** fechar as lacunas da concorrência (`concorrencia/01-lacunas.md`: tem 17 · parcial 48 · falta 142 · fora 21 · fora? 4 de 232). Esforço = estimativa do orquestrador
(P 1-2, M 3-5, G 6-10 dias), confirmada na spec de cada módulo. A ordem segue dependência e valor, não uma data.

## Em andamento
- **0004 em execução:** T1 e T2 ✅ na `main` (07/12, `7e6ccba`, `c57daa9`); faltam T4 e T3 (1 dia). Fila da rotina depois: 0008 → 0009 → 0005 → 0006 → 0007.
- Ritmo real: 2 tarefas em 1 disparo (07/12, 1,5 dia de tarefa). Previsão do foco já decidido (0004-0009, ~26 dias de tarefa) mantida pelo ritmo de ~2 tarefas/dia útil + 30%; histórico ainda curto (1 disparo com execução).

## Perguntas para o dono
Abertas (07/12), cada uma com padrão provisório; nada para a rotina antes da tarefa indicada.

| Desde | Item | Pergunta | Bloqueia |
|---|---|---|---|
| 07/12 | Agenda AC30b | cliente que descadastrou e-mails não recebe e-mail nem push quando a dona agenda pelo painel? (padrão: não recebe) | T3 da 0011 |
| 07/12 | Comanda D10 | barbeiro da equipe abre venda avulsa e vende produto? (padrão: não, só nas comandas dos próprios atendimentos) | T7 da 0012 |
| 07/12 | Comanda D11 | aceitar pagamento maior que o total? (padrão: sim, o caixa confere) | T7/T9 da 0012 |
| 07/12 | Comanda D12 | registrar pagamento em comanda fechada? (padrão: não, a dona reabre) | T7/T9 da 0012 |

## Backlog do foco
| # | Módulo | Cobre | Valor | Esforço | Depende de | Status | Pasta / decisão |
|---|---|---|---|---|---|---|---|
| 0 | Privacidade da agenda do barbeiro | P2 | crítico: privacidade (LGPD) | 2,5 | — | em execução, T1 e T2 ✅ (faltam T4, T3) | `privacidade-agenda-barbeiro/` · 0004 |
| 1 | Transferência e empréstimo de barbeiro | — | alto: fecha filiais e equipe | 4 | — | ✅ aplicado, na `main` desde 07/12 | 0003 |
| 2 | Bloqueios e disponibilidade | F05 F49 F55 | médio | 6,5 | — | decidido, 8 tarefas | `bloqueios-e-disponibilidade/` · 0005 |
| 3 | Serviço exclusivo de barbeiro | F27 (F25, F26 descartados) | alto: "Corte VIP com Fulano" | 3,5 | — | decidido, 5 tarefas | `preco-e-tempo-por-profissional/` · 0006 |
| 4 | Agenda em grade | F01 F04 F06 F07 F10 F12 | alto: tela do dia da barbearia | 9 | 0004, 0005 | decidido, 11 tarefas | `agenda-em-grade/` · 0007 |
| 5 | Conta e acesso | F13 F65 F123 F169 F231 | médio: trocar senha, trocar o dono, lixeira | 11 (11 tarefas) | — | decidido, 11 tarefas | `conta-e-acesso/` · 0010 |
| 6 | Agenda: criar pelo painel, recorrente, encaixe e exceções | F08 F09 F59 F60 F61 F124 | alto: hoje a dona não cria agendamento | 13 (17 tarefas, 3 cortes) | 0004, 0005; só a tela na grade espera a 0007 | decidido, 17 tarefas | `agenda-recorrente-e-encaixe/` · 0011 |
| 7 | Comanda | F36 F37 F41 F64 F80 F81 F84-F89 F95 F98 | alto; domínio novo `Sales` (ADR 0004 aceito) | 12,5 (15 tarefas; MVP F1+F2 = 8,5) | 0007 | decidido, 15 tarefas | `comanda/` · 0012 |
| 8 | Caixa diário | F38-F40 F42 F43 F69 F79 F83 F161 | alto | M 5 | 7 | ideia · onda 1 | — |
| 9 | Pagamento de comissão | F31 F32 F34 F66 F68 F70-F72 F77 F91 | alto: recibo, "pago", vale, salário, caixinha | G 7 | 7, 8 | ideia · onda 1 | — |
| 10 | Produtos e estoque | F135-F144 | médio | G 6 | 7 | ideia · onda 1 | — |
| 11 | Financeiro | F92 F93 F96 F97 | médio | M 5 | 7, 8 | ideia · onda 2 | — |
| 12 | Relatórios gerenciais | F146-F148 F154-F160 F162 F163 | médio | G 8 | 7, 8, 10 | ideia · onda 2 | — |
| 13 | CRM: ficha e clientes | F45 F102-F108 F149-F153 | médio; módulo pago do roadmap | G 7 | — | ideia · onda 2 | — |
| 14 | Mensagens e campanhas | F50 F51 F53 F54 F125-F130 F133 F134 | médio | G 6 | 13 | ideia · onda 2 | — |
| 15 | Equipe: recepção, perfis, rodízio e fila | F11 F15 F17 F19-F21 F62 F170 | médio: barbearia de ordem de chegada | G 8 | 0004, 0008 | ideia · onda 2 | — |
| 16 | Pacotes de serviços | F67 F122 F198-F205 | alto; pago na barbearia, cobrança atrás de uma porta | G 7 | 7, 11 | ideia · onda 2 | — |
| 17 | Clube de assinatura | F73-F76 F78 F145 F172-F197 F206 | alto; estrutural; fatura manual, cobrança atrás de uma porta | G 10 | 7, 9, 16 | ideia · onda 3 | — |
| 18 | Clube multi-unidades | F219-F223 | médio | M 4 | 17 | ideia · onda 3 | — |
| 19 | Fidelidade | F210-F218 | médio | M 5 | 7 | ideia · onda 3 | — |
| 20 | Vitrine e catálogo | F63 F109-F113 F115 F118 F164-F167 F171 F207 F224 F229 | médio | G 7 | — | ideia · onda 3 | — |
| 21 | App do profissional | F119-F121 | baixo | P 2 | 0008 | ideia · onda 3 | — |
| 22 | Importação de dados | F57 | médio: trazer barbearia de outro sistema | M 5 | 13 | ideia · onda 3 | — |
| 23 | Integrações | F227 F228 | baixo | M 5 | — | ideia · onda 3 | — |
| 24 | Estudo: cobrança online (Mercado Pago) | F179 F186 F192 F194 F208 (+ parte online de F173 F184 F193 F199) | alto: assinatura e pacote no cartão/Pix | M 3 (estudo + ADR) | 16, 17 | ideia · antes de cobrar online | — |

Detalhe de cada módulo (o que cobre e por quê) em `concorrencia/02-modulos.md`. A rotina não executa `ideia`: cada módulo
vira spec (rascunho → perguntas → aprovada) com o dono, na ordem acima, até 3 por vez.

## Fora do foco
| Item | Motivo |
|---|---|
| Billing (roadmap 12), Bilíngue (13), Painel admin (14) | não vêm da concorrência; decisão do dono de 2026-12-05 |
| Módulo fiscal (F58), zerar financeiro (F44), app nativo (F22) | baixo valor agora |
| Pagamento online avulso e conta digital (F56 F90 F94 F99-F101 F114 F209 F225; a cobrança de clube e pacote foi para o estudo, item 24), SMS e WhatsApp oficial (F52 F131 F132 F226) | fora do produto por decisão do dono |
| Preço e tempo por profissional (F25, F26) | descartados pelo dono em 05/12 |
| Trava fiscal da comanda (F82), app de loja com marca própria (F117), planos do linkcut (F230) | dependem de fiscal, app nativo e billing, já fora do foco |

## Riscos
- **Segurança (07/12):** barbeiro desativado talvez continue entrando: sem checagem de `staff.active` no login nem no middleware `tenant` (spec conta-e-acesso, D5; não verificado em produção).
- **Comissão (07/12):** `CompleteAppointment.php:39-85` conclui atendimento dentro de período de comissão já fechado; só a reabertura confere (`ReopenAppointment.php:42`). Comanda D8.
- **Privacidade (além da 0004):** push de cancelamento vai a todos os aparelhos da unidade com o nome do cliente (`CancelClientAppointment.php:66-77`); `FindStaffByUser` usa `withoutTenantScope()->first()`, arriscado com empréstimo (0003).
- Comanda e caixa é domínio novo: passa por `arquiteto-software` antes da rodada 1.
- 0001 está `Aplicado` desde 02/12 (execução 8: P4 fechado pela 0002 e a nota LGPD feita).
