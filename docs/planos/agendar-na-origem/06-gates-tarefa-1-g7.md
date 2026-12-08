# G7 Performance - tarefa 0009 T1

| Medida | Base | Agora | Veredito |
|---|---|---|---|
| `QueryBudgetTest` via `php artisan test` | n.d. | 9 testes com "warning" (38 asserções), 0 falhas; aviso `file_get_contents(` truncado na saída do artisan, causa não apurada | ⚠️ |
| `phpunit --filter=returning_barbers` direto (`vendor/bin/phpunit`) | n.d. | OK, 1 teste, 4 asserções, sem warning | ✅ |
| N+1 na disponibilidade com 1 x 3 barbeiros que voltam | igualdade de queries | teste exige `forOne === forThree` (QueryBudgetTest.php:134-163), passa | ✅ (ver ressalva) |
| Índice em `staff_moves` (`from_staff_id`, `to_staff_id`, `status`, `ends_on`) | n.d. | só `[organization_id,status]` e `[user_id,status]` (2026_11_26_100000_create_staff_moves_table.php:30-31); FKs via `foreignId()->constrained()` (:19-20) | ⚠️ |
| k6 `loadtest/public.js` p95 | 21 ms (docs/performance.md:103) | n.a., stack fora (127.0.0.1:8000 e localhost:80 sem resposta; k6 ausente, só docker) | n.a. |
| k6 horários livres p95 | 15 ms (docs/performance.md:104) | n.a., stack fora | n.a. |

## Leitura do teste novo (QueryBudgetTest.php:134-163)
- Mede a coisa certa só em parte. Cria barbeiros `active=false` com empréstimo ativo, mede a disponibilidade com 1 e depois 3, e compara as contagens.
- Os empréstimos terminam em 2027-12-31 (:147), além da janela de reserva. Por isso `lentOut($day)` não devolve ninguém (ends_on < dia nunca é verdadeiro) e o teste só prova que a busca de "quem voltou" não cresce com o número de empréstimos.
- Ele não cobre o caminho em que o barbeiro volta dentro da janela (cálculo por dia em ShowAvailability.php:60-81). O comentário em :154 admite isso. Falta um budget para esse caminho (ou um teste de que o custo por dia não cresce com barbeiros de volta).
- Há uma chamada de aquecimento antes de medir (:155), o que é correto.

## Consultas novas
- `ListLoanReturnDates.php:27-40`: 1 query para N barbeiros. Há uma subconsulta escalar correlacionada por linha (`loan_ends_on`, :33-37, `latest('id')->limit(1)`), mais um `EXISTS` do `lentOut`. Ela roda só sobre `whereIn(staff.id)` com `active=false`, ou seja, poucas linhas. O custo é por linha da `staff`, não por requisição. Aceitável nessa escala. Sem N+1 de PHP: o `filter/mapWithKeys` não consulta o banco.
- `Staff.php:45-56` (`scopeBookableOn`): dois `NOT EXISTS` correlacionados por linha de `staff`, sobre `to_staff_id` e `from_staff_id`, filtrando `kind`, `status` e `ends_on`. Continua 1 query.
- `Staff.php:65-72` (`scopeLentOut`): um `EXISTS` correlacionado por `from_staff_id`.
- `ListActiveStaffForServices.php:21-27`: `OR` entre `active` e `lentOut`, ainda 1 query mais a cobertura de serviços.
- Índices: nenhum índice em `from_staff_id` ou `to_staff_id` nas migrations. Em SQLite e PostgreSQL a FK não cria índice sozinha. Em MySQL/InnoDB cria. O driver de produção não foi verificado (não abri .env). O teste usa SQLite em memória (phpunit.xml:26-27), então nenhum plano de execução foi medido. Com a `staff_moves` pequena por unidade o risco é baixo, mas é lacuna: sugestão ao dono de índice `(from_staff_id, status, kind)` e `(to_staff_id, status, kind)` se a tabela crescer. Não editei nada.

## Observação
- ShowAvailability.php:60-81 consulta por dia e por barbeiro (`listBusySlots`, `listBlocks`). Isso já existia (o diff novo só adiciona `listLoanReturnDates` uma vez, :57) e não foi avaliado como regressão.

## Comando para o dono (carga)
Com a stack local de pé: `docker run --rm --network host -v $PWD/loadtest:/k6 grafana/k6 run /k6/public.js` e comparar p95 com 21 ms e 15 ms.

## Veredito G7: ⚠️
Sem N+1 provado no lookup novo, com query count estável. Pendências: k6 não rodou (stack fora), ausência de índice em `from_staff_id`/`to_staff_id`, e budget que não cobre o retorno dentro da janela. O aviso do artisan precisa de causa: o phpunit direto passa limpo.
