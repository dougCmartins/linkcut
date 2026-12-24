# G7 Performance - tarefa 1 (preco-e-tempo-por-profissional)

| Medida | Base | Agora | Veredito |
|---|---|---|---|
| QueryBudgetTest (12 testes) | verde | OK (12 tests, 52 assertions), saida do phpunit | ok |
| Orcamento de reserva publica (QueryBudgetTest.php:110) | <= 24 consultas | passa, mas o teste (l.92-111) nao envia staff_id; o numero exato nao foi medido | ramo com staff_id sem budget |
| Disponibilidade (QueryBudgetTest.php:175-204) | igual para 1 e 3 | passa, sem staff_id na URL | ramo com staff_id sem budget |
| Consultas extras de StaffServiceCoverage::filter | - | 1 SELECT em staff_services por chamada (StaffServiceCoverage.php:25-27), sem N+1 (uma chamada, whereIn); 0 se serviceIds vazio (l.19) | ok (leitura de codigo, nao medido) |
| k6 public.js p95 pagina | 21 ms | n.a. | n.a. |
| k6 public.js p95 horarios livres | 15 ms | n.a. | n.a. |

## Ramo com staff_id (leitura de codigo)
- RequestBooking.php:140 chama filter([staff_id], serviceIds): +1 consulta. O ramo sem staff_id (l.150) passa por ListActiveStaffForServices.php:29, que tambem chama filter, entao o custo de cobertura e o mesmo.
- ShowAvailability.php:49 troca listActiveStaff (que ja chama filter) por filter direto: sem consulta a mais por esse trecho.
- Nenhuma relacao acessada em loop no trecho (filter usa um get com whereIn).

## Lacuna
Nenhum teste do QueryBudgetTest passa staff_id em booking-requests nem em availability (grep "staff_id" so acha QueryBudgetTest.php:186, que e de staff_moves). Sugestao: um teste que compare consultas com staff_id para 1 e 5 barbeiros.

## k6: n.a.
- `docker ps`: "failed to connect to the docker API at unix:///var/run/docker.sock ... no such file or directory" (so o cliente existe, sem daemon).
- `which k6`: sem retorno (k6 nao instalado).
- Sem banco sqlite em backend/database e sem stack com 200 tenants (perf-0..199, loadtest/public.js:6,29); nao inventei numero.
- public.js nao usa staff_id (grep sem resultado), entao nao exercitaria o ramo alterado de qualquer forma.

Comando para o dono, na raiz com a stack em 127.0.0.1:8081 e a base de carga semeada:
`docker run --rm --network host -v $PWD/loadtest:/k6 grafana/k6 run /k6/public.js`
Comparar p95 pagina com 21 ms e horarios com 15 ms.
