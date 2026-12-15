# Gates da tarefa 0010 T11 — Dono da conta: tela e fechamento (commits 441e055 e 8908ff5 wip, 8889770)

| Gate | Veredito | Evidência |
|---|---|---|
| G1 estilo PHP | ✅ | `vendor/bin/pint --test` passed (passada final do módulo; backend sem mudança nesta tarefa) |
| G2 testes backend | ✅ | `php artisan test` completo (APP_LOCALE=pt_BR, APP_KEY efêmera só por variável): 629 testes, 3268 assertions, 0 falhas (31 passed + 598 com warning do ambiente sem `.env`, como na T10); `ArchitectureTest` e `QueryBudgetTest` dentro da suíte. Sem chave a suíte dá `MissingAppKeyException` (ambiente, não código) |
| G3 frontend | ✅ | typecheck sem erros; vitest 100 arquivos, 581 testes, 0 falhas; `VITE_API_URL=/api npm run build` ok (depois do ciclo 1) |
| G4 dependências | ✅ | sem dependência nova (package/composer intocados); advisories pré-existentes (npm: 5 na cadeia vue-i18n; composer: phpseclib e outros) |
| G5 ACs | ✅ | AC48 12/12 partes provadas em `OwnershipCard.test.ts` (15 testes), revisão ciclo 1 |
| G6 contrato/fronteiras | ✅ | contrato bate com `backend/src/Domain/Orchestrator/OwnershipTransfer/Routes/api.php:9-13` (campos snake_case, 4 códigos); componente no domínio Settings, só usa `auth.store` |
| G7 performance | n.a. | sem rota pública nem lista nova |
| G8 smoke | n.a. | sem navegador na nuvem; roteiro completo em `00-status.md` (Notas da T11) para o dono |
| G9 escopo | ✅ | `frontend/src/Domain/Settings/{OwnershipCard.vue,SecuritySettingsTab.vue,ownership.api.ts,useOwnershipTransfer.ts}`, testes, `useApiErrors.ts`, `apiErrorCode.ts`, `pt-BR.ts`; sem DS nem backend |
| G10 revisão | ✅ | sonnet; ciclo 0 CORRIGIR (1 IMPORTANTE: senha errada caía no erro genérico; 4 MENOR); ciclo 1 APROVADA: 1, 2, 3 e 5 corrigidos |

## MENOR aberto
4. Redação de `account.ownership.description` e `noCandidates` (frases longas do executor): com o dono.
