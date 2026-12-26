# Revisão independente da T2 (Sales: `cash_session_id` e soma por caixa): G5, G6 e G10

**Veredito: APROVADA.** AC25 ✅. 0 CRÍTICO, 0 IMPORTANTE, 2 MENOR (não bloqueiam).

Revisado: diff não commitado sobre `584e3ea` (5 arquivos alterados, 4 novos, os da lista da T2). `S` = `backend/src/Domain/Sales`; `M` = `backend/database/migrations/2026_12_26_100100_add_cash_session_id_to_tab_payments.php`.

Método: leitura. **Este revisor não rodou testes nem mutações**: a regra do papel limita o Bash a leitura. G1 e G2 são as saídas recebidas (pint exit 0; suíte com 985 testes, 0 falhas).

## AC (G5)
| AC | Código | Teste (`CashSessionPaymentsTest`) | |
|---|---|---|---|
| AC25 | `M:15`; `S/Actions/SummarizeCashPaymentsBySession.php:16-21` | `test_existing_payments_survive_with_null_session`, `test_sum_counts_only_cash_of_that_session`, `test_store_tab_payment_keeps_the_given_session` | ✅ com a ressalva do A1 |

## Cada teste falharia sem o comportamento?
| Teste | Resposta |
|---|---|
| `test_sum_counts_only_cash_of_that_session` | Sim. O total esperado é 4000 em 2 linhas (`:99-100`). Sem o filtro de método daria 4300; sem o de caixa, 4700; sem o de tenant, 13000. Caixa vazio: 0 e 0 (`:101-102`) |
| `test_store_tab_payment_keeps_the_given_session` | Sim. Sem a gravação ou sem o `fillable`, `[7, null]` falha (`:129`); sem o repasse em `TabData`, falha `:130` |
| `test_existing_payments_survive_with_null_session` | Em parte (A1). Pega coluna com padrão diferente de NULL; não pega coluna ausente nem perda de linha |

## Conferência dirigida
- **Isolamento (G6): ✅.** A soma sai do model com `BelongsToTenant` (`S/Models/TabPayment.php`); `toBase()` aplica os escopos (`Eloquent/Builder.php:2012-2015` do framework). O teste usa outro tenant com o mesmo id 7 (`:83-90`).
- **Gravação por HTTP: não há caminho hoje.** `StoreTabPayment` só é chamada em testes (grep em `backend/src`, `app`, `routes`). Nenhum controller ou arquivo de rotas importa `Domain\Sales` ou `Orchestrator\Tab`.
- **Vazamento por HTTP: não há.** `complete` devolve `CompletedAppointmentData`, só com `request`, preço e custo (`CompletedAppointmentData.php:14-16`); `reopen` devolve `BookingRequestData` (`ReopenAppointment.php:38`). A exportação da barbearia não lê `Sales`.
- **Fronteiras: ✅.** Os arquivos de produção importam só `Sales` e `Tenant`; coluna sem FK entre domínios, como manda a spec (`02-spec.md:150`).
- **Migration: ✅ por leitura.** Aditiva e anulável. `down()` remove o índice e depois a coluna (`M:22-23`), com o mesmo nome padrão que o `index()` gera. O `down()` descarta os vínculos gravados, o que é inerente a ele.
- **N+1: ✅.** Uma consulta agregada por caixa.
- **Rota pública, cache, i18n, envelope de erro:** não se aplicam. Nenhum segredo no diff.

## Achados
### A1 (MENOR): o teste de "linhas existentes" não exercita linha anterior à migration
- **Onde:** `S/Tests/Feature/CashSessionPaymentsTest.php:33-37,51,53`.
- **O que está:** o pagamento nasce com a coluna já criada. Além disso, `assertNull($payment->cash_session_id)` passaria sem a coluna, porque o Eloquent devolve `null` para atributo ausente (`HasAttributes.php:506-518`) e o projeto não liga `preventAccessingMissingAttributes` (grep sem resultado). A existência da coluna só é provada pelos outros dois testes.
- **Por que não bloqueia:** segue o molde que a tarefa pediu (`03-tarefas.md:193`), e acrescentar coluna anulável não altera linhas.
- **Deveria (AC25, "linhas existentes sobrevivem"):** rodar `down()`, inserir a linha, rodar `up()` e conferir valor e NULL. Cobriria também o `down()`, hoje sem teste. No mínimo, `assertArrayHasKey('cash_session_id', $payment->getAttributes())`.

### A2 (MENOR): `StoreTabPayment` aceita caixa em Pix e cartão
- **Onde:** `S/Actions/StoreTabPayment.php:34,43-60`.
- **O que está:** `assertValidPayment` recusa bandeira fora de cartão, mas não `cash_session_id` fora de dinheiro. A soma não erra, pois filtra o método.
- **Deveria:** o AC36 (`02-spec.md:127`) quer NULL em Pix e cartão. A T2 não exige a guarda; decidir na T10.

## Observação para a 0012 T7b e a T10 (não é achado)
`StoreTabPaymentData` agora tem `cash_session_id` (`S/Data/StoreTabPaymentData.php:20`). Se ela for usada como entrada de um controller, o cliente poderá escolher o caixa. A entrada HTTP deve ser `RecordTabPaymentData`, sem esse campo, com o id vindo do servidor.

## Não verificado
- Execução dos testes por este revisor e mutações: as respostas acima são por leitura.
- `up()` e `down()` em MySQL real: a suíte usa SQLite em memória (`backend/phpunit.xml:26-27`).
