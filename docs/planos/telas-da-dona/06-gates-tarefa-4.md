# 0008 T4 — gates (08/12, rotina 13:45) — regressão completa na `main` com T1-T3

| Gate | Resultado | Fonte |
|---|---|---|
| G1 pint | ✅ `vendor/bin/pint --test` passed | linkcut-verificador |
| G2 phpunit | ✅ suíte completa: 2349 asserções, 0 falhas; `ArchitectureTest` e `QueryBudgetTest` verdes | linkcut-verificador |
| G3 front | ✅ typecheck sem erros; vitest 92 arquivos/496 testes; build ok | linkcut-verificador |
| G4 | n.a. | — |
| G5 AC25-AC28 | ✅ AC25 (acima); AC26-AC27 (registros deste commit); AC28 n.a. | linkcut-explorador: as 20 rotas de escrita + `GET finance/expenses` têm teste de 403 `OWNER_REQUIRED` por rota (`SettingsOwnerOnlyTest`, `ProductsOwnerOnlyTest`, `ReviewsOwnerOnlyTest`, `ExpensesOwnerOnlyTest`, `OnboardingOwnerOnlyTest`) |
| G7 | n.a. | — |
| G8 smoke | n.a. na rotina; roteiro no `00-status.md` (dono) | — |
| G9 escopo | ✅ só registros (sem código de produção) | `git diff --stat` |
| G10 | ✅ (código revisado na T3; T4 sem código) | — |

**Ambiente (lição):** a 1ª rodada do backend deu 29 falhas porque a nuvem não tem `backend/.env`: o locale padrão é `en`
(`config/app.php:84-86`) e só existe `lang/pt_BR` (chaves de tradução sem resolver, ex. `PlainTextTest.php:37`,
`SignsIn.php:40`). Com `APP_LOCALE=pt_BR APP_FALLBACK_LOCALE=pt_BR` exportados no shell (mais `APP_KEY` gerada na hora),
0 falhas. Nada a ver com a 0008 (desde a T2 só o front mudou). Sugestão para o dono: fixar o locale no `phpunit.xml`.
