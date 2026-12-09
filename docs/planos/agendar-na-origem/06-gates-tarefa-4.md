# 0009 T4 — gates (rotina 09/12 13:45)
Regressão completa sobre a `main` em `a69ea35` (T1-T3 já mergeadas), pelo `linkcut-verificador`. Backend com
`APP_LOCALE=pt_BR APP_FALLBACK_LOCALE=pt_BR` e `APP_KEY` gerado no shell (nuvem sem `.env`).

| Gate | Resultado | Evidência |
|---|---|---|
| G1 estilo | ✅ | `vendor/bin/pint --test`: passed |
| G2 testes backend | ✅ | `php artisan test`: 493 testes (31 passed + 462 com warning), 2457 asserções, 0 falhas; `ArchitectureTest` (2) e `QueryBudgetTest` (9) verdes |
| G3 front | ✅ | `npm run typecheck` 0 erros; `npx vitest run` 92 arquivos, 498/498; `VITE_API_URL=/api npm run build` ok (853 módulos) |
| G4 dependências | n.a. | sem dependência nova |
| G5 ACs | ✅ 3/3 (`07-revisao-tarefa-4.md`) | AC1 (esta tabela), AC2 (`09-relatorio.md` e roteiro no `00-status.md`), AC3 (registros) |
| G6 i18n/segurança | n.a. | sem código |
| G7 performance | n.a. | sem código (T1 mediu: sem N+1; índice em `staff_moves` é pergunta ao dono) |
| G8 navegador | n.a. | nuvem; roteiro de smoke no `00-status.md` para o dono |
| G9 escopo | ✅ | só docs (`git diff --stat` só em `docs/`) |
| G10 revisão independente | ✅ | `linkcut-revisor` (sonnet): APROVADA COM RESSALVAS, 4 MENOR (M1-M4 corrigidos nos registros) |

Warnings: os 462 são `file_get_contents(backend/.env)` do dotenv sem `.env` na nuvem (causa já registrada em 08/12 e em
`alucinacoes.md`, 09/12); não são falha.
