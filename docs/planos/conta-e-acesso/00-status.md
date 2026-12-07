# Conta e acesso — status

Status: rascunho (2026-12-07). Spec: `02-spec.md`. Concorrência: `01-concorrencia.md`. Mapa do código: `00-mapa-codigo.md`.

Escopo: F13, F65, F123/F169, F231. F124 está no módulo `agenda-recorrente-e-encaixe`.

## Decisões abertas (spec seção 7; recomendação entre parênteses)

| Dn | Pergunta | Recomendação |
|---|---|---|
| D1 | Onde mora telefone/aniversário da ficha | A: em `staff` (por unidade) |
| D2 | Telefone e aniversário obrigatórios? | A: opcionais |
| D3 | Quem edita a ficha | A: só a dona |
| D4 | Remover com atendimentos futuros | A: recusa com a lista (como 0003) |
| D5 | Removido ainda entra no painel? | A: não (revoga sessões, recusa login); sem fato que decida contra C |
| D6 | Trocar senha encerra outras sessões | A: sim, como o cliente |
| D7 | 2FA na troca de senha | A: só a senha atual |
| D8 | Política da nova senha | A: 8 a 72, como o cliente (conferir o cadastro da dona) |
| D9 | Troca de dono: na hora ou com aceite | B: com aceite do novo dono |
| D10 | O que vira a dona antiga | A: barbeiro com ficha ativa |
| D11 | Quem pode ser o novo dono | A: só barbeiro já da equipe |
| D12 | Botão Remover + aba Removidos vs toggle | A: botão + aba |
| D13 | Textos que o cliente vê | A: termos "dono da conta" e "Removidos"; dono do produto confirma |

## Próximo passo

1. O desenvolvedor responde D1 a D13 (D1, D4, D5, D9, D10 mexem em migration/regra; as demais são rápidas).
2. Spec passa a `aprovada`.
3. Gerar `03-tarefas.md` (T1 a T9, esboço na seção 8 da spec), `04-decisao-rascunho.md` e os prompts `05-cursor-tarefa-<n>.md`.

Itens a conferir na execução (não verificados): consulta de atendimentos futuros reaproveitável de `MoveStaff.php` (T5); onde checar `STAFF_INACTIVE` sem violar o `ArchitectureTest` (T5); permissões da ficha da dona antiga (T8); política de senha do cadastro da dona (D8); campo de data no DS (T4).
