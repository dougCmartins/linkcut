# Revisão independente da T9 (fechamento da Fase A): G5, G6 e G10

**Veredito: APROVADA, com ressalva do smoke.** ACs: 1 ✅, 1 ❌ (AC35, só a parte de 375 px, que depende do G8). 0 CRITICAL, 0 IMPORTANTE, 2 MENOR. G5 com ressalva, G6 ✅, G10 ✅.

Não há correção de código obrigatória. O AC35 só fica provado com o smoke do dono; até lá, a tarefa fecha "com ressalva" (`gates.md:31`), com o roteiro no `00-status.md`.

Revisado: mudanças não commitadas sobre `73acab3`. `B` = `backend/src/Domain`, `F` = `frontend/src`, `C` = `F/Domain/Cashier`, `OCT` = `B/Orchestrator/Cashier/Tests/Feature`.

**Método.** Leitura do diff, da spec e do código chamado. Não rodei testes nem mutações: os resultados dos gates são os recebidos, e "falharia" é conclusão por leitura.

## ACs (G5)

| AC | Prova | |
|---|---|---|
| AC21 | `backend/tests/Feature/ArchitectureTest.php` › `test_domains_only_import_themselves_and_the_shared_kernel` (`:22`), sem alteração, na suíte verde. `SliceCursor` só acrescenta um contrato do Laravel; `Identity` só aparece em testes do `Cashier`. Regressão: `QueryBudgetTest.php:514` (`CloseTab` ≤ 15), verde | ✅ |
| AC35, textos | Busca nos `.vue` de `C`: nenhum rótulo, `placeholder` ou texto de template fora do i18n. Resta um valor padrão no script (N2) | ✅ |
| AC35, 375 px | Nenhuma saída de smoke recebida (G8 `n.a.` na nuvem). A leitura não achou largura fixa em `C`, mas isso não prova o AC | ❌ |

Na contagem, o AC35 vale como um AC, ❌.

## Pendências recebidas

| Item | Prova | Falharia sem a correção? | |
|---|---|---|---|
| T5 M1, data fora do período | `B/Cashier/Support/SliceCursor.php:44,53-60`; casos `date before the period` e `date after the period` em `OCT/CashierHistoryTest.php:172-173` e `OCT/CashMovementReportTest.php:181-182` | Sim | ✅ |
| T5 M1, `id` menor que 1 | `SliceCursor.php:46`; casos `id zero` e `negative id` (`:169-170` e `:178-179`) | Sim | ✅ |
| T5 M2, `id` enorme e `cursor` como array | Caso `huge id` e `test_cursor_sent_as_an_array_is_rejected`, nas duas listas | Não: o código anterior já recusava (`is_int` e `StringType`). O item pedia só os casos; eles protegem contra regressão | ✅ |
| T5, orçamento da exportação | `QueryBudgetTest.php:592`: 1 e 30 caixas, com a contagem conferida na resposta | Não havia defeito; falharia com uma consulta por caixa | ✅ |
| T6, T7 M4 e T8 M4, textos na spec | `02-spec.md`: três `validation.*Range`, três `history.*` e `amountPlaceholder`, iguais a `F/i18n/pt-BR.ts:429,502-504,519-524` | Não se aplica (documento) | ✅ |
| T6 e T7, arquivos na spec | `02-spec.md:226-227`: `App.vue`, `cashier.store.test.ts`, `useDifferenceText.ts` | Não se aplica (documento) | ✅ |
| T8 M2, unidade recusada | `C/CashSessionView.vue:105-116`; `C/__tests__/CashSessionView.test.ts:158` | Sim: o código anterior ignorava 10 → `null` e `null` → 11 | ✅ |
| T8 M5, `differenceText` repetida | `C/useDifferenceText.ts`, usada nos três arquivos | Refatoração, coberta por `CashierCloseForm.test.ts:42-44`, `CashierHistoryView.test.ts:48` e `CashSessionView.test.ts:85` | ✅ |

## Pontos pedidos

**O cursor legítimo continua aceito.**
- As duas listas geram o cursor com a data do último item, em `Y-m-d` (`B/Cashier/Actions/ListCashSessions.php:44`, `ListCashMovements.php:67`). O item vem de `whereBetween(from, to)`, então a data sempre cabe no período, com os limites incluídos.
- Não existe período padrão: `from` e `to` são obrigatórios (`B/Orchestrator/Cashier/Data/CashierPeriodData.php:25-28`, `CashMovementQueryData.php:24-27`). Sem eles, a recusa vem do próprio campo, e o `SliceCursor` não acrescenta erro.
- `DateFormat('Y-m-d')` exige zeros à esquerda, então comparar como texto é seguro.
- O caso `data == from` está provado: em `test_history_is_sliced_by_cursor` e `test_report_is_sliced_and_totals_cover_the_whole_period`, a primeira fatia termina no primeiro dia do período. O caso `data == to` não está (N1).
- A tela não mistura período e cursor: trocar o período zera o cursor (`C/CashierHistoryView.vue:75-80,130`).

**Isolamento ✅.** Nenhuma leitura nova. O cursor só posiciona a consulta, que segue no escopo do tenant; `OCT/CashierIsolationTest.php:99` cobre as duas listas. No front, a unidade recusada agora tira a dona do detalhe.

**i18n ✅**, com a observação N2. **Fronteiras ✅.** Sem rota pública, cache público ou migração no diff.

## Achados

### CRITICAL
Nenhum.

### IMPORTANTE
Nenhum.

### MENOR
- **N1. O limite superior do cursor não tem teste de aceitação.** `B/Cashier/Support/SliceCursor.php:59`.
  - Está: nenhum teste pede a segunda fatia com o cursor no dia `to`. Trocar `<=` por `<` passaria e quebraria "Carregar mais" em um período de um só dia com mais de 50 movimentos. O código atual está certo.
  - Deveria: um caso com 51 movimentos e `from` igual a `to`, conferindo a segunda fatia. Regra: `CLAUDE.md`, item 4.
- **N2. O valor padrão `'0,00'` continua escrito no script.** `C/CashierView.vue:169`.
  - Está: o campo de abertura recebe o literal `'0,00'`, igual ao novo `cashier.amountPlaceholder`. É um valor de campo, não um rótulo.
  - Deveria: vir do i18n ou do formatador de moeda, para não haver duas fontes. Regra: AC35; `CLAUDE.md`, item 1.

## Observações para o fechamento
- **G4:** o `composer audit` sai com 1 por três pacotes. Não bloqueia: o gate só barra quando a tarefa adiciona dependência (`gates.md:18`), e o `composer.lock` não mudou. Registrar para correção à parte.
- **G2:** a saída traz 1086 avisos e 41 aprovados, sem falhas. O `06-gates-tarefa-5.md:16` já descreve avisos de `file_get_contents`, com causa não investigada. Não verifiquei se são os mesmos.
- **G9:** no momento da revisão, `06-gates-tarefa-9.md`, `00-status.md`, a seção 7 da decisão 0015 e `docs/proximos-passos.md` ainda não estavam atualizados. São entregas da T9.

## Não verificado
- Navegador, 375 px, contraste e leitor de tela (G8). Valem os roteiros da T6, T7 e T8 no `00-status.md`, mais os passos da T9 em `03-tarefas.md:412`.
- Unidade recusada pela API no navegador: o teste muda `activeUnitId` direto, sem passar por `discardUnit`.
