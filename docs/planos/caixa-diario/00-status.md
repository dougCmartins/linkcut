# Caixa diário (módulo 8) — status

- **Status:** decidido, 0/12 tarefas. Projetado e aprovado pela rotina em 2026-12-25 (13:45), revisável pelo dono. Fase A pronta para executar; Fase B bloqueada.
- **Spec:** `02-spec.md` (49 ACs: AC1 a AC35 e AC47 a AC49 na Fase A; AC36 a AC46 na Fase B). Design system: `02b-design-system.md` (nenhum componente novo). Mapa: `00-mapa-codigo.md`. Concorrência: `01-concorrencia.md`. Rascunho de ADR: `07-adr-rascunho.md`.
- **Decisão no repo:** `docs/decisoes/0015-caixa-diario.md`.
- **Tarefas:** `03-tarefas.md`. Fase A: T1 a T9, 7,5 dias. Fase B: T10 a T12, 2 dias.
- **Tarefas revisadas pelo Fable:** _ainda não_. Obrigatório antes da T1.
- **Executor:** `linkcut-implementador` (opus nas de complexidade alta: T1, T3, T4, T7, T10).

## Bloqueios
- Fase B: resposta do dono à P1 (o dinheiro entra no caixa no registro do pagamento ou no fechamento da comanda) e a 0012 T7b; a T12 também espera a 0012 T9. Resposta do dono: _ainda não registrada_.

## Para a revisão do Fable conferir
Achados da quebra em tarefas, sem alteração na spec (detalhe no fim de `03-tarefas.md`):
- A coluna nova também exige editar `backend/src/Domain/Sales/Data/TabData.php:73-80`, que a spec não lista.
- O teste existente é `components/ui/BaseSheet.test.ts`; `PanelMoreSheet.test.ts:45-47` exige a lista exata do menu e muda com o item "Caixa".
- Não há AC de tela para remover movimento nem para a lista de vendas no detalhe; as tarefas trazem os testes, falta o AC.
- Seção 7 da spec, item "Hoje": redação confusa. Vale o `today` do store (de `cashier/current`).
- A decisão 0014 (menu, em execução com o dono) pode mudar onde o item "Caixa" entra: conferir antes da T6.

## Não verificado
- Ordem de travas e índice único com nulo em MySQL: a suíte roda em SQLite.

## Próximo passo
**Rotina:** `linkcut-projetista` em fable revisa o `03-tarefas.md` e anota a data aqui; depois a T1 (opus).
**Dono:** responder a P1 e ver as regras no painel ("Perguntas para o dono").
