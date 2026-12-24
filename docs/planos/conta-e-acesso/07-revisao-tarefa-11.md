# Revisão da tarefa 11 (Dono da conta, frontend)

Veredito geral: CORRIGIR (1 achado IMPORTANTE). `npx vitest run src/Domain/Settings`: 12 arquivos, 88 testes, 0 falhas (rodado na revisão).

| Gate | Veredito |
|---|---|
| G5 (ACs provados por teste) | ❌ AC48 parcial: erro de senha errada sem tratamento nem teste |
| G6 (diff: fronteiras, i18n, contrato, segredo) | ✅ com MENORES |
| G10 (qualidade dos testes / AAA) | ✅ com MENORES |

## ACs

| AC | Parte | Evidência | ✅/❌ |
|---|---|---|---|
| AC48 | só a dona vê "Passar a conta para…" | OwnershipCard.vue:86 (`v-else-if="isOwner"`), :32; OwnershipCard.test.ts › "lets the owner request the change with the password" (:66) | ✅ |
| AC48 | barbeiro não alvo não vê o cartão | OwnershipCard.vue:32, :53; teste › "hides the card from a barber who is not the target" (:157) | ✅ |
| AC48 | alvo vê convite | OwnershipCard.vue:62; teste › "shows the invite to the target barber…" (:127) | ✅ |
| AC48 | alvo aceita com a senha | useOwnershipTransfer.ts:67; teste :127-141 (body `{password}` e papel vira owner) | ✅ |
| AC48 | alvo recusa | OwnershipCard.vue:74; teste :143 | ✅ |
| AC48 | dona cancela | OwnershipCard.vue:80; teste :100 | ✅ |
| AC48 | vazio | OwnershipCard.vue:84; teste :115 | ✅ |
| AC48 | carregando | OwnershipCard.vue:54; teste :57 | ✅ |
| AC48 | erro (carga) | OwnershipCard.vue:56-59; teste :202 | ✅ |
| AC48 | erro (`OWNERSHIP_TRANSFER_*`) | useApiErrors.ts +4 linhas; apiErrorCode.ts +4; pt-BR.ts account.ownership; testes :169-200 (4 de 4 códigos) | ✅ |
| AC48 | erro de senha errada (422 em `password`) | sem teste; sem tratamento (ver achado 1) | ❌ |
| AC48 | sucesso | OwnershipCard.vue:103-110; testes :78, :110, :138, :153 | ✅ |

Contagem: ✅ 11 / ❌ 1.

## Contrato frontend x backend (conferido)
- Rotas, métodos e throttle: backend `Routes/api.php` bate com ownership.api.ts:50-83.
- Campos snake_case: `from_user/to_user/expires_at/unit_name/user_id` batem com `OwnershipTransfer*Data`; `to_user_id` e `password` batem com `RequestOwnershipTransferData`.
- Códigos de erro: os 4 `OWNERSHIP_TRANSFER_*` batem com as exceções do backend.
- Status 201 no store e 200 nos demais: o front não depende disso.

## Achados

### IMPORTANTE
1. useOwnershipTransfer.ts:54 (e testes): senha errada na criação ou no aceite volta como 422 `VALIDATION_FAILED` com erro no campo `password` (spec AC29, backend `EnsureUserPassword`). `messageKey` não mapeia esse código (useApiErrors.ts:52-59), então a pessoa vê o genérico "Não foi possível continuar agora. Tente de novo.", sem saber que a senha está errada. É o erro mais provável do fluxo, e o AC pede "erro tratado". Deveria usar `apiErrors.hasFieldError(caught, 'password')` com chave i18n própria, como o PasswordCard.vue:40 já faz. Falta teste dos dois caminhos (request e accept com senha errada). Regra: AC48 e a reutilização de `useApiErrors` (CLAUDE.md, SoC).

### MENOR
2. OwnershipCard.vue:36-47 e :74: a senha só é limpa em caso de sucesso. Ela fica no ref depois de erro, e o "Recusar" não limpa `acceptPassword`. Não vaza, porque o input é `type="password"` (:69, :95), não há log e o valor só vai no body. Mesmo assim convém limpar o campo da senha depois de qualquer envio, inclusive com erro.
3. useOwnershipTransfer.ts:48-52: se a ação der certo e o `load()` seguinte falhar, o `load` engole o erro (:35-36), e o feedback de sucesso aparece junto com `loadFailed`. Sem teste. Comportamento aceitável, mas é um estado sem cobertura.
4. pt-BR.ts account.ownership.description e noCandidates: são frases longas escritas pelo executor, fora dos termos fixos da D13 ("não inventa texto além deles"). O dono do produto precisa confirmar a redação. Pendência de revisão, não bloqueia.
5. OwnershipCard.test.ts: faltam testes de erro para cancelar e recusar, e teste de que a senha é limpa depois do envio. O helper `renderCard` mapeia `role === 'barber' ? 'owner'` no `GET /me` (:32), o que é obscuro e deveria ter um comentário.

## Conferido sem achado
- Senha: sem `console` ou log; `type="password"`, `autocomplete="current-password"` e `maxlength=72` batem com o `Max(72)` do backend.
- i18n: nenhum texto literal na UI. Todas as chaves usadas existem em pt-BR.ts (account.ownership.*) e em `errors.api.*`.
- Fronteiras: componente e composable ficam em Domain/Settings; só dependem do `auth.store` de Identity, como a SecuritySettingsTab já faz. DS reaproveitado (BaseButton, SelectField, TextField, SettingsCard); DS e backend não foram tocados.
- Sem N+1 nem cache envolvido. Sem rota pública.

## Ciclo 1

`npx vitest run src/Domain/Settings` (rodado na revisão): 12 arquivos, 94 testes, 0 falhas.

| Achado | Status | Evidência |
|---|---|---|
| 1 (IMPORTANTE) senha errada | fechado | useOwnershipTransfer.ts:58-61 (`hasFieldError(caught,'password')`, chave `account.ownership.wrongPassword`, pt-BR.ts:483), OwnershipCard.vue:75,103 (erro no campo). Testes OwnershipCard.test.ts:203 (pedido) e :220 (aceite) |
| 2 (MENOR) senha limpa | fechado | OwnershipCard.vue:38-40, :46-47, :50-52 (limpa depois de qualquer envio, inclusive erro e recusa). Testes :216, :232, :235 |
| 3 (MENOR) sucesso com recarga falha | fechado | useOwnershipTransfer.ts:54-55. Teste :276 |
| 4 (MENOR) textos longos | aberto, com o dono do produto (pt-BR.ts account.ownership.description e noCandidates) | não bloqueia |
| 5 (MENOR) testes faltantes | fechado | testes :250 (cancelar falha), :263 (recusar falha), :235 (limpeza); o comentário do mapeamento `GET /me` não foi verificado |

Vereditos finais: G5 ✅ (AC48 12/12), G6 ✅, G10 ✅. Veredito: APROVADA, com o achado 4 pendente do dono do produto.
