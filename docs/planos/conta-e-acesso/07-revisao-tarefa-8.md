# Revisão T8 — Ficha: tela

Veredito: APROVADA (0 IMPORTANTE, 4 MENOR)

## AC46
| Parte | Prova | Status |
|---|---|---|
| Dona abre o formulário e salva telefone e aniversário | `TeamView.test.ts › staff profile › the owner saves phone and birthday and sees them on the card` (confere o body do PATCH, o texto no cartão e o fechamento do dialog) | ✅ |
| Erros 422 aparecem no campo | `TeamView.test.ts › shows the 422 of each field under that field and keeps the form open` (aria-invalid e mensagem por campo, dialog aberto) | ✅ |
| Barbeiro não vê o botão | `TeamView.test.ts › a barber sees their own phone and birthday and no "Editar ficha" button` | ✅ |

Contagem: 3 ✅ / 0 ❌.

## Verificações
- Contrato: `PATCH /team/staff/${id}` com `{phone, birthday}` (`team.api.ts:83-90`). A rota e o body batem com AC9-AC11. `null` limpa o campo (`StaffProfileForm.vue:33-34`, string vazia vira null). O 422 é lido por `hasFieldError` em `errors[campo]` (`StaffProfileForm.vue:39-40`, `useApiErrors.ts:80-82`), o mesmo formato que o teste simula.
- Barbeiro pela URL: `TeamView.vue:38` devolve `null` quando `!isOwner`, então `?ficha=<id>` não monta o formulário. O botão fica em `v-if="isOwner"` (`TeamView.vue:266`). O backend responde 403 (AC12). O caminho da URL está correto, mas sem teste (MENOR 1).
- Dado pessoal: a tela só mostra `member.phone` e `member.birthday` que a API devolveu (`TeamView.vue:263-266`). Não inventa dado de colega. O filtro é do backend (AC13).
- i18n: todo texto usa `t('team.profile.*')`, com chaves em `pt-BR.ts:1084-1101`. O código está em inglês.
- Acessibilidade: `TextField` associa `label for`, `aria-invalid` e `aria-describedby` (`TextField.vue:41-54`). O botão tem `aria-label` com o nome da pessoa (`TeamView.vue:271`). A mensagem de erro geral usa `role="alert"` (`StaffProfileForm.vue:62`).
- Escopo: DS e backend não foram tocados. As abas e a remoção da T4 só ganharam o botão.
- Padrão: usa `useQueryOverlay` e `BaseSheet`, como pede a tarefa. O store atualiza `members` pela resposta.

## Achados
- MENOR 1 — `TeamView.test.ts:429-507`: nenhum teste prova que o barbeiro não abre o formulário digitando `?ficha=<id>` na URL (`TeamView.vue:38`). Correção: adicionar um teste que renderiza como barbeiro com `?ficha=2` e confere que não há dialog.
- MENOR 2 — `TeamView.test.ts:429-507`: o AC11 (limpar com `null`) não é coberto no front. Correção: um teste com ficha preenchida, campos esvaziados e body do PATCH igual a `{phone: null, birthday: null}`.
- MENOR 3 — `TeamView.vue:264`: `formatLongDate` inclui o dia da semana ("quinta-feira, 17 de maio de 1990"), que é ruído para um aniversário. Correção: usar um formato só com dia e mês (ou dia, mês e ano), como `formatDayMonth`, que já é importado.
- MENOR 4 — `TeamView.test.ts:431`: falta uma linha em branco antes do `describe('staff profile…')`. O formato do arquivo destoa dos blocos vizinhos. Correção: acrescentar a linha em branco.

## Gates (saídas recebidas)
G3 ✅, G4 ✅, G7 n.a., G8 n.a. (sem navegador na nuvem: o smoke da dona e do barbeiro em 375 px e desktop fica pendente de verificação humana).
