# Revisão da tarefa 3 (0009, aviso na tela)

Veredito: **APROVADA** (0 BLOQUEANTE, 0 MAIOR, 3 MENOR).

## ACs

| AC | Evidência | Estado |
|---|---|---|
| AC1 passo 1 com aviso | `MoveStaff.test.ts:167-178` (sem aviso antes de marcar "Empréstimo", aviso exato depois). Uso em `MoveStaffSheet.vue:174` (`kind === 'loan'`). | ✅ |
| AC2 resumo | `MoveStaff.test.ts:180-184` e `:100` (resumo). Uso em `MoveStaffSheet.vue:205`. | ✅ |
| AC3 cartão do empréstimo, nenhum na transferência | `MoveStaff.test.ts:187-198`: com empréstimo e transferência na lista, `getAllByText(AUTO_RETURN)` tem tamanho 1. `BrandMovesCard.vue:71` usa `move.kind === 'loan'`. | ✅ |
| AC4 409 com lista, empréstimo não muda, extend e make-permanent | `MoveStaff.test.ts:200-237`: a lista aparece (`26 de out 14:00`) nos dois fluxos e o cartão continua `emprestado ... até 23 de out` (`:236`). Veja MENOR-1 sobre a força da prova. | ✅ |
| AC5 texto vem do i18n, substitui `autoReturn` nos 3 lugares | `pt-BR.ts:1019-1020` reescrito. Mesma chave usada em `MoveStaffSheet.vue:174`, `:205` e `BrandMovesCard.vue:71`. Os `.vue` não estão no diff, então não há string solta nova. | ✅ |
| AC6 typecheck, vitest, build | Só a saída informada pelo executor (typecheck 0 erros, 498/498, build ok). Não reexecutei. | ✅ (pelo relato) |

Contagem: 6 ✅ / 0 ❌.

## Texto novo e decisão 0009

- `pt-BR.ts:1019-1020` cobre os três pontos da decisão (linhas 26-27 e 57-58): o dia seguinte ao último dia, a agenda da origem aberta para clientes a partir dessa data e a folga na data de fim. Os mantém "volta sozinho" e `{unit}`.
- Tirar a menção ao e-mail de aviso não contraria a decisão. O grep de "e-mail" na decisão 0009 só achou as linhas 26, 27, 57-58 e 66-67, e nenhuma delas trata disso. O plano T3 passo 1 permite reduzir. Não verifiquei se o backend ainda envia o e-mail de retorno (grep em `backend/app` sem resultado). Se enviar, o texto só deixou de dizer isso, sem incoerência.

## Edição de teste existente

O plano permitia só o assert de `:172`. Houve também a troca no primeiro teste (`MoveStaff.test.ts:100`, de regex do texto antigo para `AUTO_RETURN`). É mecânica: o mesmo assert acompanha o texto novo e o texto antigo deixou de existir. Dentro do espírito do plano, mas fora da letra (MENOR-2).

## Achados

- **MENOR-1** `MoveStaff.test.ts:214,235`: "o empréstimo não muda" é provado só pelo texto do cartão (`:236`) e pelo número de GET em `/team/moves`. Esse número vem do remount, não de uma ausência de recarga após a recusa (o `+1` é o `renderWithPlugins` da segunda montagem). Seria mais forte afirmar que nenhum GET extra ocorreu entre a recusa do extend e o `unmount`. Não bloqueia: o cartão continua com a data antiga.
- **MENOR-2** `MoveStaff.test.ts:100`: edição em teste existente além do `:172` permitido. Mecânica, aceitável. Registrar na T4.
- **MENOR-3** `MoveStaff.test.ts:33-34`: `AUTO_RETURN` repete o texto literal do i18n. Se o texto mudar, o teste acompanha à mão. Aceitável e comum no repo (testes usam texto pt-BR literal).

Sem N+1, segredo, texto solto ou mudança de backend no diff (`git diff -- frontend/` só toca `pt-BR.ts` e `MoveStaff.test.ts`). G8 fica como roteiro de smoke para o dono (T4).
