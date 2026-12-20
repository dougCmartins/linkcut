# G7 performance - 0011 T13

| Medida | Base | Agora | Veredito |
|---|---|---|---|
| QueryBudgetTest (phpunit) | n.d. | 17 testes, 79 asserções, OK | OK |
| test_availability_query_count_with_overrides | n.a. (novo) | contagem igual com 0, 1, 5 overrides e 3 barbeiros com overrides (assertSame) | OK, constante |
| Teto do pedido público (booking-requests) | <= 24 | <= 25 (+1 leitura de staff_hour_overrides em StaffSlotCheck::forDay) | Justificável, ver nota |
| k6 loadtest/public.js, p95 página | 21 ms | n.a. | n.a. |
| k6 loadtest/public.js, p95 horários livres | 15 ms | n.a. | n.a. |
| Lighthouse | n.a. | n.a. (a tarefa só toca backend) | n.a. |

Notas
- O teste de overrides usa o relógio congelado pelo ScheduleFixtures (travelTo 2026-10-19), então as datas 2026-10-20..25 caem de fato na janela de 7 dias. Não é vácuo.
- O teste prova que o custo não cresce com o número de overrides nem de profissionais com overrides (uma leitura por consulta, não por profissional/dia). Isso cobre disponibilidade. Não mede o valor absoluto da consulta nova.
- Teto 24 para 25: +1 consulta é a leitura de overrides no caminho do booking, comentada no teste com o arquivo de origem. Justificável. Ressalva: o teste usa `<=`, então não revela a contagem real. O teto só subiu de fato se o booking agora usa 25, e esta rodada não imprimiu o número. Se a contagem real for 24, o teto de 25 deixa 1 consulta de folga que esconderia uma regressão. Sugestão ao dono: rodar uma vez com o teto em 24 para ver se falha.
- Escopo: o teto é de um profissional por pedido; "uma leitura por profissional" em StaffSlotCheck vale para o pedido com um profissional elegível. Pedido que verifique vários profissionais não está coberto pelo teste de booking.
- k6: binário `k6` ausente no host; docker existe, mas não há stack respondendo em 127.0.0.1:8000 (HTTP 000). Nada foi medido, nenhum número estimado.
  Comando pendente (stack local de pé, na raiz do repositório): `docker run --rm --network host -v $PWD/loadtest:/k6 grafana/k6 run /k6/public.js`. Comparar p95 com 21 ms (página) e 15 ms (horários) e falhas com 0.
