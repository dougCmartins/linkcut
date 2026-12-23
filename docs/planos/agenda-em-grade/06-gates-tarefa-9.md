# Gates: 0007 T9 (`AgendaActionSheet`: bloquear e desbloquear) · `af42930`

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `vendor/bin/pint --test` | n.a. | Só frontend. |
| G2 | `php artisan test` | n.a. | Só frontend. |
| G3 | `npm run typecheck && npx vitest run && npm run build` | ✅ | Ciclo 1: exit 0 nos três, Vitest 846/846 (123 arquivos). |
| G4 | `npm audit --omit=dev --audit-level=high` | ✅ | 0 vulnerabilidades. |
| G5 | revisão independente | ✅ | 9/9 ACs (`07-revisao-tarefa-9.md`), AC-T9c avaliado com a R18. |
| G6 | revisão independente | ✅ | Sem leitura nova por tenant; textos em `pt-BR.ts`; troca de unidade fecha a folha. |
| G7 | k6 / `QueryBudgetTest` | n.a. | Sem backend. |
| G8 | smoke de tela | pendente, com o dono | Sem navegador na rotina: a tarefa fecha "com ressalva". Roteiro em `07-revisao-tarefa-9.md`. |
| G9 | `git status --short` | ✅ | 7 arquivos de código, todos da tarefa, mais o parecer. |
| G10 | revisão independente | ✅ APROVADA | Ciclos 0 e 1. CRITICAL 0, IMPORTANTE 0. M1 e M6 corrigidos; M2 a M5 abertos (MENOR). |
