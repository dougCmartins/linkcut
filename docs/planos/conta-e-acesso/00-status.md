# Conta e acesso — status

Status: spec aprovada (2026-12-07). Spec: `02-spec.md`. Tarefas: `03-tarefas.md`. Decisão: `04-decisao-rascunho.md` (0010). Concorrência: `01-concorrencia.md`. Mapa do código: `00-mapa-codigo.md`.

Escopo: F13, F65, F123/F169, F231. F124 está no módulo `agenda-recorrente-e-encaixe`.

## Decisões (aceitas pelo dono em 2026-12-07, registro em `docs/planos/_registros/decisoes.md`)

D1 `phone`/`birthday` em `staff` · D2 opcionais · D3 só a dona edita · D4 remover com futuros é recusado com a lista · D5 removido perde o acesso · D6 trocar senha encerra as outras sessões · D7 só a senha atual · D8 senha de 8 a 72 · D9 troca de dono em dois passos (7 dias) · D10 dona antiga vira barbeiro ativo · D11 novo dono é barbeiro da equipe · D12 botão "Remover" + aba "Removidos" · D13 termos "dono da conta" e "Removidos".

## Tarefas (cada uma até 1 dia; ordem e dependências em `03-tarefas.md`)

| Tarefa | Entrega | Estado |
|---|---|---|
| T1 | Removido/desativado perde o acesso (segurança) | ⏳ |
| T2 | Lixeira: `removed_at`, backfill, remover/restaurar | ⏳ |
| T3 | Lixeira: recusa com futuros, `STAFF_ACTIVE_ELSEWHERE` | ⏳ |
| T4 | Lixeira: tela | ⏳ |
| T5 | Trocar a própria senha: backend | ⏳ |
| T6 | Trocar a própria senha: tela | ⏳ |
| T7 | Ficha: telefone e aniversário, backend | ⏳ |
| T8 | Ficha: tela | ⏳ |
| T9 | Dono da conta: pedido/consulta/cancelamento | ⏳ |
| T10 | Dono da conta: aceitar e recusar | ⏳ |
| T11 | Dono da conta: tela e fechamento | ⏳ |

## Próximo passo

Executar a T1 (correção de segurança: removido perde o acesso). Em seguida T2; depois T3, T4 e as frentes T5-T6 e T9-T10 conforme a rotina. Prompts `05-cursor-tarefa-<n>.md` só se o orquestrador pedir.

Itens a conferir na execução: consulta de atendimentos futuros reaproveitável de `MoveStaff.php` (T3); onde checar `STAFF_INACTIVE` sem violar o `ArchitectureTest` (T1; se não couber, parar e perguntar); permissões da ficha da dona antiga (T10); regra de senha do cadastro da dona (T5); campo de data no DS (T8).
