# G7 Performance, tarefa 0010 T9 (lista de candidatos da troca de dono)

| Medida | Base | Agora | Veredito |
|---|---|---|---|
| QueryBudgetTest (`vendor/bin/phpunit --filter=QueryBudget`, backend/) | n.a. | 12 testes, 52 asserções, OK | ✅ |
| Queries do `GET /api/organization/ownership-transfer`, 1 candidato | n.a. (endpoint novo) | 5 | ✅ |
| Idem, 5 candidatos | n.a. | 5 (constante) | ✅ |
| N+1 no recorte | n.a. | `ListOwnershipCandidates.php:20-39`: uma query com join (nome da unidade via join, `groupBy`); `ShowOwnershipTransfer.php:43` chama uma vez, sem loop com relação | ✅ |
| k6 `loadtest/public.js` | p95 21 ms / 15 ms | n.a.: rota autenticada, não pública | n.a. |
| Lighthouse | >= 93, CLS ~ 0 | n.a.: sem página pública tocada | n.a. |

Caso novo: `QueryBudgetTest.php:157-173` cria 1 candidato (`:163`), mede, adiciona 4 (`:164-166`), mede com 5 (`:169`) e exige `assertJsonCount(1|5, 'candidates')` e `assertSame($forOne, $forFive)` (`:172`).

Nota: `php artisan test --filter=QueryBudget` (sem .env) termina com 12 avisos ("file_get_contents(...)") e nenhuma execução real; o mesmo filtro com `vendor/bin/phpunit` passa. O 5 vem de uma cópia do caso (fora do repositório, com um `fwrite` do contador), pois o teste real não imprime o número. O dono confirma com `docker compose exec backend php artisan test --filter=QueryBudgetTest`.
