# Gates — 0012 T5 (LGPD, concorrência, desempenho e docs) e B-0029 — 25/12, 08:45

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `vendor/bin/pint --test` | ✅ | exit 0 |
| G2 | `vendor/bin/phpunit`, 3 partes em paralelo, 131 arquivos | ✅ | 960 testes, 4997 asserções, 0 falhas, 0 pulados; inclui `ArchitectureTest` |
| G3, G4 | — | n.a. | só backend, sem dependência nova |
| G5 | revisão | ✅ | AC6, AC14, AC16, ACN3 e B-0029 (`07-revisao-tarefa-5.md`) |
| G6 | revisão | ✅ | exclusão de conta e de barbearia com teste; o UPDATE do `SealTab` filtra por tenant |
| G7 | `QueryBudgetTest` | ✅ com ressalva | `CloseTab` com 1 serviço e 19 produtos: 15 de 15, sem folga. k6 e Lighthouse n.a. (nada público tocado) |
| G8 | — | n.a. | sem tela |
| G9 | `git status --short` | ✅ | arquivos da tarefa, mais a migration do B-0029 e o teste dela, pedidos pelo orquestrador |
| G10 | `linkcut-revisor` | ✅ | APROVADA na 1ª rodada (0 crítico, 0 importante, 6 menores) |

## Consultas
| Medida | Antes | Depois |
|---|---|---|
| `CloseTab`, 1 serviço + 19 produtos | 19 | 15 |
| "Concluir" pela rota, 1 serviço | 30 | 26 |
| "Concluir" pela rota, 3 serviços | 46 | 42 |

**O teto de 15 só vale com 1 serviço.** O percentual de comissão custa até 2 consultas por serviço (`Finance/Actions/CalculateCommission.php:57-58`). Medido com 20 itens e regra geral: 2 serviços 17, 3 serviços 19, 5 serviços 23. O arquivo é do `Finance`, fora da T5.

A T4 registrou 28 para o "Concluir" de 1 serviço; aqui a medida "antes" deu 30. A diferença não foi investigada.

## Não verificado
- **MySQL:** a trava e a migration só rodaram em SQLite. O teste do AC6 prova que a trava é pedida, não que duas conexões esperam uma pela outra.
- **Janela do deploy (M5):** uma conta excluída entre a migration e a troca do código ainda deixa o nome na comanda. Depois de publicar, conferir se sobrou alguma.

## Menores que ficam
- M3: `AnonymizeTabClients.php:21` filtra sem índice próprio e pode varrer `tabs` no MySQL (mesmo padrão da receita).
- M4: `SealTab` não recusa comanda já fechada; hoje só o `CloseTab` chama, e ele confere antes.
- M6 resolvido: `docs/privacidade.md` cita as comandas nas exclusões.
