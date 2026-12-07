# Comanda (módulo 7) — status

- **Status:** spec aprovada (2026-12-07); ADR 0004 Aceito; D1 a D9 resolvidas pelo dono ("Aceito todas")
- **Spec:** `02-spec.md` (47 ACs: AC1 a AC17 e AC43 a AC47 na F1, AC18 a AC34 na F2, AC35 a AC42 na F3). Concorrência: `01-concorrencia.md`. Análises: `05-atam.md`, `06-cbam.md`. Mapa do código: `00-mapa-codigo.md`.
- **Decisão no repo:** 0012 "Comanda" (rascunho em `04-decisao-rascunho.md`, Status Decidido; a cópia para `docs/decisoes/0012-comanda.md` é do orquestrador). ADR 0001 está em `docs/adr/0001-monolito-modular-e-fronteiras.md` (a "Base" do rascunho cita o nome sem a extensão certa).
- **Executor:** `linkcut-implementador`
- **Tarefas:** `03-tarefas.md`, 15 tarefas, 12,5 dias, todas ⏳.
  - F1 (5 tarefas, 4 dias): T1 migrations e models; T2 `Finance` aceita `tab_id`; T3 domínio `Sales`; T4 `Orchestrator/Tab` + paridade; T5 LGPD, concorrência, desempenho, docs.
  - F2 (5 tarefas, 4,5 dias; fecha o MVP): T6 venda avulsa e itens; T7 pagamentos, API, permissões; T8 front base e lista; T9 tela da comanda; T10 entrada pela agenda e fechamento.
  - F3 (5 tarefas, 4 dias; depois do MVP): T11 `Sales` cortesia/desconto/valor/gorjeta; T12 `Orchestrator/Tab` conta completa; T13 período fechado (D8); T14 front; T15 fechamento.
- **MVP:** F1 + F2 = 10 tarefas, 8,5 dias (o CBAM estimou 6,5; a diferença é a separação de front e back e das tarefas de paridade e fechamento).
- **Dependências:** cadeia T1 → (T2, T3) → T4 → T5 → T6 → T7 → T8 → T9 → T10 → T11 → T12 → (T13) → T14 → T15. Antes de T6: conferência em produção do dono (soma e contagem do histórico de um tenant antes e depois da F1, diferença 0). Paridade (T4) é a porta: divergência = parar e levar ao dono, não ajustar o teste.
- **Dependências externas:** nenhuma de outro módulo em andamento. A T9 precisa de uma API de produtos do painel (a conferir; `Catalog` só tem `ListActiveProducts` consumido pela página pública). A T10 confere a elegibilidade de `MarkBookingRequestCompleted`. `BaseSheet` (agenda-em-grade T1) não é usado; a comanda é página.

## Decisões abertas (padrão provisório na spec, seção 7)
| Dn | Pergunta | Padrão provisório |
|---|---|---|
| D10 | Barbeiro da equipe abre venda avulsa e vende produto? | A: não; só dona e barbeiro individual. Afeta T7 |
| D11 | Pagamento maior que o total | A: aceita (conferir é do caixa). Afeta T7 e T9 |
| D12 | Registrar pagamento em comanda fechada | A: não; a dona reabre. Afeta T7 e T9 |

D9 (consumo do profissional) fica fora do MVP e é decidida no módulo 9.

## Pendências
- Itens que o ADR deixou sem conferir linha a linha: `ReopenCommissionPeriod.php:23`, `CommissionController.php:88` (T2 confere).
- Decisão 0012 ainda não copiada para `docs/decisoes/` nem indexada em `docs/decisoes/README.md` (orquestrador).

## Próximo passo
Orquestrador copia o rascunho para `docs/decisoes/0012-comanda.md`, registra D10 a D12 como perguntas ao dono (a rotina segue o padrão provisório se não houver resposta) e despacha a T1 (prompt `05-cursor-tarefa-1.md` sob pedido).
