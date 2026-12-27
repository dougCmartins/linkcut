# Caixa diário (módulo 8) — status

- **Status:** em andamento, 6/13 tarefas (T5 ✅ em 27/12, `f4eacef`; T1 ✅ em 25/12, `1a26899`; T2 ✅ em 26/12, `e001ccc`; T3 ✅ em 26/12, `2ddf4d6`; T3b ✅ em 26/12, `18f5a8e`; T4 ✅ em 26/12, `43dbde8`; nenhuma parada no meio). Projetado e aprovado pela rotina em 2026-12-25 (13:45), revisável pelo dono. Fase A pronta para executar; Fase B bloqueada.
- **Spec:** `02-spec.md` (49 ACs: AC1 a AC35 e AC47 a AC49 na Fase A; AC36 a AC46 na Fase B). Design system: `02b-design-system.md` (nenhum componente novo). Mapa: `00-mapa-codigo.md`. Concorrência: `01-concorrencia.md`. Rascunho de ADR: `07-adr-rascunho.md`.
- **Decisão no repo:** `docs/decisoes/0015-caixa-diario.md`. O passo P3 da decisão cobre T3 + T3b.
- **Tarefas:** `03-tarefas.md`. Fase A: T1 a T9 mais a T3b, 8 dias. Fase B: T10 a T12, 2 dias.
- Tarefas revisadas pelo Fable: 2026-12-25 (rotina 18:45). T1 reescrita para execução direta (colunas, assinaturas das Actions, quem trava, 13 testes); T3 quebrada em T3 (abrir e caixa atual) e T3b (movimentos), Fase A de 7,5 para 8 dias; ACs devolvidos ao texto literal da spec, `arquivo:linha` corrigidos e 4 testes acrescentados (transação na T3b e na T4, isolamento das Actions na T1, orçamento da lista de movimentos na T5). Escopo e spec sem alteração.
- **Executor:** `linkcut-implementador` (opus nas de complexidade alta: T1, T3b, T4, T7, T10).

## Bloqueios
- Fase B: resposta do dono à P1 (o dinheiro entra no caixa no registro do pagamento ou no fechamento da comanda) e a 0012 T7b; a T12 também espera a 0012 T9. Resposta do dono (26/12, chat): **A**, o dinheiro entra no caixa quando o pagamento é registrado; aplicada em 27/12 como ADR 0005 (`docs/adr/0005-caixa-dinheiro-entra-no-registro-do-pagamento.md`, `b906674`; o 0004 não foi editado). A Fase B segue esperando a 0012 T7b.

## Decidido pela revisão (revisável)
- Remover movimento de um caixa antigo já fechado, com outro aberto, dá 409 `CASH_SESSION_CLOSED` (o AC9 também dizia 404 para "outro caixa"; o 404 fica para inexistente ou de outra unidade). Revisão da T3b, M1.
- Toda Action de escrita do `Cashier` lê o caixa com trava ela mesma; nenhuma abre transação (quem abre é o `Orchestrator`). Detalhe em `03-tarefas.md`, "Fechado antes de começar".
- O item "Caixa" entra no menu "Mais" depois de "Despesas" (a 0014 pode mudar: conferir antes da T6).

- Os totais de `GET cashier/movements` trazem os 4 tipos do período inteiro e ignoram o filtro `kind` (leitura literal do AC17). Revisão da T4.
- Nos itens do histórico, `movements` vem `null`; só o detalhe traz a lista (`CashierSessionData`). Revisão da T4.

## Não verificado
- Fechar e reabrir: a espera real de trava entre duas conexões em MySQL (T4; a suíte roda em SQLite).
- Cursor forjado nas listas do caixa: 500, lido no código do Laravel pela revisão da T4, não executado; correção anotada na T5.
- `DELETE cashier/current/movements/{id}` com número maior que o inteiro do PHP: pode dar 500 em vez de 404 (mesmo padrão em `backend/src/Domain/Orchestrator/StaffSchedule/Routes/api.php:16`).
- Ordem de travas e índice único com nulo em MySQL: a suíte roda em SQLite.
- Coluna com sinal (`expected_in_cents`, `difference_in_cents`): SQLite não recusa negativo em coluna sem sinal; conferido por leitura no G10 da T1.
- `B/Finance/Actions/RestoreOneOffExpense.php`: se restaura a despesa apagada pela remoção de um movimento (achado 16 de `03-tarefas.md`).
- A spec não foi corrigida: o caminho errado do teste do `BaseSheet` no AC47 continua lá (achado 1); a T7 usa o caminho certo.

## Próximo passo
**Rotina:** T6 (front, 1 dia, fecha o disparo): base do caixa, menu, caixa atual e abertura. Conferir antes a posição do item "Caixa" no menu (nota acima sobre a 0014). Os 2 MENOR da revisão da T5 estão anotados na T9.
**Dono:** ver as regras no painel ("Perguntas para o dono"). G8 da T5: n.a. (só API). Smoke opcional: em Configurações, exportar os dados da barbearia e conferir a chave `cashier` no arquivo.
