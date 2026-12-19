# B-0001: revisão independente (G5, G6, G10)

Limite do revisor: o Bash desta revisão só aceita `git diff/log/show`, `ls` e `grep`. As saídas de `npm audit`, `vitest` e `build` vieram do linkcut-verificador, via coordenador, e são citadas como recebidas.

## Ciclo 1 (atual)

Mudança desde o ciclo 0: `git diff HEAD -- frontend/package.json` mostra só os carets, `vue-i18n` `^11.4.15`→`^11.5.2` (`frontend/package.json:18`) e `vite` `^8.3.4`→`^8.4.4` (`:33`). No lockfile, o bloco raiz `""` foi espelhado nas mesmas duas linhas (`package-lock.json:14`, `:30`) e ganhou `"license": "UNLICENSED"` (`:10`). Esse campo já existe em `frontend/package.json:4`, então é só sincronização do npm. `git diff --stat HEAD`: `frontend/package-lock.json | 448`, `frontend/package.json | 4`, 319+/133-.

### Critérios de aceite

| # | AC | Status | Evidência |
|---|----|--------|-----------|
| 1 | `cd frontend && npm audit --omit=dev --audit-level=high` sai 0 | ✅ | Saída recebida do verificador (rodada depois da mudança do ciclo 1, em `frontend/`): exit 0, "found 0 vulnerabilities". |
| 2 | Nenhuma major subida; só `frontend/package.json` e/ou `package-lock.json` alterados | ✅ | `git diff --stat HEAD`: só esses 2 arquivos. Os carets subiram dentro da mesma major (11.x, 8.x). As versões resolvidas são as do ciclo 0, todas minor/patch (tabela abaixo). |
| 3 | Typecheck/build e testes do front continuam verdes | ✅ | Saídas recebidas do verificador: `npx vitest run` exit 0, "Test Files 107 passed (107)", "Tests 646 passed (646)"; `VITE_API_URL=/api npm run build` exit 0 (inclui vue-tsc), "✓ built in 1.10s". |
| 4 | Nenhum pacote novo inesperado, registry diferente de registry.npmjs.org ou `resolved`/`integrity` estranhos | ✅ | No diff inteiro do lockfile, o filtro `grep -E 'registry|integrity' | grep -vE 'registry\.npmjs\.org|sha512-'` sobre as linhas +/- não retornou nada (rc=1). Os pacotes novos são os mesmos do ciclo 0, com origem explicada (`package-lock.json`: minimatch→`@isaacs/nonrecursive-glob-match`, optional do vite→`napi-windows-process-start-time`, optional do rolldown→`@rolldown/binding-wasm32-wasi`). |

Contagem: 4 ✅ / 0 ❌.

### Achados do ciclo 0: situação

- IMPORTANTE (faltavam evidências de AC1 e AC3): **resolvido** com as saídas do verificador acima.
- MENOR (`frontend/package.json:18` e `:33` com pisos que aceitavam versões vulneráveis): **resolvido** com `^11.5.2` / `^8.4.4`.
- MENOR (`frontend/package-lock.json` com o `@intlify/shared` de topo ainda em 11.4.15, `dev: true`, puxado pela cadeia de `@intlify/unplugin-vue-i18n`): **segue aberto como risco residual** dev-only. Não afeta o `--omit=dev` nem o CI (`.github/workflows/ci.yml:66`). Registrar no bug ou abrir um follow-up.

Achados novos no ciclo 1: nenhum.

### Veredito do ciclo 1

**APROVADA**. Os 4 ACs estão com evidência. Fica 1 MENOR residual (dev-only), que não bloqueia.

## Ciclo 0 (histórico)

Escopo: só `frontend/package-lock.json` alterado. Versões: vite 8.3.4→8.4.4; vue-i18n, @intlify/core-base e @intlify/devtools-types 11.4.15→11.5.2; @intlify/message-compiler 11.4.15→11.4.29; rolldown e bindings 1.2.14→1.5.1; @oxc-project/types 0.154→0.163; @typescript-eslint/* 8.72→8.76; @vue/test-utils 2.5.1→2.6.0; glob 13.0.6→13.0.7; postcss 8.5.30→8.5.35; semver 7.8.5→7.8.6; source-map-js 1.2.2→1.3.0. Todo `resolved` aponta para registry.npmjs.org e os 42 `integrity` adicionados são sha512.

ACs no ciclo 0: 2 ✅ / 2 ❌. AC1 e AC3 ficaram sem evidência.

Achados no ciclo 0: 1 IMPORTANTE (faltavam as saídas dos gates), 2 MENOR (`@intlify/shared` dev 11.4.15 em `package-lock.json:1410-1412`; pisos dos carets em `package.json:18`/`:33`).

Veredito no ciclo 0: CORRIGIR.
