# G7 Performance - tarefa 2 (agenda em grade)

| Medida | Base | Agora | Veredito |
|---|---|---|---|
| QueryBudgetTest + PublicBooking + ListStaffDaySchedules (phpunit) | n.a. | 86 testes, 361 asserções, OK | Passa |
| Consultas de ListStaffBlockRangesForDate (caminho público) | 1 consulta em staff_time_blocks | 1 consulta (leitura do diff) | Sem mudança |
| Custo por bloco na rota pública | cálculo inline | StaffBlockDayRange::of, estático, sem consulta, mesma lógica e ordem de checagens | Sem mudança |
| ListStaffDaySchedules (lote) | n.a. (novo) | 3 consultas (horas semanais, exceções, bloqueios) com whereIn, qualquer nº de barbeiros; sem relação em loop | Sem N+1 |
| Uso da lote em rota | n.a. | nenhum chamador em src fora do teste | Sem impacto ainda; medir ao ligar à grade |
| k6 `loadtest/public.js` p95 (base 21 ms; horários livres 15 ms) | 21 ms / 15 ms | pendente | n.a. sem stack/docker |
| Lighthouse celular (base >= 93, CLS ~ 0) | >= 93 / ~0 | pendente | n.a. sem stack; tarefa não toca front |

## Notas
- Extração é refatoração pura: mesma consulta única, mesmo filtro de bloqueios; a rota pública (StaffSlotCheck) não ganha nem perde consultas.
- Lote: bloqueios únicos filtrados por janela do dia (superset) + semanais; o restante é em memória. Falta um teste com orçamento fixo (3 consultas com N barbeiros) se ainda não existir; QueryBudgetTest não cobre o lote porque não há endpoint.
- Ao ligar a lote a um endpoint, incluí-lo no QueryBudgetTest (endpoint sem budget = achado).

## Comandos para o dono (stack de pé)
- `docker run --rm --network host -v $PWD/loadtest:/k6 grafana/k6 run /k6/public.js`
- `npx --yes lighthouse@12 http://localhost:<porta>/<pagina-publica> --preset=perf --form-factor=mobile --quiet --chrome-flags="--headless" --output=json --output-path=docs/planos/agenda-em-grade/lh-publica.json`

## G1-G2 e evidência do AC-T2e (orquestrador, 21/12)
- G1 `vendor/bin/pint --test`: passed. G2 `phpunit` completo: **OK, 837 testes, 4208 asserções** (verificador, ArchitectureTest e QueryBudgetTest sem edição).
- AC-T2e, `PublicBooking` **antes** da extração (implementador, no HEAD limpo): OK, 54 testes, 252 asserções (igual ao registro da 0011 T13: 54 testes, suíte 809 verde na `main`).
- AC-T2e, `PublicBooking` **depois**: OK, 54 testes, 252 asserções (implementador) e de novo no G7 (`--filter 'QueryBudget|PublicBooking|ListStaffDaySchedules'`: 86 testes, 361 asserções, OK). Nenhum teste existente foi editado (`git status`: só arquivos novos de teste).
