# Gates — 0007 T6 (`AgendaGrid`, estrutura) · 2714625

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `vendor/bin/pint --test` | n.a. | Só frontend. |
| G2 | `php artisan test` | n.a. | Só frontend. |
| G3 | `npm run typecheck && npx vitest run && npm run build` | ✅ | Verificador: typecheck, Vitest 118 arquivos / 750 testes e build sem falhas. |
| G4 | `npm audit --omit=dev --audit-level=high` | ✅ | 0 vulnerabilidades. |
| G5/G6/G10 | revisão independente (opus) | ✅ APROVADA | 6/6 ACs, 4 MENOR (`07-revisao-tarefa-6.md`). |
| G7 | k6 / `QueryBudgetTest` | n.a. | Sem backend nem rota pública. |
| G8 | smoke de tela | n.a. | Componente sem rota ligada a dados; o primeiro smoke é da T8 (rolagem real em 375 px e o valor de `max-h-[70dvh]`, `AgendaGrid.vue:107`). |
| G9 | `git status --short` | ✅ | Só `AgendaGrid.vue` e `AgendaGrid.test.ts`. |
