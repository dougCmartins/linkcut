# 0004 · Privacidade da agenda do barbeiro — relatório final

- **Fechado em:** 2026-12-07 (rotina 18:45) · **Status:** Aplicado · **Executor:** linkcut-implementador (rotina)
- **O que o produto ganhou:** o barbeiro da equipe vê só os próprios pedidos e a própria agenda de hoje; a dona libera a
  unidade toda pela chave `see_unit_agenda` (só leitura); o barbeiro só aceita/recusa os pedidos dele (colega: 403
  `BOOKING_FORBIDDEN`, sem dados do cliente; outra unidade/barbearia: 404). A dona continua vendo e agindo em tudo.

| Tarefa | Commit | Testes | Revisão |
|---|---|---|---|
| T1 Escopo de leitura no `Schedule` | `ad23053` (merge `7e6ccba`) | `AgendaScopeTest` (5) | `07-revisao-tarefa-1.md` (1 ciclo) |
| T2 `Orchestrator/StaffAgenda` nas duas rotas | `c57daa9` | `StaffAgendaTest` (10) | `07-revisao-tarefa-2.md` (1 ciclo) |
| T4 Aceitar/recusar só os próprios | `d3a9b65` (merge `9ab7933`) | `BookingOwnershipTest` (8) | `07-revisao-tarefa-4.md` (1 ciclo) |
| T3 Chave e isolamento ponta a ponta | `f5e7a6e` | `StaffAgendaTest` (+2) | `07-revisao-tarefa-3.md` |

- **ACs:** AC1-AC22 provados por teste (detalhe nos pareceres 07). Suíte final: 412 testes, 0 falhas; `ArchitectureTest` e `QueryBudgetTest` verdes.
- **Performance:** consultas constantes; dona 3 e barbeiro 7 nas listas (`08-performance-tarefa-2.md`); +1/+2 por aceitar/recusar.
- **Pendente com o dono:** smoke G8 no navegador (roteiro no `00-status.md`).
- **Fora do MVP (anotado):** esconder Aceitar/Recusar nos cartões de colega e tratar o 403 na tela; refatorar `CompleteAppointment` para usar `AssertCanActOnBooking`.
- **Achados menores sem bloqueio:** estilo AAA com `foreach` em `BookingOwnershipTest.php:167-204`; checagem de tenant em `AssertCanActOnBooking.php:39` sem teste isolado (defesa em profundidade).
