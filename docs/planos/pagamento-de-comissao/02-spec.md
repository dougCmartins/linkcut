# Pagamento de comissão — spec
Status: aprovada (pela rotina, revisável pelo dono; delegação do dono de 2026-12-18) · Fase A executável já · P1 aberta para o dono, não bloqueia nada   Data: 2027-01-02

Módulo 9 de `docs/planos/concorrencia/02-modulos.md:21`. Cobre F31, F32, F68, F70, F79, a parte de desconto de F69 e a origem de F77. Não cobre F34, F66, F71, F91 nem o "líquido" de F72 (ver "Fora do MVP" e D20 a D24).
Base: ADR `docs/adr/0001-monolito-modular-e-fronteiras.md`, `docs/adr/0004-comanda-dominio-sales.md` (item 2 e item 7, linha "9 Pagamento de comissão") e `docs/adr/0005-caixa-dinheiro-entra-no-registro-do-pagamento.md`. Mapa do código: `00-mapa-codigo.md` (com a "Reconferência de 2027-01-02"). Concorrência: `01-concorrencia.md`. Nenhum ADR novo: tudo cabe nos três aceitos (D1, D2).
Vocabulário: pagamento de comissão = `CommissionPayout` no código (um recibo); linha do recibo = `CommissionPayoutLine`; lançamento avulso (bonificação, desconto, vale por fora) = `CommissionExtra`; comissão de uma comanda = `CommissionEntry` (já existe); período fechado = `CommissionClosing` (já existe, **não é pagamento**). Caminhos de backend relativos a `backend/src/Domain/` (B), `backend/tests/` (BT); de frontend a `frontend/src/` (F). "Não verificado" = não conferi.
Decisões D1 a D31 (seção 9): **decididas pela rotina (revisáveis)**. Só P1 ficou para o dono (seção 11).

## 1. Problema e público
A barbearia com equipe calcula a comissão no linkcut e paga por fora, sem registrar. O sistema não sabe o que já foi pago: não há estado "pago", data de pagamento nem recibo (`00-mapa-codigo.md:27-32,150`), e a própria tela diz "o pagamento é feito por fora" (`F/i18n/pt-BR.ts:1633`). O vale dado pelo caixa não desconta comissão nenhuma (`00-mapa-codigo.md:115-119`; o texto da folha do caixa avisa: "O desconto na comissão ainda é feito à mão.", `F/i18n/pt-BR.ts:480`). A dona refaz a conta em papel a cada pagamento e o barbeiro não tem comprovante.
Público: a dona (`owner`) paga, desfaz e lança avulsos. O barbeiro da equipe só consulta os próprios recibos, e só se a dona já liberou a comissão dele (`see_own_commission`, `B/Orchestrator/CommissionReport/Actions/PresentCommissionReport.php:43-46`). O barbeiro individual, sem equipe, não usa o módulo: não tem a quem pagar.
Condição de ouro (herdada da 0012 e da 0015): o "Concluir" de um toque não ganha passo, não muda de resposta e não fica mais lento. Nada deste módulo bloqueia concluir, fechar comanda ou registrar pagamento (AC13).

**Limite que precisa estar claro.** O linkcut **registra** o pagamento; ele não transfere dinheiro (o produto não recebe nem envia pagamentos, `.claude/skills/linkcut-projetar-modulo/references/base-linkcut.md:7`). "Pago" quer dizer "a dona registrou que pagou". A única saída de dinheiro que o sistema enxerga é a do caixa, quando a dona escolhe pagar com o dinheiro da gaveta (Fase C).

## 2. Concorrência (resumo de 01-concorrencia.md)
| Concorrente | Como resolve | Ponto forte | Ponto fraco | Fonte |
|---|---|---|---|---|
| AppBarber/AppBeleza (catálogo) | Em Financeiro > Comissões escolhe profissional e período e gera o pagamento à mão; no pagamento marca o que "contabilizar" (deduções, remunerações, caixinha); recibo com as deduções subtraídas; bonificação e desconto avulsos com valor e data; vale pelo caixa (desconta na data do caixa) ou pelo Financeiro (com data escolhida); origem caixa ou financeiro; comanda com comissão paga não reabre até "Desfazer Pagamento" | Um lugar só para pagar; o recibo soma comissão, salário, caixinha e deduções; o vale já nasce ligado à comissão | Deduções escolhidas à mão a cada pagamento; vários parâmetros numerados para ligar auxiliar (34) e caixinha (41); regra do rateio da taxa da bandeira não documentada (F72) | `docs/planos/concorrencia/00-catalogo.md:37-38,40,79,81-85,90,92,104,278,280-282` |

Diferencial do linkcut: os descontos de regra já estão dentro de cada comissão quando a comanda fecha (nada a "contabilizar" à mão); o vale do caixa aparece sozinho na hora de pagar, e cada vale só pode ser descontado uma vez (garantido pelo banco); o barbeiro vê o próprio recibo no celular; pagar nunca trava a venda.

## 3. Escopo

### O que já existe e será reaproveitado (não recriar)
- Comissão gravada ao fechar a comanda, uma linha por comanda, chave `tab_id`: `B/Orchestrator/Tab/Actions/CloseTab.php:77` → `RecordTabLedger.php:50,67` → `B/Finance/Actions/RecordCommissionEntry.php:32-44,67-74`. Comanda já fechada não regrava nada (`CloseTab.php:68-70`): uma comissão paga não é reescrita por um segundo "fechar".
- `commission_entries` (`backend/database/migrations/2026_11_21_100000_create_commission_tables.php:57-73`), modelo `CommissionEntry` com `BelongsToTenant` e o escopo `betweenDates` (`B/Finance/Models/CommissionEntry.php:14,38-41`), `CommissionEntryData` e `CommissionEntryMapper` (`B/Finance/Data/CommissionEntryData.php:14-25`; `B/Finance/Support/CommissionEntryMapper.php:12-26`).
- Relatório por período e profissional, com o recorte do barbeiro: `GET finance/commission/report` (`B/Orchestrator/CommissionReport/Routes/api.php:8-9` → `Actions/PresentCommissionReport.php:31-86` → `B/Finance/Actions/ListCommissionReport.php:18-35`); filtro `from`/`to`/`staff_id` com teto de 366 dias (`B/Finance/Data/CommissionReportQueryData.php:20-33`; `B/Finance/Support/PeriodWithinOneYear.php:18`).
- Trava de reabertura que já existe: `AssertAppointmentNotInClosedPeriod` lê a comissão da comanda e recusa com `COMMISSION_PERIOD_CLOSED` (`B/Finance/Actions/AssertAppointmentNotInClosedPeriod.php:14-38`; `B/Finance/Exceptions/PeriodClosedException.php:16-24`), chamado dentro da transação em `B/Orchestrator/Tab/Actions/ReopenTab.php:58,67` e em `B/Orchestrator/CompleteAppointment/Actions/ReopenAppointment.php:46,56`.
- Dona: `AssertOwner::handle()` na primeira linha da Action de `Finance` (`B/Finance/Support/AssertOwner.php:13-19`; exemplo `CloseCommissionPeriod.php:19`), erro `OWNER_REQUIRED` (`B/Finance/Exceptions/OwnerRequiredException.php:18`).
- Vale do caixa: `cash_movements` com `kind`, `staff_id` anulável **sem FK**, `occurred_on` (`backend/database/migrations/2026_12_26_100000_create_cashier_tables.php:46-61`); só o vale grava `staff_id` (`B/Orchestrator/Cashier/Actions/AddCashMovement.php:50`); `StoreCashMovement` trava o caixa aberto e grava (`B/Cashier/Actions/StoreCashMovement.php:18-31`); `DeleteCashMovement` recusa caixa fechado e devolve o movimento removido (`B/Cashier/Actions/DeleteCashMovement.php:19-41`); `RemoveCashMovement` já abre a transação e recebe esse retorno (`B/Orchestrator/Cashier/Actions/RemoveCashMovement.php:29-40`).
- Equipe: `FindStaffById` acha por id dentro do tenant e **não** filtra ativo nem removido (`B/Team/Actions/FindStaffById.php:16-24`); `StaffData` traz `name`, `active`, `removed_at` (`B/Team/Data/StaffData.php:11-24`).
- "Hoje" da unidade: `TenantClock`, já usado dentro de `Finance` (`B/Finance/Actions/ShowMonthToDate.php:12,20,24`).
- Erro com dados: `getErrorData()` da exceção vai para `data` do envelope (`backend/bootstrap/app.php:107`; exemplo `B/Cashier/Exceptions/CashSessionClosedException.php:26-30`); no front, lido como `businessDate` (`F/composables/useApiErrors.ts:109`) e usado na tela da comanda (`F/Domain/Sales/TabView.vue:95`).
- Lista em fatias por cursor de 50 com "Carregar mais": `B/Cashier/Actions/ListCashMovements.php:24,34,43,65-68`.
- Exportação da barbearia com a chave `commission` (`B/Orchestrator/BarbershopAccount/Actions/ExportBarbershopData.php:84-89`); exclusão por cascata de `tenant_id` (`B/Tenant/Actions/DeleteTenant.php:13-15`).
- Front: tela `/painel/comissao` sem `requiresOwner` (`F/router.ts:150-153`), com abas para a dona e o relatório para o barbeiro (`F/Domain/Finance/Commission/CommissionView.vue:24-41,68,84-85`); painel do relatório (`CommissionReportPanel.vue:22-36,87-134`); `commission.api.ts:218-223`, `commission.model.ts:64-83`, `commission.store.ts:63-65,77-83`; item de menu já existente (`F/Dashboard/usePanelAccess.ts:13,32`). DS: `BaseCard`, `BaseTabs`, `BaseButton`, `SelectField`, `TextField`, `ChoiceChips`, `ToggleSwitch` (`F/components/ui/ToggleSwitch.vue:18`), `MetricCard`; dinheiro por `F/utils/currency.ts` (`formatBRL`, usado em `CommissionReportPanel.vue:9`).

### MVP
**Fase A — pagar, recibo e desfazer (executável já; não espera nada).**
1. Prévia do que há a pagar a um profissional em um período (comissões ainda não pagas).
2. Registrar o pagamento: nasce um recibo numerado, com data de pagamento (o "hoje" da unidade), uma linha por comissão e o total; as comissões ficam "pagas".
3. Lista dos pagamentos por período e o recibo de cada um; o barbeiro vê os próprios.
4. "Desfazer pagamento" (só a dona): as comissões voltam a ficar a pagar.
5. Comanda ou atendimento com comissão paga não reabre até desfazer o pagamento (F79).
6. O relatório mostra "Pago em {data}" em cada comissão e os totais "A pagar" e "Já pago".
7. Exportação e exclusão da barbearia cobrindo pagamentos; teto de consultas para as rotas novas e para o relatório.

**Fase B — vale, bonificação e desconto no recibo (depois da Fase A).**
8. Lançamentos avulsos por profissional, com valor, data e descrição: bonificação, desconto e vale por fora do caixa (F68, F70).
9. A prévia traz os vales do caixa ainda não descontados e os avulsos pendentes; a dona liga ou desliga cada um; o total muda (F32, F69).
10. Cada vale e cada avulso entra em um recibo só; o que ficou de fora continua pendente para o próximo.
11. Vale já descontado não pode ser removido do caixa sem desfazer o pagamento.

**Fase C — pagar com o dinheiro do caixa (depois da Fase B).**
12. Origem do pagamento: "por fora" ou "do caixa aberto". Do caixa, nasce um movimento de saída no caixa, na mesma transação (F77, parte).
13. Desfazer um pagamento que saiu do caixa remove o movimento; se o caixa já fechou, pede para reabri-lo.

### Fora do MVP
- **Salário fixo (F34)** como cadastro por profissional e "contabilizar remunerações". Contorno na Fase B: bonificação com a descrição "Salário" (D20).
- **Caixinha e gorjeta (F91, F36)** no recibo. Ponto de encaixe em D21.
- **Comissão de produto (F71).** Depende do módulo 10 (Produtos e estoque), que não existe. Ponto de encaixe em D22.
- **Auxiliar no serviço (F66).** Pede uma segunda comissão por comanda (D23).
- **Valor "líquido" da taxa da bandeira (F72).** Não há taxa cadastrada; é do módulo 11 (D24; P1).
- Seleção comissão a comissão dentro do período; pagamento parcial de uma comissão; vale descontado em parte, com saldo devedor (D4, D12).
- "Dar baixa" em vale sem descontar (para os vales antigos já acertados à mão): a dona desliga o vale em cada pagamento (Rk5).
- Editar um lançamento avulso (remove e lança de novo); avulso recorrente.
- Chave de equipe para pagar comissão (`pay_commission`); barbeiro confirmando o recebimento; assinatura.
- Imprimir, PDF e envio do recibo por e-mail ou WhatsApp; coluna "pago em" no CSV do relatório (`B/Finance/Actions/WriteCommissionCsv.php:27-48`).
- Comissão no resultado do mês (`finance/month-to-date`) e pagamento como despesa (D10).
- Origem "financeiro/contas a pagar" (F77): o módulo 11 não existe (D15).
- Comanda de consumo do profissional ligada sozinha ao desconto (F81; ADR 0004, D9): ver D31.
- Pagar de uma vez o profissional em várias unidades; "Filial anterior" deixar de mostrar o que já foi pago (D30).
- Pagamento de comissão do clube (F77, parte de clube): módulo 17.
- Componentes de DS para tabela, selo e confirmação: continuam como padrão inline (seção 6); rodada própria do DS, se o dono quiser.
- Preço ou cobrança do módulo: não tratado aqui (é do dono).

## 4. Modelo de dados e domínio

### Regras
- **R1 Pago é por comissão.** Uma `CommissionEntry` está paga quando `paid_at` não é nulo. Ela entra em um recibo só (D2).
- **R2 O que um pagamento leva.** Todas as comissões **não pagas** do profissional com `date` entre `from` e `to` (inclusive), desta unidade. Na Fase B, mais os vales do caixa e os avulsos que a dona deixou ligados.
- **R3 Total.** `net = comissões + bonificações − descontos − vales`. Centavos inteiros. `net` nunca é negativo: se der, a API recusa (D12). `net = 0` é aceito. Recibo sem linha nenhuma é recusado.
- **R4 Data do pagamento** (`paid_on`) = "hoje" da unidade (`TenantClock`), nunca do servidor nem do navegador (D5).
- **R5 Conferência da prévia.** Quem paga envia o total que viu (`expected_net_in_cents`). Se o total calculado na hora for outro (entrou comissão nova, um vale foi removido), a API recusa com `COMMISSION_PAYOUT_STALE` e nada é gravado.
- **R6 Recibo é foto.** O recibo guarda o nome do profissional, os totais e cada linha com data, descrição e valor. Mudar regra, ajuste ou nome depois não muda recibo.
- **R7 Desfazer.** Só a dona. O recibo fica, marcado como desfeito, com os totais; as linhas são apagadas; comissões e avulsos voltam a "a pagar"; os vales voltam a pendentes. Desfazer duas vezes: 409 (D8).
- **R8 Trava de reabertura (F79).** Comanda ou atendimento cuja comissão está paga não reabre: `COMMISSION_PAID`, conferido **antes** do período fechado. Depois de desfazer o pagamento, reabre como hoje (D9).
- **R9 Pagamento ≠ período.** Pagar não exige período fechado, não fecha período e não muda `closing_id`. Fechar e reabrir período seguem como estão (D3).
- **R10 Nada trava a venda.** Concluir, fechar comanda e registrar pagamento de cliente não leem nem gravam nada deste módulo. A comissão de uma comanda fechada hoje nasce com `paid_at` nulo, mesmo que o período dela já tenha um pagamento.
- **R11 Pagamento não é despesa** e não entra no resultado do mês. Vale, bonificação e desconto também não (D10; R8 e R9 da spec do caixa, `docs/planos/caixa-diario/02-spec.md:76-77`).
- **R12 Vale do caixa (Fase B).** Pendente = movimento `advance` deste profissional e desta unidade, com `occurred_on` até `to` e no máximo 366 dias antes de `to`, que não está em nenhuma linha de recibo. O desconto é sempre pelo valor inteiro do vale (D11, D12).
- **R13 Avulso (Fase B).** Pendente = `CommissionExtra` deste profissional com `paid_at` nulo e `date` até `to`. Só o avulso pendente pode ser removido.
- **R14 Vale descontado não sai do caixa (Fase B).** Remover do caixa um vale que está em um recibo: 409 `CASH_ADVANCE_SETTLED`. Desfaça o pagamento primeiro (D14).
- **R15 Origem (Fase C).** `outside` (padrão) ou `cashier`. Com `cashier`: exige caixa aberto e `net > 0`; grava um movimento `payout` de valor `net` no caixa aberto; saldo insuficiente não bloqueia (D15, D16). Esse movimento só nasce e só some pelo pagamento: não é lançado nem removido pela tela do caixa.
- **R16 Desfazer pagamento do caixa (Fase C).** Remove o movimento. Se o caixa dele está fechado: 409 `CASH_SESSION_CLOSED`, nada muda; reabra o caixa (D17).
- **R17 Ordem de travas:** agendamento → comanda → comissão → caixa → movimento do caixa. Nenhuma operação trava na ordem inversa (D18). As comissões são travadas **por id**, nunca por faixa de datas (D19).

### Domínio e pastas (D1)
- **`Domain/Finance`** (existente; dono do razão e do pagamento): `Models/` (`CommissionPayout`, `CommissionPayoutLine`; Fase B `CommissionExtra`), `Enums/` (`CommissionPayoutLineKind`, `CommissionPayoutSource`; Fase B `CommissionExtraKind`), `Support/CommissionPayoutTotals` (função pura), `Actions/`, `Data/`, `Exceptions/`, `Tests/{Unit,Feature}`. Sem rota nova em `Finance/Routes/api.php`. Importa só `Finance`, `Tenant`, `Shared` (hoje `Finance` não referencia `Cashier` nem `Team`, `00-mapa-codigo.md:118`, e continua assim).
- **`Domain/Orchestrator/CommissionPayout`** (novo): `Actions/`, `Data/`, `Controllers/CommissionPayoutController.php`, `Routes/api.php`, `Tests/Feature/`. Cruza `Finance`, `Team` (nome e unidade do profissional, permissão do barbeiro), `Identity` (papel) e, nas Fases B e C, `Cashier`. **Toda entrada HTTP do módulo fica aqui**, porque todas cruzam domínio (ADR 0001, item 3).
- **`Domain/Cashier`** (existente): Fase B, uma leitura (`ListStaffAdvances`); Fase C, um valor novo do enum e o total dele.
- **`Domain/Orchestrator/Cashier`** (existente): Fase B, a conferência em `RemoveCashMovement`; Fase C, a recusa do tipo `payout` em `AddCashMovement` e em `RemoveCashMovement`.
- **O pagamento que sai do caixa cruza `Finance` × `Cashier`** e por isso é do `Orchestrator`: a Action é `B/Orchestrator/CommissionPayout/Actions/PayCommissions.php`, que abre a transação, chama `Cashier\Actions\StoreCashMovement` e depois `Finance\Actions\StoreCommissionPayout`. O caminho inverso é `B/Orchestrator/CommissionPayout/Actions/UndoCommissionPayout.php` (`Finance\VoidCommissionPayout` e depois `Cashier\DeleteCashMovement`). `Finance` não importa `Cashier`; `Cashier` não importa `Finance`.
- `docs/arquitetura.md` ganha a linha do fluxo `Orchestrator/CommissionPayout`.

### Models e migrations (aditivas; datas posteriores a `2026_12_26_100100`, a última existente)
**Fase A**
- `commission_entries.paid_at`: `timestamp` anulável. É a coluna que o ADR 0004 previu para este módulo (`docs/adr/0004-comanda-dominio-sales.md:72`) e a **única** coluna nova na tabela do razão. Linhas existentes ficam com NULL. `CommissionEntry::$fillable` e `casts` ganham o campo (`B/Finance/Models/CommissionEntry.php:16-33`).
- `commission_payouts`: `id`; `tenant_id` (FK, cascata, como `2026_11_21_100000:59`); `staff_id` (inteiro grande sem sinal, **sem FK**: o recibo sobrevive ao profissional; padrão de `cash_movements.staff_id`, `2026_12_26_100000:53`); `staff_name` (string, foto do nome; `staff.name` é `string` sem limite próprio, `backend/database/migrations/2026_11_20_130000_create_team_staff_tables.php:18`); `from`, `to` (date, como `commission_closings`, `2026_11_21_100000:47-48`); `paid_on` (date); `source` (string 10, padrão `outside`); `cash_movement_id` (anulável, sem FK entre domínios); `commissions_in_cents`, `additions_in_cents`, `deductions_in_cents`, `net_in_cents` (inteiros sem sinal); `note` (120, anulável); `paid_by` (id de usuário, sem FK: `commission_closings.closed_by` tem FK com cascata, `:50`, e apagaria recibos junto com o usuário); `undone_at` (timestamp anulável), `undone_by` (anulável); timestamps. Índices `(tenant_id, paid_on, id)` (o cursor da lista) e `(tenant_id, staff_id, paid_on, id)`.
- `commission_payout_lines`: `id`; `tenant_id` (FK, cascata); `payout_id` (FK para `commission_payouts`, cascata); `kind` (string 12: `commission` | `bonus` | `discount` | `advance` | `cash_advance`); `commission_entry_id` (FK anulável para `commission_entries`, `nullOnDelete`, mesmo domínio, como `closing_id` em `:68`); `cash_movement_id` (anulável, sem FK entre domínios); `occurred_on` (date); `description` (60, anulável); `amount_in_cents` (sem sinal; o sinal vem do `kind`); timestamps. Únicas `(tenant_id, commission_entry_id)` e `(tenant_id, cash_movement_id)`: NULL não colide em MySQL nem em SQLite (fato já usado no repositório, citado em `docs/planos/caixa-diario/02-spec.md:33,211`). Índice `payout_id`.
- As colunas `source` e `cash_movement_id` nascem na Fase A com o padrão, para a Fase C não precisar de migration em tabela com dados (mesma escolha do item 7 da Fase A do caixa, `docs/planos/caixa-diario/02-spec.md:45`).

**Fase B**
- `commission_extras`: `id`; `tenant_id` (FK, cascata); `staff_id` (sem sinal, sem FK); `kind` (string 10: `bonus` | `discount` | `advance`); `amount_in_cents` (sem sinal); `description` (40); `date` (date); `paid_at` (timestamp anulável); `created_by`; timestamps. Índice `(tenant_id, staff_id, date, id)`.
- `commission_payout_lines.commission_extra_id`: FK anulável para `commission_extras`, `nullOnDelete`; única `(tenant_id, commission_extra_id)`.

**Fase C:** nenhuma migration. `cash_movements.kind` é `string(12)` (`2026_12_26_100000:50`) e o valor novo `payout` cabe.

Modelos novos com `BelongsToTenant`. Sem `softDeletes`. Inserção em lote das linhas preenche `tenant_id` à mão (o `insert()` em lote não passa pelo evento do modelo; a tarefa prova com o teste de isolamento do AC17).

### Actions
**Finance** (escrita: `AssertOwner::handle()` na primeira linha, padrão de `CloseCommissionPeriod.php:15-19`; nenhuma abre transação: quem abre é o `Orchestrator`, como em `B/Cashier/Actions/StoreCashMovement.php:15`):
- `ListPayableCommissionEntries` (profissional, `from`, `to` → lista de `PayableEntryData`): não pagas do período, por `date`, `id`. Uma consulta, pelo índice `commission_entries_staff_date_index` (`2026_11_21_100000:72`).
- `SumUnpaidCommissionBefore` (profissional, data → inteiro): soma das não pagas anteriores a `from`, para o aviso da prévia.
- `StoreCommissionPayout` (`StoreCommissionPayoutData` já resolvido → `CommissionPayoutData`), em ordem: lê os ids pagáveis sem trava; trava as comissões por `id IN (...)` com `lockForUpdate`; (Fase B) trava os avulsos escolhidos por id; calcula os totais com `CommissionPayoutTotals`; compara com `expected_net_in_cents` (R5); recusa vazio e negativo (R3); grava o recibo; grava as linhas em um `insert` só; marca `paid_at` com `UPDATE ... WHERE id IN (...) AND paid_at IS NULL` e confere que o número de linhas afetadas é o número de ids (senão `CommissionPayoutStaleException`, e a transação do chamador desfaz tudo); (Fase B) o mesmo para os avulsos. A violação de uma das únicas vira `CommissionPayoutStaleException` (padrão de `UniqueConstraintViolationException` → exceção de domínio, `docs/planos/caixa-diario/02-spec.md:155`).
- `VoidCommissionPayout` (id → `CommissionPayoutData` desfeito, com o `cash_movement_id` para o chamador): trava o recibo; já desfeito: `CommissionPayoutAlreadyUndoneException`; limpa `paid_at` das comissões das linhas (e dos avulsos); apaga as linhas; grava `undone_at`, `undone_by`.
- `FindCommissionPayout` (id, `staff_id` opcional para o recorte do barbeiro → `CommissionPayoutData` com linhas; 404), `ListCommissionPayouts` (período por `paid_on`, profissional opcional, cursor; `cursorPaginate` de 50, como `ListCashMovements.php:24,34`), `ListAllCommissionPayouts` (todos do tenant com as linhas, em 2 consultas; só para a exportação; `AssertOwner`, como `ListAllCommissionEntries.php:18`).
- `AssertAppointmentNotInClosedPeriod` (**editada**, assinatura igual): a leitura da comissão em `:16-22` passa a usar `lockForUpdate` (as duas chamadas já estão dentro de transação, `ReopenTab.php:58`, `ReopenAppointment.php:46`); se `paid_at` não é nulo, lança `CommissionPaidException` **antes** das conferências de período (`:23-37`). A exceção carrega `payout_id` e `paid_on`, lidos em uma consulta só no caminho da recusa.
- `CommissionEntryMapper` e `CommissionEntryData` ganham `paid_at` (`?string`, ISO 8601), no fim da lista de parâmetros, com padrão `null` (como `tab_id`, `CommissionEntryData.php:24`). `RecordCommissionEntry.php:52-63` monta o Data à mão e passa a informar `paid_at`.
- `Support/CommissionPayoutTotals::compute(int $commissions, int $bonuses, int $discounts, int $advances): CommissionPayoutTotalsData` (com `net` com sinal, para a regra do negativo ser testável sem banco).
- Fase B: `CreateCommissionExtra`, `DeleteCommissionExtra` (pago: `CommissionExtraSettledException`), `ListCommissionExtras` (profissional, período → lista com `paid_at`), `ListPayableCommissionExtras` (profissional, até → pendentes), `ListSettledCashAdvanceIds` (lista de ids de movimento → os que já estão em linha), `AssertCashAdvanceNotSettled` (id de movimento; leitura **com trava**, para enxergar o que já foi confirmado por outra transação; lança `CashAdvanceSettledException` com `payout_id` e `paid_on`).

**Cashier**
- Fase B: `ListStaffAdvances` (`staff_id`, `from`, `until`, ids opcionais, `lock: bool` → `DataCollection<CashMovementData>`): só `kind = advance`, só este tenant (o `TenantScope` do modelo; o `staff_id` não tem FK, então o filtro por tenant é a única garantia, AC32), por `occurred_on`, `id`. Com `lock`, lê por `id IN (...)` com `lockForUpdate`. É a leitura que a D10 do caixa previu (`docs/planos/caixa-diario/02-spec.md:330`).
- Fase C: `CashMovementKind::Payout = 'payout'` (`B/Cashier/Enums/CashMovementKind.php:9-12`); `CashSessionTotals::compute` subtrai o tipo novo e devolve `payouts_in_cents` (`B/Cashier/Support/CashSessionTotals.php:16-26`). `StoreCashMovement` e `DeleteCashMovement` servem como estão.

**Orchestrator/CommissionPayout** (toda Action de escrita abre a própria `DB::transaction`):
- `PreviewCommissionPayout` (`CommissionPayoutPreviewQueryData` → `CommissionPayoutPreviewData`): só a dona; `Team\FindStaffById` (404 fora do tenant; ativo ou não, removido ou não: quem saiu também recebe); comissões pagáveis; soma anterior; (B) `Cashier\ListStaffAdvances` menos `Finance\ListSettledCashAdvanceIds`, e `Finance\ListPayableCommissionExtras`; (C) `Cashier\FindOpenCashSession` sem trava, para `cashier_open`.
- `PayCommissions` (`PayCommissionsData` → `CommissionPayoutData`), dentro da transação e nesta ordem (R17): resolve o profissional; (C, origem `cashier`) trava o caixa aberto, sem caixa `CashSessionNotOpenException`; (B) lê os vales escolhidos com trava por id e confere que todos vieram, são deste profissional e não estão descontados, senão `CommissionPayoutStaleException`; (C) `Cashier\StoreCashMovement` com `kind = payout`, `amount = expected_net`, `staff_id`, `occurred_on` = hoje; `Finance\StoreCommissionPayout` com o nome do profissional, os vales já resolvidos e o `cash_movement_id`. Qualquer recusa desfaz tudo, o movimento do caixa inclusive.
- `UndoCommissionPayout` (id → `CommissionPayoutData`): `Finance\VoidCommissionPayout`; se o recibo tem `cash_movement_id`, `Cashier\DeleteCashMovement` (caixa fechado lança `CashSessionClosedException` e a transação desfaz o resto, R16).
- `ShowCommissionPayout` (id) e `ListCommissionPayoutHistory` (consulta): a dona vê todos; o barbeiro, só com `see_own_commission`, só os próprios, pela mesma resolução de `PresentCommissionReport.php:43-55` (`staff_id` de outro: `COMMISSION_FORBIDDEN`; recibo de outro: 404).
- Fase B: `AddCommissionExtra` (resolve o profissional no tenant), `RemoveCommissionExtra`, `ListStaffCommissionExtras`.

**Orchestrator/Cashier** (edições):
- Fase B, `RemoveCashMovement.php:29-40`: depois de `deleteMovement`, se o removido é `advance`, chama `Finance\AssertCashAdvanceNotSettled`; a exceção desfaz a remoção. Uma consulta a mais, só para vale.
- Fase C, `RemoveCashMovement`: se o removido é `payout`, lança `CashMovementOfPayoutException` (sem consulta). `AddCashMovementData.php:25-26`: regra que recusa `kind = payout` com 422.

**Não são editados:** `CloseTab`, `RecordTabLedger`, `RecordCommissionEntry` (só o Data de retorno), `RemoveCommissionEntry`, `ReopenTab`, `ReopenAppointment`, `CompleteAppointment`, `RecordTabPayment`, `CloseCommissionPeriod`, `ReopenCommissionPeriod`, `ShowMonthToDate`.

### Custo em consultas de cada integração
| Ponto | Hoje | Com o módulo | Por quê |
|---|---|---|---|
| `CloseTab` (tetos ≤ 15, `BT/Feature/QueryBudgetTest.php:524,547,613,644`) | — | **+0** | não é editado; a comissão nasce com `paid_at` nulo pelo padrão da coluna |
| "Concluir" de um toque | — | **+0** | idem |
| `RecordTabPayment` | — | **+0** | não conhece o módulo |
| `ReopenTab` / `ReopenAppointment`, comissão não paga | N | **+0** | a comissão já é lida em `AssertAppointmentNotInClosedPeriod.php:22`; só muda de leitura simples para leitura com trava |
| Reabrir com comissão paga | N | recusa, +1 | busca o recibo para a mensagem |
| `GET finance/commission/report` | sem teto | **+0**, e ganha teto | mesma consulta; uma coluna a mais |
| `RemoveCashMovement` (Fase B) | N | +0; **+1** se é vale | confere se o vale está em recibo |
| `AddCashMovement`, `GET cashier/current` | — | +0 | a soma por tipo já é agrupada |
| `finance/month-to-date` | sem teto | +0, não tocada | — |

Não há teto de consultas para reabrir comanda no `QueryBudgetTest` (nomes dos testes lidos em `BT/Feature/QueryBudgetTest.php:71-840`): a tarefa mede antes de editar e fixa o número (AC20).

### Concorrência e travas
- Dois pagamentos do mesmo profissional ao mesmo tempo: o segundo espera a trava das comissões por id, encontra `paid_at` preenchido, o `UPDATE` afeta menos linhas e ele recebe `COMMISSION_PAYOUT_STALE`. Por baixo, a única `(tenant_id, commission_entry_id)` impede a mesma comissão em dois recibos.
- Pagamento × reabrir comanda: quem reabre trava agendamento → comanda → comissão; quem paga trava só a comissão. Se a reabertura chega primeiro, a comissão some e o pagamento recebe `STALE`; se o pagamento chega primeiro, a reabertura lê `paid_at` e recebe `COMMISSION_PAID`.
- Pagamento × fechar comanda: a trava por id não segura faixa de datas, então o `INSERT` da comissão nova não espera o pagamento (D19). A comissão nova fica para o próximo recibo; se mudou o total da prévia, `STALE`.
- Pagamento × remover vale (Fase B): quem paga trava o vale por id antes de gravar a linha; quem remove trava o caixa, apaga o vale e só então lê as linhas com trava. Um dos dois perde com 409; nenhum recibo fica com vale inexistente.
- Pagamento pelo caixa (Fase C): o caixa é travado **antes** dos vales, igual a `RemoveCashMovement` (caixa → movimento, `DeleteCashMovement.php:21-29`).
- `lockForUpdate` é no-op em SQLite: os testes inspecionam a consulta, como a 0012 e a 0015 fizeram (`docs/planos/caixa-diario/02-spec.md:217`).

### Jobs, eventos, filas
Nenhum. Tudo síncrono e em transação (ADR 0001, item 4).

## 5. API

### Data (Spatie)
- Entradas (`Orchestrator/CommissionPayout/Data`):
  - `CommissionPayoutPreviewQueryData`: `staff_id` (obrigatório, inteiro ≥ 1); `from`, `to` (`Y-m-d`, `to ≥ from`, no máximo 366 dias pela regra `PeriodWithinOneYear`, como `CommissionReportQueryData.php:21-33`).
  - `PayCommissionsData`: `staff_id`, `from`, `to` (iguais); `expected_net_in_cents` (obrigatório, inteiro 0 a 100.000.000); `note` (opcional, ≤ 120). Fase B: `cash_advance_ids` e `extra_ids` (obrigatórios, listas de inteiros ≥ 1, distintos, até 200 cada; lista vazia vale). Fase C: `source` (obrigatório, enum `outside` | `cashier`). Sem valor padrão nas propriedades com regra: o laravel-data pula as regras de propriedade ausente que tem padrão (`B/Orchestrator/Cashier/Data/AddCashMovementData.php:20`).
  - `CommissionPayoutListQueryData`: `from`, `to` (período de `paid_on`, mesmo teto); `staff_id` opcional; `cursor` opcional.
  - Fase B: `CommissionExtraInputData` (`staff_id`; `kind` enum; `amount_in_cents` 1 a 10.000.000, o limite do movimento do caixa, `AddCashMovementData.php:28`; `description` 1 a 40; `date` `Y-m-d`, entre 366 dias antes e 366 dias depois do hoje da unidade); `CommissionExtraListQueryData` (`staff_id` obrigatório; `from`, `to`).
- Saídas:
  - `CommissionPayoutData` (`Finance/Data`): `id`, `staff_id`, `staff_name`, `from`, `to`, `paid_on`, `source`, `cash_movement_id`, `commissions_in_cents`, `additions_in_cents`, `deductions_in_cents`, `net_in_cents`, `note`, `created_at`, `undone_at`, `lines: ?DataCollection<CommissionPayoutLineData>` (nulo nos itens da lista, como `movements` no histórico do caixa, `docs/planos/caixa-diario/00-status.md:27`).
  - `CommissionPayoutLineData`: `id`, `kind`, `entry_id`, `extra_id`, `cash_movement_id`, `occurred_on`, `description`, `amount_in_cents`.
  - `CommissionPayoutPreviewData` (`Orchestrator`): `staff_id`, `staff_name`, `from`, `to`, `entries: DataCollection<PayableEntryData>` (`id`, `date`, `amount_in_cents`, `tab_id`, `booking_request_id`), `commissions_in_cents`, `unpaid_before_from_in_cents`, `net_in_cents`. Fase B: `cash_advances: DataCollection<PayableCashAdvanceData>` (`cash_movement_id`, `occurred_on`, `description`, `amount_in_cents`) e `extras: DataCollection<CommissionExtraData>`; `net_in_cents` passa a contar todos. Fase C: `cashier_open: bool`.
  - `CommissionPayoutPageData`: `items`, `next_cursor`.
  - Fase B: `CommissionExtraData` (`id`, `staff_id`, `kind`, `amount_in_cents`, `description`, `date`, `paid_at`, `created_at`).
- **Nomes das chaves (D27).** O `RedactMoneyForStaff` apaga, para o barbeiro sem `see_prices`, toda chave cujo nome termina em `_in_cents` ou contém `price`, `revenue`, `cost`, `total`, `amount` ou `commission` (`backend/app/Http/Middleware/RedactMoneyForStaff.php:117-128`), e está em todas as rotas da API (`backend/bootstrap/app.php:50`). Por isso nenhum identificador das respostas lidas pelo barbeiro tem essas palavras no nome: `entry_id` (não `commission_entry_id`), `extra_id`, `payout_id`.
- Nenhuma estrutura vira `array` solto: as listas de ids são `list<int>`, como `B/Finance/Data/BookingRequestIdsData.php:11-12`; todo o resto é Data (`.cursor/rules/02-backend.md:15`).

### Rotas
`auth:api` + `tenant`, prefixo `finance/commission`, arquivo `Orchestrator/CommissionPayout/Routes/api.php`, incluído por `require` em `backend/routes/api.php` antes da linha "Keep last" (`:42`). `whereNumber` nos ids. Sucesso devolve o Data, sem envelope; `POST` que devolve Data responde 201 (contrato do `ResponsableData`, registrado em `docs/planos/caixa-diario/00-status.md:165`).

| Fase | Método e caminho | Quem | Resposta |
|---|---|---|---|
| A | `GET finance/commission/payouts/preview?staff_id=&from=&to=` | dona | `CommissionPayoutPreviewData` |
| A | `POST finance/commission/payouts` | dona | `CommissionPayoutData` (com linhas) |
| A | `GET finance/commission/payouts?from=&to=&staff_id=&cursor=` | dona; barbeiro com `see_own_commission` (só os dele) | `CommissionPayoutPageData` |
| A | `GET finance/commission/payouts/{id}` | idem | `CommissionPayoutData` (com linhas) |
| A | `POST finance/commission/payouts/{id}/undo` | dona | `CommissionPayoutData` (desfeito) |
| A | `GET finance/commission/report` (existente) | como hoje | cada entrada ganha `paid_at` |
| B | `GET finance/commission/extras?staff_id=&from=&to=` | dona | lista de `CommissionExtraData` |
| B | `POST finance/commission/extras` | dona | `CommissionExtraData` |
| B | `DELETE finance/commission/extras/{id}` | dona | sem corpo |

`RedactMoneyForStaff::ALLOWED_PATHS` (`:34-41`) ganha, para `see_own_commission`: em `api/finance/commission/payouts`, `items.*.commissions_in_cents`, `items.*.additions_in_cents`, `items.*.deductions_in_cents`, `items.*.net_in_cents`; em `api/finance/commission/payouts/{id}`, os quatro totais na raiz e `lines.*.amount_in_cents`. O recibo não leva base, percentual nem ajuste, então "só o valor final" e "tudo" veem o mesmo recibo (D7).

Erros novos (exceção de domínio com `getErrorCode`/`getHttpStatus`, em `Finance/Exceptions`): `COMMISSION_PAID` 409 (`data` = `{payout_id, paid_on}`), `COMMISSION_PAYOUT_NOT_FOUND` 404, `COMMISSION_PAYOUT_STALE` 409, `COMMISSION_PAYOUT_EMPTY` 422, `COMMISSION_PAYOUT_NEGATIVE` 422, `COMMISSION_PAYOUT_ALREADY_UNDONE` 409. Fase B: `COMMISSION_EXTRA_NOT_FOUND` 404, `COMMISSION_EXTRA_SETTLED` 409, `CASH_ADVANCE_SETTLED` 409 (`data` = `{payout_id, paid_on}`). Fase C: `CASH_MOVEMENT_OF_PAYOUT` 409 (em `Orchestrator/Cashier`). Reusados: `OWNER_REQUIRED` 403, `COMMISSION_FORBIDDEN` (`B/Finance/Exceptions/CommissionForbiddenException.php:18`), `STAFF_NOT_FOUND` 404, `CASH_SESSION_NOT_OPEN` 409, `CASH_SESSION_CLOSED` 409, `VALIDATION_FAILED` 422, `UNAUTHENTICATED` 401. Nenhuma rota pública: sem `throttle` novo e sem cache da página pública a invalidar.

### Teto de consultas das rotas novas (G7)
Calculado pela leitura do desenho, **não medido**. A tarefa mede; se o medido passar do teto, ela para e volta ao projetista (não sobe o número sozinha). Todo teto vem junto de uma igualdade entre volume pequeno e grande.

| Rota | Igualdade exigida | Teto Fase A | Fase B | Fase C |
|---|---|---|---|---|
| `GET payouts/preview` | 1 e 50 comissões (B: 1 e 20 vales) | ≤ 10 | ≤ 13 | ≤ 14 |
| `POST payouts` | 1 e 50 comissões | ≤ 14 | ≤ 18 | ≤ 20 |
| `GET payouts` | 1 e 30 recibos, dona e barbeiro | ≤ 8 | = | = |
| `GET payouts/{id}` | 1 e 50 linhas, dona e barbeiro | ≤ 8 | = | = |
| `POST payouts/{id}/undo` | 1 e 50 linhas | ≤ 12 | ≤ 13 | ≤ 16 |
| `GET finance/commission/report` | 1 e 50 comissões | o medido hoje, fixado | = | = |
| `GET extras` | 1 e 30 avulsos | — | ≤ 8 | = |

## 6. Telas
Nenhuma rota de menu nova e nenhum componente novo em `components/ui`. O módulo entra na tela de comissão que já existe (D25).

- **Telas e rotas** (pasta `F/Domain/Finance/Commission`, espelha o backend):
  - `/painel/comissao` (`F/router.ts:150-153`, sem mudança de `meta`) → `CommissionView.vue`: a dona ganha a aba "Pagamentos" depois de "Relatório" (`CommissionView.vue:33-41`); o barbeiro com `see_own_commission` passa a ter duas abas, "Relatório" e "Pagamentos" (hoje o `BaseTabs` só aparece para a dona, `:68`). Sem a permissão, nada muda e nada é pedido (`:27,66`).
  - `/painel/comissao/pagamentos/:id(\\d+)`, `name: 'commission-payout'`, `meta: { requiresAuth: true, reportScreen: true }` → `CommissionPayoutView.vue` (o recibo).
- **Arquivos novos:** `commissionPayout.model.ts`, `commissionPayout.api.ts` (`snake_case` ↔ `camelCase`), `commissionPayout.store.ts` (com `clear()` e descarte de resposta atrasada, como `F/Domain/Cashier/cashier.store.ts`), `CommissionPayoutsPanel.vue` (aba), `CommissionPayoutForm.vue` (profissional, período, prévia, confirmar), `CommissionPayoutList.vue`, `CommissionPayoutView.vue`, `__tests__/fakeCommissionPayoutApi.ts` e os testes. Fase B: `CommissionExtrasPanel.vue`.
- **Editar:** `F/router.ts`; `CommissionView.vue`; `CommissionReportPanel.vue` (`:102-105,126-129`); `commission.model.ts` e `commission.api.ts` (`paidAt`); `F/Domain/Tenant/organization.store.ts` (`reloadUnitData`, `:111-120`: limpar o store novo **e** o `commission.store`, que hoje não é limpo ali); `F/App.vue` (limpar na saída da conta, como o caixa, `:46`); `F/i18n/pt-BR.ts`; `F/types/apiErrorCode.ts`; `F/composables/useApiErrors.ts` (códigos novos e o leitor `paidOn`, ao lado de `businessDate`, `:109`); `F/Domain/Sales/TabView.vue` (`:95`: passar a data de `COMMISSION_PAID`). Fase B: `F/i18n/pt-BR.ts:480` (texto do vale). Fase C: `F/Domain/Cashier/` (`CashierView.vue:57-60`, `CashSessionView.vue:47-50`, `CashMovementSheet.vue:42`, `cashier.model.ts`, `cashier.api.ts`).
- **Aba "Pagamentos" (dona).** Um `BaseCard` com `SelectField` do profissional (todos os membros de `useTeamStore`, ativos ou não, como o relatório, `CommissionReportPanel.vue:30-33`; quem saiu também recebe) e os campos "De" e "Até" (`TextField type="date"`, período inicial = mês atual, como `:22-24`); botão "Ver o que há a pagar". A prévia aparece abaixo, em outro `BaseCard`: nome, número de comissões e soma, o aviso de comissões anteriores ao período (quando `unpaid_before_from_in_cents` > 0), o total em destaque (`MetricCard tone="accent"`), "Observação (opcional)" e "Registrar pagamento". A confirmação é o padrão inline de dois botões ("Registrar" / "Desistir", como `F/Domain/Cashier/CashMovementRow.vue:23,51-61`), sem `window.confirm`. Depois de registrar: mensagem `role="status"` com "Ver recibo", e a lista abaixo recarrega. `COMMISSION_PAYOUT_STALE`: a mensagem aparece e a prévia é pedida de novo.
- **Lista de pagamentos.** `ul` com `divide-y` (não há componente de tabela; padrão de `F/Domain/Cashier/CashSessionView.vue:191`): nome, período, "Pago em {data}", total; "Desfeito" em texto (não há selo; padrão do "Fechado", `CommissionReportPanel.vue:128`); cada item é um link para o recibo; "Carregar mais" enquanto houver `next_cursor`. Para o barbeiro, a mesma lista, sem o formulário e sem o nome.
- **Recibo.** Cabeçalho ("Pagamento nº {id}", profissional, período, "Pago em {data}", origem na Fase C); linhas em `<dl>`/`ul`, cada uma com rótulo de texto, data e valor com sinal (`+` ou `−`) em `text-ink`, sem depender de cor (mesma regra do caixa, `docs/planos/caixa-diario/02-spec.md:232`); totais (comissões, bonificações, descontos e vales, total pago); observação. Só a dona vê "Desfazer pagamento", com confirmação inline. Recibo desfeito: aviso `role="status"` com a data e só os totais.
- **Relatório.** Em cada comissão paga, "Pago em {data}" no lugar onde hoje aparece "Fechado" (as duas linhas convivem, `CommissionReportPanel.vue:126-129`); abaixo do total do período, "A pagar" e "Já pago", somados no front a partir das entradas (`computed`).
- **Fase B.** Na prévia, as seções "Vales do caixa" e "Bonificações, descontos e vales": cada linha com um `ToggleSwitch` ligado por padrão e rótulo acessível com tipo, valor e data; o total recalcula ao ligar ou desligar; se ficar negativo, o botão fica desabilitado e o texto diz o que fazer. Abaixo do formulário, o painel "Bonificações, descontos e vales" (`CommissionExtrasPanel.vue`): `ChoiceChips` do tipo (com `label`), valor (`TextField inputmode="decimal"`), data, descrição, "Lançar"; lista dos pendentes do profissional escolhido com "Remover" (dois toques).
- **Fase C.** Na prévia, `ChoiceChips` "De onde sai o dinheiro" ("Por fora" / "Do caixa aberto"); sem caixa aberto, a segunda opção fica desabilitada e o texto explica. Nas telas do caixa, o tipo novo aparece com rótulo próprio nas linhas, nos totais e no filtro do histórico; entra em "Saídas"; **não** aparece em "Novo movimento" (`CashMovementSheet.vue:42` lista todos os valores do enum: passa a filtrar).
- **Erro de reabertura.** As telas que hoje traduzem `COMMISSION_PERIOD_CLOSED` ao reabrir (`F/Domain/Sales/TabView.vue:95,269`; a da agenda não foi conferida) mostram `COMMISSION_PAID` com a data.
- **Estados:** carregando (`role="status"`); vazio (nada a pagar; nenhum pagamento no período; nenhum avulso); erro de carga com "Tentar de novo"; erro de ação em `role="alert"` (padrão de `CommissionReportPanel.vue:85`); sucesso. 375 px primeiro, sem rolagem horizontal, `pb-28` para o menu flutuante (como no caixa, `docs/planos/caixa-diario/02-spec.md:235`).
- **Troca de unidade.** `reloadUnitData` limpa os stores; a aba recarrega ao mudar a unidade ativa; o recibo volta para `/painel/comissao` (o id é de outra unidade); resposta atrasada da unidade anterior é descartada (mesma regra da D22 do caixa).
- **"Hoje".** A data de pagamento vem da API (`paid_on`). O período inicial do formulário usa o relógio do aparelho, como o relatório já faz (`CommissionReportPanel.vue:22`); é só um valor inicial de filtro.
- **Componentes novos de DS:** nenhum. Tabela, selo e confirmação seguem como padrão inline; se o dono quiser os componentes, é tarefa própria do design system (`linkcut-evoluir-design-system`), fora deste módulo.

### Textos de UI (pt-BR; chaves `commission.*`, salvo indicação)
| Chave | Texto |
|---|---|
| `subtitle` (existente, texto novo) | Defina quanto cada barbeiro recebe, acompanhe o relatório e registre os pagamentos. |
| `tabs.payouts` | Pagamentos |
| `report.paid` / `report.unpaidTotal` / `report.paidTotal` | Pago em {date} / A pagar: {amount} / Já pago: {amount} |
| `payouts.intro` | Escolha o barbeiro e o período para ver o que há a pagar. O linkcut registra o pagamento e guarda o recibo; ele não transfere dinheiro. |
| `payouts.staff` / `payouts.staffPlaceholder` | Barbeiro / Escolha o barbeiro |
| `payouts.preview` / `payouts.previewTitle` | Ver o que há a pagar / A pagar a {name} |
| `payouts.commissions` / `payouts.net` | Comissões ({count}) / Total a pagar |
| `payouts.olderHint` | Há {amount} em comissões anteriores a {date} ainda não pagas. |
| `payouts.empty` | Nada a pagar a este barbeiro neste período. |
| `payouts.note` / `payouts.pay` | Observação (opcional) / Registrar pagamento |
| `payouts.confirm` / `payouts.confirmSubmit` / `payouts.cancel` | Registrar o pagamento de {amount} a {name}? / Registrar / Desistir |
| `payouts.done` / `payouts.viewReceipt` | Pagamento registrado. / Ver recibo |
| `payouts.listTitle` / `payouts.listEmpty` / `payouts.loadMore` | Pagamentos registrados / Nenhum pagamento registrado neste período. / Carregar mais |
| `payouts.item` / `payouts.paidOn` / `payouts.undone` | {from} a {to} / Pago em {date} / Desfeito |
| `payouts.loading` / `payouts.loadFailed` / `payouts.retry` | Carregando os pagamentos / Não foi possível carregar os pagamentos. / Tentar de novo |
| `receipt.title` / `receipt.number` / `receipt.back` | Recibo de pagamento / Pagamento nº {id} / Voltar |
| `receipt.period` / `receipt.paidOn` | Período: {from} a {to} / Pago em {date} |
| `receipt.lineCommission` / `receipt.lineBonus` / `receipt.lineDiscount` / `receipt.lineAdvance` / `receipt.lineCashAdvance` | Comissão de {date} / Bonificação / Desconto / Vale / Vale do caixa |
| `receipt.commissions` / `receipt.additions` / `receipt.deductions` / `receipt.net` | Comissões / Bonificações / Descontos e vales / Total pago |
| `receipt.undo` / `receipt.undoConfirm` / `receipt.undoSubmit` / `receipt.undoCancel` | Desfazer pagamento / Desfazer este pagamento? As comissões voltam a ficar a pagar. / Desfazer / Desistir |
| `receipt.undoneOn` | Pagamento desfeito em {date}. O que estava neste recibo voltou a ficar a pagar. |
| `payouts.cashAdvances` / `payouts.extras` (Fase B) | Vales do caixa / Bonificações, descontos e vales |
| `payouts.includeLabel` (Fase B) | Incluir {kind} de {amount}, de {date} |
| `payouts.negative` (Fase B) | Os descontos passam do que há a pagar. Desligue um vale ou um desconto. |
| `extras.title` / `extras.intro` (Fase B) | Bonificações, descontos e vales / Lance um valor avulso. Ele entra no próximo pagamento do barbeiro. |
| `extras.kind` / `extras.kindBonus` / `extras.kindDiscount` / `extras.kindAdvance` (Fase B) | Tipo / Bonificação / Desconto / Vale por fora do caixa |
| `extras.amount` / `extras.date` / `extras.description` / `extras.add` (Fase B) | Valor / Data / Descrição / Lançar |
| `extras.advanceHint` (Fase B) | Vale pago com o dinheiro da gaveta se lança no Caixa e já aparece aqui. |
| `extras.empty` / `extras.remove` / `extras.removeConfirm` (Fase B) | Nenhum lançamento pendente. / Remover {kind} de {amount} / Remover este lançamento? |
| `cashier.movement.advanceHint` (existente, texto novo; Fase B) | Registra a saída do dinheiro. O vale entra como desconto no próximo pagamento de comissão do profissional. |
| `payouts.source` / `payouts.sourceOutside` / `payouts.sourceCashier` (Fase C) | De onde sai o dinheiro / Por fora / Do caixa aberto |
| `payouts.cashierClosedHint` (Fase C) | Não há caixa aberto. Abra o caixa para pagar com o dinheiro da gaveta. |
| `receipt.sourceOutside` / `receipt.sourceCashier` (Fase C) | Pago por fora do caixa / Pago com o dinheiro do caixa |
| `cashier.kind.payout` (Fase C) | Pagamento de comissão |
| `errors.api.commissionPaid` | A comissão deste atendimento foi paga em {date}. Desfaça o pagamento em Comissão, aba Pagamentos, antes de reabrir. |
| `errors.api.commissionPayoutStale` | Os valores mudaram desde a última consulta. Confira de novo antes de registrar. |
| `errors.api.commissionPayoutEmpty` / `errors.api.commissionPayoutNegative` | Não há nada a pagar neste período. / Os descontos passam do que há a pagar. |
| `errors.api.commissionPayoutNotFound` / `errors.api.commissionPayoutAlreadyUndone` | Pagamento não encontrado. / Este pagamento já foi desfeito. |
| `errors.api.commissionExtraNotFound` / `errors.api.commissionExtraSettled` (Fase B) | Lançamento não encontrado. / Este lançamento já entrou em um pagamento. Desfaça o pagamento primeiro. |
| `errors.api.cashAdvanceSettled` (Fase B) | Este vale já foi descontado no pagamento de {date}. Desfaça o pagamento primeiro. |
| `errors.api.cashMovementOfPayout` (Fase C) | Este movimento é de um pagamento de comissão. Desfaça o pagamento em Comissão, aba Pagamentos. |

"De" e "Até" reaproveitam `commission.report.from` e `commission.report.to` (`F/i18n/pt-BR.ts:1697-1698`).

## 7. Riscos e critérios de aceite

### Riscos
- **Rk1 "Pago" é só registro.** Nada prova que o dinheiro saiu (seção 1). Mitigação: o texto `payouts.intro`; pelo caixa (Fase C) a saída fica no saldo previsto.
- **Rk2 MySQL.** Travas por id, leitura com trava e únicas com NULL só rodam em SQLite na suíte. A ordem de travas da R17 não foi provada em MySQL; entra no roteiro `docs/planos/comanda/08-roteiro-mysql-travas.md` (citado em `docs/planos/caixa-diario/00-status.md:179`).
- **Rk3 Testes com JSON exato.** `paid_at` nas entradas do relatório e, na Fase C, `payouts_in_cents` no caixa mudam respostas conferidas por `assertExactJson` (aconteceu na T11 do caixa, `docs/planos/caixa-diario/00-status.md:85-86`). A tarefa acrescenta a chave; não afrouxa asserção.
- **Rk4 Vale maior que a comissão.** Recusado por inteiro (D12). Contorno: pagar um período maior, ou desligar o vale e lançar um desconto menor. O saldo devedor está em "Fora do MVP".
- **Rk5 Vales anteriores ao módulo.** Todo vale lançado desde 28/12 aparece como pendente no primeiro pagamento, mesmo que já acertado à mão (o texto da tela dizia isso, `F/i18n/pt-BR.ts:480`). A dona desliga; ele volta a aparecer por até 366 dias. Quantos vales reais existem em produção: não verificado.
- **Rk6 Profissional apagado de verdade.** `commission_entries.staff_id` tem FK com cascata para `staff` (`2026_11_21_100000:61`): apagar a linha do profissional apagaria comissões pagas; as linhas do recibo ficam (com `commission_entry_id` nulo) e o recibo também. Se existe exclusão física de profissional: não verificado (a remoção conhecida é por `removed_at`).
- **Rk7 Desfazer apaga as linhas.** O detalhe de um recibo desfeito fica só no log estruturado. Aceito (D8).
- **Rk8 Arquivos em comum com tarefas em andamento** (0015 T14, 0012 T13 e T15): `F/i18n/pt-BR.ts`, `F/types/apiErrorCode.ts`, `F/composables/useApiErrors.ts`, `backend/routes/api.php`, `ExportBarbershopData.php`, `RedactMoneyForStaff.php`, `AssertAppointmentNotInClosedPeriod.php` (se a 0012 T13 o edita: não verificado). Só acréscimos; a rotina executa uma tarefa por vez e relê antes de editar.
- **Rk9 Espera de trava.** Reabrir uma comanda enquanto um pagamento do mesmo profissional está gravando espera alguns milissegundos. Fechar comanda e concluir não esperam (D19).
- **Rk10 "Filial anterior".** Continua mostrando ao barbeiro que mudou de unidade as comissões sem período fechado, pagas ou não (`B/Finance/Actions/ListOpenCommissionEntries.php:26-28`). Não muda no MVP (D30).
- **Rk11 Recibo do barbeiro por `staff_id` da unidade.** Quem foi transferido vê os recibos da unidade onde está; os da unidade antiga, não. Aceito no MVP.
- Não verificado: a tela da agenda que desfaz a conclusão e como ela mostra o erro; `F/App.vue` limpando o `commission.store` na saída; `CommissionAdjustmentsPanel`, `CommissionRulesPanel` e `CommissionSimulator` (não lidos, não tocados); `FindStaffByUserInCurrentUnit` (existe em `B/Team/Actions/`, não lido); se a API restringe gorjeta por papel; o número de consultas de hoje de `finance/commission/report` e de reabrir comanda; nada foi executado nem medido em navegador (G8).

### Critérios de aceite
Cada AC aponta o teste previsto. `Fin` = `B/Finance/Tests`, `OPay` = `B/Orchestrator/CommissionPayout/Tests/Feature`, `Cx` = `B/Cashier/Tests`, `OCx` = `B/Orchestrator/Cashier/Tests/Feature`, `Tab` = `B/Orchestrator/Tab/Tests/Feature`, `FCo` = `F/Domain/Finance/Commission/__tests__`, `FCx` = `F/Domain/Cashier/__tests__`. PHPUnit 11 e Vitest, AAA.

#### Fase A — backend
- **AC1** Migration aditiva: `commission_entries.paid_at` anulável; as linhas existentes sobrevivem com NULL e o relatório as devolve com `paid_at: null`. Teste: `Fin/Feature/CommissionPayoutSchemaTest` › `test_existing_entries_survive_unpaid`.
- **AC2** Dado a dona e um profissional desta unidade com comissões pagas e não pagas, quando pede `GET payouts/preview` com `staff_id`, `from` e `to`, então recebe só as não pagas dele com `date` no período (por data e id), `commissions_in_cents`, `net_in_cents`, `staff_name` e `unpaid_before_from_in_cents` = soma das não pagas anteriores a `from`; comissão de outro profissional nunca vem. Teste: `OPay/CommissionPayoutPreviewTest` › `test_preview_lists_the_unpaid_entries_of_the_staff_in_the_period`, `::test_preview_reports_older_unpaid_commissions`.
- **AC3** `from` depois de `to`, data inválida, período maior que 366 dias ou `staff_id` ausente: 422. Profissional inexistente ou de outro tenant: 404 `STAFF_NOT_FOUND`. Profissional desativado ou removido **desta** unidade é aceito. Teste: `CommissionPayoutPreviewTest` › `test_invalid_query_is_rejected`, `::test_staff_of_another_unit_is_not_found`, `::test_a_barber_who_left_can_still_be_paid`.
- **AC4** Dado a prévia, quando a dona envia `POST payouts` com `staff_id`, `from`, `to`, `expected_net_in_cents` e `note`, então 201 e nasce 1 recibo com `paid_on` = hoje da unidade (fuso diferente do servidor, relógio perto da virada), `paid_by` = usuário, `staff_name`, `source = outside`, os quatro totais, e uma linha `commission` por comissão (com `commission_entry_id`, `occurred_on` = data da comissão e o valor); só essas comissões ficam com `paid_at`. Teste: `OPay/CommissionPayoutPayTest` › `test_owner_pays_the_unpaid_entries_of_the_period`, `::test_paid_on_is_the_unit_today`, `::test_entries_outside_the_period_stay_unpaid`.
- **AC5** O total segue a R3, em centavos, para qualquer mistura de tipos, e o negativo é detectável. Teste: `Fin/Unit/CommissionPayoutTotalsTest` › `test_net_adds_and_subtracts_each_kind`, `::test_net_may_come_out_negative`.
- **AC6** Se o total calculado na hora difere de `expected_net_in_cents`: 409 `COMMISSION_PAYOUT_STALE`. Se não há linha nenhuma: 422 `COMMISSION_PAYOUT_EMPTY`. Nos dois casos nada é gravado e nenhuma comissão muda. Teste: `CommissionPayoutPayTest` › `test_a_changed_total_is_refused`, `::test_nothing_to_pay_is_refused`.
- **AC7** Uma comissão entra em um recibo só: repetir o mesmo `POST` é recusado e fica 1 recibo; o banco recusa duas linhas para a mesma comissão no mesmo tenant; o pagamento lê as comissões por `id IN (...)` com `lockForUpdate` dentro de transação (o teste inspeciona a consulta) e não usa trava por faixa de datas. Teste: `CommissionPayoutPayTest` › `test_paying_twice_leaves_one_payout`; `Fin/Feature/CommissionPayoutUniqueTest` › `test_database_refuses_the_same_entry_in_two_payouts`; `Fin/Feature/CommissionPayoutConcurrencyTest` › `test_entries_are_locked_by_id_inside_a_transaction`.
- **AC8** `GET payouts/{id}` devolve o recibo com as linhas por `occurred_on` e id e os totais **gravados** (mudar depois uma regra, um ajuste ou o nome do profissional não muda a resposta). Teste: `OPay/CommissionPayoutShowTest` › `test_receipt_keeps_the_recorded_values`.
- **AC9** `GET payouts?from=&to=&staff_id=&cursor=` devolve os recibos com `paid_on` no período, do mais novo ao mais antigo, em fatias de 50 por cursor (`items` sem linhas, `next_cursor`), com o filtro de profissional quando informado; a segunda fatia continua sem repetir nem pular; período inválido ou maior que 366 dias: 422. Teste: `OPay/CommissionPayoutListTest` › `test_lists_the_payouts_of_the_period`, `::test_list_is_sliced_by_cursor`, `::test_invalid_period_is_rejected`.
- **AC10** Dado um recibo, quando a dona envia `POST payouts/{id}/undo`, então o recibo ganha `undone_at` e `undone_by` e mantém os totais; as linhas são apagadas; as comissões voltam a `paid_at` nulo e reaparecem na prévia; a lista continua mostrando o recibo. Desfazer de novo: 409 `COMMISSION_PAYOUT_ALREADY_UNDONE`, nada muda. Depois de desfazer, as mesmas comissões podem ser pagas em um recibo novo. Teste: `OPay/CommissionPayoutUndoTest` › `test_undo_frees_the_entries_and_keeps_the_payout`, `::test_undoing_twice_is_refused`, `::test_entries_can_be_paid_again_after_undo`.
- **AC11** Dado uma comanda fechada cuja comissão está paga, quando a dona reabre a comanda ou desfaz a conclusão do atendimento, então 409 `COMMISSION_PAID` com `data` = `{payout_id, paid_on}` e nada muda (receita, comissão, comanda e agendamento). Com período fechado **e** comissão paga, o erro é `COMMISSION_PAID`. Depois de desfazer o pagamento, a reabertura funciona como hoje. Vale também para o atendimento concluído antes da comanda existir (sem `tab_id`). Teste: `Tab/ReopenThroughTabTest` › `test_reopening_a_tab_with_a_paid_commission_is_refused`, `::test_paid_comes_before_the_closed_period`, `::test_after_undoing_the_payout_the_tab_reopens`; `B/Orchestrator/CompleteAppointment/Tests/Feature/ReopenPaidCommissionTest` › `test_legacy_appointment_with_a_paid_commission_is_refused`.
- **AC12** A reabertura lê a comissão com `lockForUpdate` depois de travar o agendamento e a comanda (ordem conferida na lista de consultas); com a comissão não paga, reabrir faz o mesmo número de consultas que antes deste módulo. Teste: `ReopenThroughTabTest` › `test_the_commission_is_locked_after_the_tab`; `BT/Feature/QueryBudgetTest` › `test_reopening_a_tab_costs_the_same_as_before_commission_payouts` (o número é medido antes da edição e fixado).
- **AC13** Condição de ouro: com um recibo já registrado para o profissional no mesmo período, o "Concluir" de um toque, o fechamento da comanda e o registro de pagamento de cliente devolvem a mesma resposta e fazem o mesmo número de consultas; a comissão nova nasce com `paid_at` nulo; nenhuma dessas operações lê `commission_payouts`. Teste: `Tab/CompleteParityTest` (existente, sem alterar asserts); `Tab/CompleteThroughTabTest` › `test_completion_ignores_commission_payouts`; `QueryBudgetTest` › os quatro tetos de fechamento (`:506-644`), verdes sem alterar asserts.
- **AC14** `GET finance/commission/report` traz `paid_at` em cada entrada (nulo ou a data e hora), para a dona e para o barbeiro nas visões "tudo" e "só o valor final"; o resto da resposta não muda. Teste: `B/Orchestrator/CommissionReport/Tests/Feature/CommissionReportTest` › `test_entries_tell_when_they_were_paid`; `CommissionViewTest` › `test_final_view_keeps_the_paid_date`.
- **AC15** Barbeiro da equipe recebe 403 `OWNER_REQUIRED` em `payouts/preview`, `POST payouts` e `payouts/{id}/undo`, e nada é lido nem gravado. Com `see_own_commission`, ele lista e abre **só** os próprios recibos: `staff_id` de outro na lista dá 403 `COMMISSION_FORBIDDEN`; recibo de outro dá 404 `COMMISSION_PAYOUT_NOT_FOUND`. Sem a permissão: 403 `COMMISSION_FORBIDDEN`. Sem login: 401. Teste: `OPay/CommissionPayoutPermissionTest` › `test_team_barber_cannot_pay_preview_or_undo` (provedor com as rotas), `::test_barber_sees_only_the_own_payouts`, `::test_barber_without_the_permission_is_refused`, `::test_routes_require_authentication`.
- **AC16** O barbeiro sem `see_prices` e com `see_own_commission` recebe os valores do próprio recibo (os quatro totais e o valor de cada linha) nas duas rotas de leitura, e nenhum identificador vem apagado (`id`, `entry_id`, `staff_id`). Teste: `CommissionPayoutPermissionTest` › `test_barber_without_see_prices_still_gets_the_amounts_of_the_own_payout`.
- **AC17** Isolamento: usuário do tenant A recebe 404 em toda rota com `{id}` de recibo do tenant B; prévia, lista e relatório nunca trazem dado de B; pagar no tenant A não marca comissão de B com o mesmo `staff_id` numérico; os modelos novos são escopados por tenant e as linhas gravadas em lote levam o `tenant_id` certo. Teste: `OPay/CommissionPayoutIsolationTest` › `test_other_tenant_payout_is_not_found`, `::test_paying_never_touches_another_tenant`; `Fin/Feature/CommissionPayoutTenantTest` › `test_models_are_scoped_by_tenant`, `::test_bulk_lines_carry_the_tenant`.
- **AC18** `ArchitectureTest` verde sem alteração: `Finance` importa só `Finance`, `Tenant` e `Shared`; nada fora do `Orchestrator` importa o `Orchestrator`. Teste: `BT/Feature/ArchitectureTest.php` (existente).
- **AC19** A exportação da barbearia traz, dentro de `commission`, a chave nova `payouts` com os recibos e as linhas só do tenant atual, com o mesmo número de consultas para 1 ou 30 recibos; excluir a barbearia remove recibos e linhas dela e deixa os de outro tenant. Teste: `B/Orchestrator/BarbershopAccount/Tests/Feature/BarbershopAccountTest` › `test_export_includes_the_commission_payouts_of_this_barbershop_only`, `::test_deleting_the_barbershop_removes_its_commission_payouts`; `QueryBudgetTest` › `test_the_barbershop_export_takes_the_same_queries_whatever_the_commission_payouts`.
- **AC20** Orçamento (tabela da seção 5): prévia com 1 ou 50 comissões, mesma contagem e ≤ 10; pagar com 1 ou 50, mesma contagem e ≤ 14; lista com 1 ou 30 recibos, mesma contagem e ≤ 8, para a dona e para o barbeiro; recibo com 1 ou 50 linhas, mesma contagem e ≤ 8; desfazer com 1 ou 50 linhas, mesma contagem e ≤ 12; `finance/commission/report` com 1 ou 50 comissões, mesma contagem (primeiro teto dessa rota). Teste: `QueryBudgetTest` › `test_commission_payout_preview_takes_the_same_queries_whatever_the_entries`, `::test_paying_commissions_takes_the_same_queries_whatever_the_entries`, `::test_commission_payout_list_takes_the_same_queries_whatever_the_count`, `::test_commission_payout_receipt_takes_the_same_queries_whatever_the_lines`, `::test_undoing_a_commission_payout_takes_the_same_queries_whatever_the_lines`, `::test_commission_report_takes_the_same_queries_whatever_the_entries`.

#### Fase A — frontend
- **AC21** A dona vê a aba "Pagamentos" depois de "Relatório"; o barbeiro com a permissão vê as abas "Relatório" e "Pagamentos" (`BaseTabs` com os painéis `tabpanel`); o barbeiro sem a permissão continua vendo só o aviso, e nenhuma rota de pagamento é pedida. Teste: `FCo/CommissionView.test.ts` › `shows the payouts tab to the owner`, `shows report and payouts to a barber with the permission`, `asks for no payout without the permission`.
- **AC22** No relatório, a comissão paga mostra "Pago em {data}" em texto; abaixo do total aparecem "A pagar" e "Já pago"; "Fechado" continua aparecendo quando há período fechado. Teste: `CommissionView.test.ts` › `tells which entries were paid and the two totals`.
- **AC23** Na aba, a dona escolhe o profissional (a lista traz também quem está desativado ou removido) e o período e pede a prévia; a prévia mostra o nome, a quantidade e a soma das comissões, o total a pagar e, quando houver, o aviso de comissões anteriores; "Registrar pagamento" pede um segundo toque em "Registrar" (com "Desistir"), sem `window.confirm`; depois de registrar aparece "Pagamento registrado." com "Ver recibo" e a lista recarrega; nada a pagar mostra o vazio e nenhum botão de registrar; `COMMISSION_PAYOUT_STALE` aparece traduzido e a prévia é pedida de novo; os demais erros da API aparecem traduzidos e o formulário continua preenchido. Teste: `FCo/CommissionPayoutForm.test.ts` › `shows what there is to pay`, `warns about older unpaid commissions`, `registers after confirming`, `shows the empty state`, `reloads the preview when the total changed`, `shows the translated API error`.
- **AC24** A lista mostra período, "Pago em {data}" e total de cada recibo (com o nome, para a dona), "Desfeito" em texto nos desfeitos, "Carregar mais" enquanto houver `next_cursor`, vazio e erro com "Tentar de novo"; cada item leva ao recibo. Teste: `FCo/CommissionPayoutList.test.ts` › `lists the payouts of the period`, `loads the next slice`, `marks an undone payout in text`, `shows empty and error`.
- **AC25** O recibo mostra o cabeçalho, cada linha com rótulo, data e valor com sinal, e os totais; a dona vê "Desfazer pagamento" com confirmação "Desfazer" / "Desistir" e, depois, o aviso de desfeito; o barbeiro vê o próprio recibo sem esse botão; recibo inexistente mostra o erro traduzido com o caminho de volta. Teste: `FCo/CommissionPayoutView.test.ts` › `shows the lines with a sign and the totals`, `undoes after confirming`, `a barber sees no undo`, `shows the not found error`.
- **AC26** Ao reabrir uma comanda com comissão paga, a tela da comanda mostra `errors.api.commissionPaid` com a data do pagamento. Teste: `F/Domain/Sales/__tests__/TabView.test.ts` › `shows the paid commission error with its date`.
- **AC27** `commission.subtitle` deixa de dizer "o pagamento é feito por fora" (`F/i18n/pt-BR.ts:1633`) e passa ao texto da tabela. Teste: os existentes de `CommissionView` verdes; grep de "feito por fora" = 0.
- **AC28** Ao trocar de unidade: o store novo e o `commission.store` são limpos; a aba, se aberta, recarrega com a unidade nova; o recibo volta para `/painel/comissao`; uma resposta atrasada da unidade anterior é descartada. Teste: `FCo/commissionPayout.store.test.ts` › `clear drops the previous unit`, `ignores a late response of the previous unit`; `CommissionPayoutView.test.ts` › `leaves the receipt when the unit changes`.
- **AC29** Todo texto novo vem de `F/i18n/pt-BR.ts` (`commission.*`, `errors.api.*`); telas sem rolagem horizontal em 375 px. Gate: G6 (grep) e G8 (smoke 375 px e desktop).

#### Fase B — backend
- **AC30** Dado a dona, quando envia `POST extras` com `staff_id`, `kind` (`bonus`, `discount` ou `advance`), `amount_in_cents` (1 a 10.000.000), `description` (1 a 40) e `date`, então o lançamento é gravado com `created_by` e `paid_at` nulo; campo fora do limite, data a mais de 366 dias do hoje da unidade ou tipo desconhecido: 422; profissional de outro tenant: 404 `STAFF_NOT_FOUND`. Teste: `OPay/CommissionExtraTest` › `test_owner_records_an_extra`, `::test_invalid_extra_is_rejected`, `::test_staff_of_another_unit_is_not_found`.
- **AC31** `GET extras` devolve os lançamentos do profissional no período, com `paid_at`. `DELETE extras/{id}` remove o pendente; o que já está em recibo: 409 `COMMISSION_EXTRA_SETTLED`; inexistente ou de outro tenant: 404 `COMMISSION_EXTRA_NOT_FOUND`. Barbeiro: 403 `OWNER_REQUIRED` nas três rotas. Teste: `CommissionExtraTest` › `test_lists_the_extras_of_the_staff`, `::test_only_a_pending_extra_is_removed`, `::test_other_tenant_extra_is_not_found`, `::test_team_barber_is_refused`.
- **AC32** `Cashier\ListStaffAdvances` devolve só movimentos `advance` daquele `staff_id`, deste tenant, com `occurred_on` no intervalo; um vale de **outro tenant com o mesmo número de `staff_id`** nunca vem; sangria, reposição e despesa nunca vêm. `ArchitectureTest` segue verde (`Cashier` importa só `Cashier`, `Tenant`, `Shared`). Teste: `Cx/Feature/StaffAdvancesTest` › `test_lists_only_the_advances_of_the_staff_in_the_range`, `::test_same_staff_number_of_another_tenant_never_comes`.
- **AC33** A prévia passa a trazer `cash_advances` (R12) e `extras` (R13), e `net_in_cents` = comissões + bonificações − descontos − vales, com tudo incluído. Vale já descontado, vale com mais de 366 dias antes de `to`, vale posterior a `to` e avulso pago não vêm. Teste: `CommissionPayoutPreviewTest` › `test_preview_brings_pending_advances_and_extras`, `::test_settled_old_and_future_items_stay_out`.
- **AC34** `POST payouts` com `cash_advance_ids` e `extra_ids`: cada incluído vira uma linha do tipo certo com data, descrição e valor; os avulsos incluídos ganham `paid_at`; o que ficou de fora continua pendente. Id que não está pendente, é de outro profissional ou de outro tenant: 409 `COMMISSION_PAYOUT_STALE`, nada gravado. Total negativo: 422 `COMMISSION_PAYOUT_NEGATIVE`, nada gravado. Recibo só com avulsos (sem comissão) e recibo de total 0 são aceitos. Teste: `CommissionPayoutPayTest` › `test_chosen_advances_and_extras_become_lines`, `::test_left_out_items_stay_pending`, `::test_a_foreign_or_settled_id_is_refused`, `::test_negative_net_is_refused`, `::test_a_payout_of_extras_only_is_accepted`.
- **AC35** Um vale do caixa é descontado uma vez: o banco recusa o mesmo `cash_movement_id` em duas linhas do tenant; depois do pagamento ele some da prévia; ao desfazer o pagamento ele volta, e os avulsos voltam a `paid_at` nulo. Teste: `CommissionPayoutUniqueTest` › `test_database_refuses_the_same_advance_in_two_payouts`; `CommissionPayoutUndoTest` › `test_undo_returns_advances_and_extras_to_pending`.
- **AC36** Remover do caixa um vale que está em recibo: 409 `CASH_ADVANCE_SETTLED` com `data` = `{payout_id, paid_on}`; o movimento e o saldo previsto não mudam. Vale não descontado sai como hoje. Remover reposição, sangria ou despesa faz o mesmo número de consultas de antes; remover vale faz exatamente 1 a mais. Teste: `OCx/CashMovementTest` › `test_a_settled_advance_cannot_be_removed`, `::test_a_pending_advance_is_removed_as_before`; `QueryBudgetTest` › `test_removing_an_advance_costs_one_query_more_than_another_movement`.
- **AC37** Pagamento, avulso e vale não criam despesa e não mudam `finance/month-to-date`; o vale continua sem alterar `commission_entries` (o teste do AC7 do caixa segue verde sem alterar asserts). Teste: `Fin/Feature/MonthToDateTest` › `test_payouts_and_extras_do_not_change_the_month`; `OCx/CashMovementTest` › `test_advance_writes_no_expense_and_no_commission` (existente).
- **AC38** No pagamento, os vales escolhidos são lidos por `id IN (...)` com `lockForUpdate`, depois das comissões; na remoção do vale, a conferência em `Finance` é uma leitura com trava feita depois de apagar o movimento (ordens conferidas na lista de consultas). Teste: `CommissionPayoutConcurrencyTest` › `test_advances_are_locked_by_id_after_the_entries`; `OCx/CashMovementTest` › `test_the_settlement_check_is_a_locking_read_after_the_delete`.
- **AC39** A exportação traz `commission.extras` só do tenant atual; excluir a barbearia remove os avulsos dela; a prévia faz a mesma contagem de consultas com 1 ou 20 vales e ≤ 13; pagar, ≤ 18; `GET extras` com 1 ou 30, mesma contagem e ≤ 8. Teste: `BarbershopAccountTest` › `test_export_includes_the_commission_extras_of_this_barbershop_only`; `QueryBudgetTest` › `test_commission_payout_preview_takes_the_same_queries_whatever_the_advances`, `::test_commission_extras_take_the_same_queries_whatever_the_count`.

#### Fase B — frontend
- **AC40** O painel "Bonificações, descontos e vales" lança um avulso (tipo com rótulo, valor, data, descrição obrigatória), lista os pendentes do profissional escolhido e remove em dois toques; erro da API aparece traduzido e o formulário continua preenchido. Teste: `FCo/CommissionExtrasPanel.test.ts` › `records an extra`, `requires a description`, `removes after confirming`, `shows the translated API error`.
- **AC41** Na prévia, cada vale e cada avulso aparece com um `ToggleSwitch` ligado e rótulo com tipo, valor e data; desligar tira o valor do total; total negativo desabilita "Registrar pagamento" e mostra `payouts.negative`; o envio leva só os ids ligados e o total mostrado. Teste: `CommissionPayoutForm.test.ts` › `lists advances and extras switched on`, `switching one off changes the total`, `blocks a negative total`, `sends only what is switched on`.
- **AC42** O recibo mostra as linhas de vale, bonificação e desconto com rótulo e sinal; `cashier.movement.advanceHint` deixa de dizer "ainda é feito à mão" (`F/i18n/pt-BR.ts:480`); na tela do caixa, `CASH_ADVANCE_SETTLED` aparece traduzido com a data. Teste: `CommissionPayoutView.test.ts` › `shows advances bonuses and discounts with a sign`; `FCx/CashierView.test.ts` › `shows the settled advance error with its date`; grep de "feito à mão" = 0.

#### Fase C — pagar com o dinheiro do caixa
- **AC43** O saldo previsto do caixa subtrai o tipo `payout`, e os totais trazem `payouts_in_cents`. `POST cashier/current/movements` com `kind = payout`: 422, nada criado. Teste: `Cx/Unit/CashSessionTotalsTest` › `test_expected_subtracts_commission_payouts`; `OCx/CashMovementTest` › `test_a_payout_movement_cannot_be_typed`.
- **AC44** `POST payouts` com `source = cashier` e caixa aberto: nasce 1 movimento `payout` no caixa aberto com valor = `net`, `staff_id`, `occurred_on` = hoje da unidade e `created_by`; o recibo guarda `source = cashier` e `cash_movement_id`. Sem caixa aberto: 409 `CASH_SESSION_NOT_OPEN`. Com `net` = 0: 422. Se qualquer passo falhar, nem o movimento nem o recibo ficam gravados. Valor acima do saldo previsto é aceito. Com `source = outside`, nenhum movimento nasce e o caixa não é lido com trava. Teste: `CommissionPayoutPayTest` › `test_paying_from_the_cashier_records_a_movement`, `::test_cashier_source_needs_an_open_session`, `::test_a_zero_payout_cannot_come_from_the_cashier`, `::test_a_failed_payout_leaves_no_movement`, `::test_outside_source_ignores_the_cashier`.
- **AC45** A prévia traz `cashier_open`. Teste: `CommissionPayoutPreviewTest` › `test_preview_tells_whether_a_cash_session_is_open`.
- **AC46** Desfazer um recibo pago pelo caixa: com o caixa dele aberto, o movimento some e o previsto volta; com o caixa fechado, 409 `CASH_SESSION_CLOSED` com `data` = `{cash_session_id, business_date}` e nada muda (o recibo continua válido e as comissões pagas); depois de reabrir o caixa, desfaz. Teste: `CommissionPayoutUndoTest` › `test_undo_removes_the_cash_movement`, `::test_undo_is_refused_while_the_session_is_closed`, `::test_after_reopening_the_session_it_undoes`.
- **AC47** `DELETE cashier/current/movements/{id}` de um movimento `payout`: 409 `CASH_MOVEMENT_OF_PAYOUT`; o movimento e o recibo não mudam. Teste: `OCx/CashMovementTest` › `test_a_payout_movement_is_only_removed_by_undoing_the_payout`.
- **AC48** Orçamento: `GET cashier/current` faz a mesma contagem de antes, com e sem movimento `payout`; os tetos de fechamento de comanda seguem verdes sem alterar asserts; pagar pelo caixa, ≤ 20 e mesma contagem com 1 ou 50 comissões; desfazer, ≤ 16. No pagamento, a ordem é comissões → caixa → vales (conferida na lista de consultas). Teste: `QueryBudgetTest` › `test_current_cashier_takes_the_same_queries_whatever_the_movements` (existente), `::test_paying_commissions_from_the_cashier_stays_within_budget`; `CommissionPayoutConcurrencyTest` › `test_the_cash_session_is_locked_before_the_advances`.
- **AC49** (frontend) A prévia mostra "De onde sai o dinheiro" (`ChoiceChips` com rótulo) com "Por fora" marcado; sem caixa aberto, "Do caixa aberto" fica desabilitado e `payouts.cashierClosedHint` aparece; o recibo diz a origem; ao desfazer com o caixa fechado, `CASH_SESSION_CLOSED` aparece traduzido com a data do caixa. Teste: `CommissionPayoutForm.test.ts` › `offers the cashier only with an open session`, `sends the chosen source`; `CommissionPayoutView.test.ts` › `tells where the money came from`, `shows the closed cash session error with its date`.
- **AC50** (frontend) Nas telas do caixa, o movimento `payout` aparece com o rótulo "Pagamento de comissão" e sinal `−`, entra em "Saídas", no total por tipo do detalhe e no filtro do histórico, não tem "Remover" e **não** aparece nos tipos de "Novo movimento". Teste: `FCx/CashierView.test.ts` › `counts commission payouts as outflows without a remove button`; `FCx/CashMovementSheet.test.ts` › `does not offer the payout kind`; `FCx/CashierHistoryView.test.ts` › `filters movements by the payout kind`.
- **AC51** Todo texto novo das Fases B e C vem de `F/i18n/pt-BR.ts`; telas sem rolagem horizontal em 375 px. Gate: G6 e G8.

## 8. Gates exigidos
Os de `.claude/skills/linkcut-orquestrador/references/gates.md`, todos, em toda tarefa. O que este módulo acrescenta a cada um:

| Gate | Exigência deste módulo |
|---|---|
| G1 | `pint --test` nos arquivos da tarefa |
| G2 | Suíte inteira. `ArchitectureTest` e `QueryBudgetTest` verdes **sem desligar e sem alterar asserts existentes**; `CompleteParityTest` e `TabCommissionRulesTest` sem alterar asserts (AC13). Teste que muda por ganhar chave nova no JSON: acrescentar a chave, nunca afrouxar (Rk3) |
| G3 | `typecheck`, `vitest`, `build` |
| G4 | Nenhuma dependência nova é prevista; se a tarefa adicionar, bloqueia |
| G5 | Um teste por AC, com o nome da seção 7. AC de tela sem teste de componente vira passo do G8 |
| G6 | Teste de outro tenant em toda rota com `{id}`, na prévia, nas listas e na exportação (AC17, AC31, AC32); atenção ao `staff_id` sem FK do caixa; grep de texto solto nos `.vue` do diff; nenhuma rota pública |
| G7 | **Teto novo** para cada rota criada e para `finance/commission/report` (tabela da seção 5; AC20, AC39, AC48). Medir antes e depois: fechar comanda (≤ 15, inalterado), reabrir comanda (+0), `cashier/current` (+0), remover movimento (+0; +1 só vale). Rota pública: nenhuma tocada, k6 e Lighthouse `n.a.` |
| G8 | Smoke em 375 px e desktop como dona e como barbeiro: pagar, ver recibo, desfazer, tentar reabrir comanda paga; Fase B, lançar avulso e desligar um vale; Fase C, pagar pelo caixa e conferir o saldo |
| G9 | Diff só com os arquivos da tarefa; nada em `CloseTab`, `ReopenTab`, `ReopenAppointment`, `CompleteAppointment`, `RecordTabPayment` |
| G10 | Revisão independente; pedir ao revisor a conferência da ordem de travas (R17) e do nome das chaves (D27) |

A tarefa fecha como em `gates.md:26-31`. Nunca `--no-verify`.

## 9. Decisões (D1 a D31, decididas pela rotina, revisáveis)

### Onde mora o pagamento (D1)
| Opção | Ganho | Custo | Risco | ADR |
|---|---|---|---|---|
| A. Domínio novo `Payroll` | Separa "pagar" de "calcular" | Um domínio para duas tabelas que só existem por causa de `commission_entries`; todo pagamento cruzaria `Payroll` × `Finance` | Domínio por tabela (`.cursor/rules/08-pitfalls.md:14`) | Contra o item 2 do ADR 0004: `Finance` é o dono do razão |
| B. Dentro de `Cashier` | O pagamento pelo caixa não cruza domínio | O caixa passaria a conhecer comissão; a maioria dos pagamentos é por fora | `Cashier` deixa de importar só `Cashier`, `Tenant`, `Shared` (AC21 do caixa) | Contra o ADR 0001, item 3 |
| **C. `Finance` + `Orchestrator/CommissionPayout`** | A marca de pago fica ao lado da comissão; `Finance` não importa ninguém; o cruzamento com `Team` e `Cashier` fica em um fluxo só | Um fluxo novo no `Orchestrator` | `Finance` cresce (já tem ~40 Actions); as novas ficam no mesmo padrão de uma responsabilidade cada | **É o que o ADR 0004 determina** (`:33-35,72`) |

Escolha: **C**. Não precisa de ADR novo.

| # | Pergunta | Opções | Decisão | Fato que sustenta |
|---|---|---|---|---|
| D1 | Onde mora o pagamento | A) domínio novo · B) `Cashier` · C) `Finance` + `Orchestrator` | **C** | ADR 0004, item 2 e linha do módulo 9 (`docs/adr/0004-comanda-dominio-sales.md:33-35,72`); ADR 0001, item 3 (`:29`) |
| D2 | Como marcar "pago" | A) só `paid_at` na comissão · B) `paid_at` + `payout_id` na comissão · C) `paid_at` na comissão e o vínculo nas linhas do recibo | **C** | O ADR prevê `commission_entries.paid_at` e "1 coluna nullable em `Finance`" (`:72`): a C acrescenta exatamente essa coluna ao razão e põe o resto em tabelas novas. A A não sabe qual recibo pagou o quê (F32). A única nas linhas impede pagar duas vezes pelo banco |
| D3 | Pagar exige período fechado? | A) sim · B) independentes | **B** | O fechamento vale para a unidade inteira (`B/Finance/Actions/CloseCommissionPeriod.php:30-33`) e o pagamento é por profissional (F31, `00-catalogo.md:37`); exigir obrigaria a fechar todos para pagar um. O período continua travando reabertura como hoje (`AssertAppointmentNotInClosedPeriod.php:23-37`) |
| D4 | O que entra em um pagamento | A) todas as não pagas do profissional no período · B) seleção comissão a comissão | **A** | F31 e `00-catalogo.md:280`: "seleciona período e profissional"; o relatório já filtra assim (`CommissionReportQueryData.php:20-27`). A seleção linha a linha é do clube (F77) e pede tela de marcação. As anteriores ao período não somem: a prévia avisa (AC2) |
| D5 | Data do pagamento | A) hoje da unidade · B) a dona escolhe | **A** | Mesma regra das datas do caixa (`AddCashMovement.php:45`; R10 do caixa); pelo caixa, a data tem de ser a do movimento. KISS (`CLAUDE.md`, regra 2) |
| D6 | Quem paga e quem vê | A) só a dona paga; barbeiro vê os próprios com a permissão que já existe · B) chave nova `pay_commission` | **A** | Toda escrita de `Finance` é da dona (`AssertOwner.php:13-19`); não há permissão de equipe para pagar (`00-mapa-codigo.md:79`); a leitura reaproveita `see_own_commission` (`PresentCommissionReport.php:43-55`). Uma chave nova pede migration e a tela da equipe (~1 dia, estimado na D3 do caixa) |
| D7 | O que o barbeiro "só valor final" vê no recibo | A) o mesmo recibo · B) recibo sem as linhas | **A** | A visão "final" só esconde `adjustments` (`PresentCommissionReport.php:69-85`); o recibo não tem base, percentual nem ajuste. Vale e desconto são dinheiro do próprio barbeiro |
| D8 | O que "desfazer" faz | A) apaga o recibo · B) mantém o recibo marcado e apaga as linhas · C) mantém tudo e cria estorno | **B** | Precedente do fechamento: fica a linha com `reopened_at` (`2026_11_21_100000:51`; `ReopenCommissionPeriod.php:21-24`). Apagar as linhas libera as únicas para pagar de novo. O estorno é uma entidade a mais sem leitor |
| D9 | Onde fica a trava do F79 | A) passo novo em `ReopenTab` e `ReopenAppointment` · B) dentro de `AssertAppointmentNotInClosedPeriod` | **B** | Essa Action já lê a comissão (`:16-22`) e já é chamada pelas duas reaberturas dentro de transação (`ReopenTab.php:58,67`; `ReopenAppointment.php:46,56`): custo 0 e nenhum orquestrador editado. É o ponto que a D11 do caixa indicou (`docs/planos/caixa-diario/02-spec.md:331`). "Pago" vem antes de "período fechado" porque pede uma ação a mais e mais específica |
| D10 | Pagamento entra no resultado do mês? | A) não · B) vira despesa na data do pagamento | **A** | `ShowMonthToDate` não lê comissão (`:28-47`). Como despesa na data do pagamento, a receita de dezembro ficaria sem o custo e a de janeiro com dois; e contaria em dobro no dia em que a comissão entrar pelo dia do serviço. Fica fora do MVP |
| D11 | Como o vale do caixa chega à comissão | A) `Finance` guarda o id do movimento já descontado e `Cashier` só lista · B) coluna `settled_at` em `cash_movements` | **A** | É o encaixe escrito na D10 do caixa (`docs/planos/caixa-diario/02-spec.md:330`); `Cashier` continua sem saber de comissão (R9 do caixa, `:77`). Janela de 366 dias: o mesmo teto dos períodos (`PeriodWithinOneYear.php:18`), para a leitura não crescer sem fim |
| D12 | Vale maior que o que há a pagar | A) recusa total negativo · B) desconta parte e guarda saldo devedor | **A** | Todo valor do razão é inteiro sem sinal (`2026_11_21_100000:63,67`) e não existe entidade de saldo do profissional; a B cria uma. Contorno em Rk4 |
| D13 | F68 e F70 | A) uma tabela de avulsos com três tipos e data · B) reaproveitar `commission_adjustments` · C) "vale" como entidade própria | **A** | `commission_adjustments` é regra que se aplica a toda comissão (`:26-42`; `RecordCommissionEntry.php:19-30`), sem data de um lançamento só. F68: "com valor e data" (`00-catalogo.md:81`); F70: "permite selecionar a data do desconto" (`:83`). Editar fica fora: remove e lança de novo |
| D14 | Remover do caixa um vale já descontado | A) 409 · B) remove e desfaz o pagamento sozinho | **A** | O recibo é foto (R6); a B mudaria um recibo por uma ação em outra tela. `RemoveCashMovement` já tem a transação e o movimento removido em mãos (`:29-40`) |
| D15 | Origem do pagamento (F77) | A) só por fora · B) por fora ou do caixa aberto · C) também "financeiro" | **B**, na Fase C | F77: "escolhe origem (caixa/financeiro)" (`00-catalogo.md:90`). Não existe contas a pagar (módulo 11, `02-modulos.md:30`): "por fora" é o que há. Pelo caixa cruza `Finance` × `Cashier`: `Orchestrator` (ADR 0001, item 3). Tipo novo `payout`: cabe na coluna (`2026_12_26_100000:50`) |
| D16 | Pagar pelo caixa sem saldo previsto | A) aceita · B) bloqueia | **A** | Mesma regra da D5 do caixa (`docs/planos/caixa-diario/02-spec.md:325`): o previsto pode estar abaixo do dinheiro real |
| D17 | Desfazer pagamento cujo dinheiro saiu de caixa fechado | A) 409, reabra o caixa · B) desfaz e deixa o movimento | **A** | Caixa fechado é imutável (R4 do caixa, `:72`); `DeleteCashMovement` já recusa e devolve a data (`:24-26`) |
| D18 | Ordem de travas | agendamento → comanda → comissão → caixa → movimento | **essa** | Continua a ordem do ADR 0005, item 4 (`:25`) e de `ReopenTab.php:59-63`; o caixa antes do movimento é a ordem de `DeleteCashMovement.php:21-29` |
| D19 | Como travar as comissões no pagamento | A) trava por faixa (`staff_id`, datas) · B) ler ids e travar por id | **B** | A trava por faixa pode segurar o `INSERT` da comissão de quem está fechando comanda (condição de ouro). O padrão em dois passos já existe (`AttachUnassignedCashPayments`, `docs/planos/caixa-diario/02-spec.md:162`). Comportamento em MySQL: não verificado (Rk2) |
| D20 | Salário fixo (F34) | A) cadastro por profissional + "contabilizar" · B) fora do MVP, com bonificação manual | **B** | `staff` não tem campo (`00-mapa-codigo.md:43-44`); o concorrente usa três peças (tipo, valor por profissional, contabilizar; `00-catalogo.md:281`). O avulso `bonus` com descrição já põe o valor no recibo. Esforço de referência do módulo: 7 dias (`02-modulos.md:21`) |
| D21 | Caixinha e gorjeta (F91) | A) no MVP · B) fora | **B** | A gorjeta é da comanda, não do profissional, e não toca `Finance` (`00-mapa-codigo.md:47-50,111`). Ela não tem comissão onde pendurar o "pago" quando a comanda não gera comissão. **Encaixe:** leitura por contrato em `Sales` (gorjetas por profissional e período → Data; ADR 0004, `:72`) e um tipo novo de linha com `tab_id` único |
| D22 | Comissão de produto (F71) | A) no MVP · B) fora, condicionada ao módulo 10 | **B** | Produto não tem percentual (`01-lacunas.md:130`) e não entra na base (`00-mapa-codigo.md:112`); o ADR deixou "produto sem comissão até o módulo 9" com a regra "no `Finance`" (`:60,72`), mas o percentual nasce no cadastro do produto, que é do módulo 10. **Encaixe:** a comissão de produto soma na mesma `CommissionEntry` da comanda, então já nasce pagável por este módulo, sem mudança aqui |
| D23 | Auxiliar (F66) | A) no MVP · B) fora | **B** | Há uma comissão por comanda, chaveada por `tab_id` (`RecordCommissionEntry.php:67-74`), de um profissional só (`RecordTabLedger.php:77-97`). O auxiliar pede uma segunda comissão na mesma comanda: muda a chave do razão, o que é assunto de ADR |
| D24 | Bruto, líquido e descontado (F72) | A) calcular o líquido · B) mostrar o que já existe | **B** | O relatório já mostra base, percentual, ajustes e valor (`CommissionReportPanel.vue:118-127`). Não há taxa de bandeira cadastrada: o ADR 0004 deixou taxa e prazo para o módulo 11 (`:135-139`). Quem quiser repassar uma taxa hoje cadastra um ajuste percentual, que vale para todas as comissões (`F/i18n/pt-BR.ts:1656-1667`). A regra do rateio é pergunta (P1) |
| D25 | Onde ficam as telas | A) item novo no menu · B) aba na tela de comissão | **B** | A tela já existe para a dona e para o barbeiro (`F/router.ts:150-153`; `CommissionView.vue:33-41`; `usePanelAccess.ts:32`); a decisão 0014 (menu) está em execução (`docs/planos/caixa-diario/02-spec.md:227`) |
| D26 | Recibo | A) na tela, visível ao barbeiro · B) também PDF e impressão | **A** | O barbeiro já entra em `/painel/comissao` (`F/router.ts:153`, sem `requiresOwner`). PDF pede dependência nova (G4) |
| D27 | Nomes das chaves JSON | identificadores sem `commission`, `amount`, `total`, `price`, `cost`, `revenue` | **assim** | `RedactMoneyForStaff.php:117-128` apagaria `commission_entry_id` para o barbeiro; os valores entram pela lista `ALLOWED_PATHS` (`:34-41`) |
| D28 | Textos existentes que ficam falsos | trocar `commission.subtitle` e `cashier.movement.advanceHint` | **trocar** (AC27, AC42) | "o pagamento é feito por fora" (`F/i18n/pt-BR.ts:1633`) e "ainda é feito à mão" (`:480`). Se o dono preferir outra redação, troca-se só a chave |
| D29 | Fases | A sozinha; B depois de A; C depois de B | **assim** | A Fase A só toca `Finance`, `Team` (leitura) e o front da comissão. A B lê o vale, entregue e fechado (`docs/planos/caixa-diario/00-status.md:3`). A C muda o enum do caixa, então fica por último |
| D30 | "Filial anterior" | A) esconder o que já foi pago · B) não mexer | **B** | Ela lista o que não está em período fechado (`ListOpenCommissionEntries.php:26-28`) e o texto da tela promete isso (`F/i18n/pt-BR.ts:1629`). Mudar a regra é mudar texto e teste de outra decisão (0003) |
| D31 | Consumo do profissional (ADR 0004, D9, deixada para este módulo) | A) paga no caixa, receita normal · B) descontada da comissão, sem receita | **A como fluxo do produto; B à mão** | A já funciona: venda avulsa gera receita (`RecordTabLedger.php:53-65`). Para descontar da comissão em vez de cobrar, a dona lança um avulso `discount` (Fase B) e não abre comanda. A ligação automática entre as duas (F81) fica fora do MVP |

## 10. Fases, dependências e esforço
| Parte | Depende de | Por quê |
|---|---|---|
| Fase A inteira (AC1 a AC29) | Nada pendente de outro módulo nem do dono | Usa o que a 0012 e a 0015 já entregaram; não toca `CloseTab`, `ReopenTab`, `ReopenAppointment` nem arquivo do caixa |
| Fase B (AC30 a AC42) | Fase A | Lê o vale do caixa (0015, Fase A fechada) e edita `RemoveCashMovement` |
| Fase C (AC43 a AC51) | Fase B | Muda o enum e os totais do caixa e as telas dele; a 0015 T14 (front da agenda) deve estar fechada para não cruzar com `pt-BR.ts` |
| 0012 T13 e T15, 0015 T14 | — | Não dependem deste módulo, nem ele delas. Arquivos em comum: Rk8 |
| Módulo 10 (Produtos e estoque) | — | Só a comissão de produto (D22), fora do MVP |

Tarefas sugeridas (até 1 dia cada; "pare ao terminar"; detalhe em `03-tarefas.md`, a escrever por outro passo):
| # | Tarefa | Dias | Depende de |
|---|---|---|---|
| A1 | `Finance`: migrations, models, enums, `CommissionPayoutTotals`, Actions de pagar, desfazer, achar e listar; trava do F79 em `AssertAppointmentNotInClosedPeriod`; `paid_at` no Data (AC1, AC5, AC7, AC11, AC12, AC13, AC18) | 1 | — |
| A2 | `Orchestrator/CommissionPayout`: rotas, prévia, pagar, recibo, lista, desfazer, permissões, `ALLOWED_PATHS`, isolamento (AC2 a AC4, AC6, AC8 a AC10, AC14 a AC17) | 1 | A1 |
| A3 | Exportação, exclusão, orçamento de consultas, `docs/arquitetura.md` (AC19, AC20) | 0,5 | A2 |
| A4 | Front: model, API, store, aba, formulário com prévia, lista, relatório com "Pago" (AC21 a AC24, AC27, AC28) | 1 | A2 |
| A5 | Front: recibo, desfazer, erro na comanda; fechamento da Fase A com G1 a G10 e smoke (AC25, AC26, AC29) | 1 | A4 |
| B1 | Backend: avulsos, `ListStaffAdvances`, prévia e pagamento com vales e avulsos, trava em `RemoveCashMovement`, exportação e orçamento (AC30 a AC39) | 1 | A3 |
| B2 | Front: painel de avulsos, vales e avulsos na prévia, recibo, textos; fechamento da Fase B (AC40 a AC42) | 1 | B1, A5 |
| C1 | Backend: tipo `payout` no caixa, pagar e desfazer pelo caixa, recusas, orçamento (AC43 a AC48) | 1 | B1 |
| C2 | Front: origem na prévia, recibo, telas do caixa; fechamento da Fase C (AC49 a AC51) | 0,5 | C1, B2 |

Esforço: Fase A 4,5 dias; Fase B 2 dias; Fase C 1,5 dia; **total 8 dias**. O `02-modulos.md:21` estimou G 7, já contando salário, auxiliar, caixinha e comissão de produto, que aqui ficaram fora. A diferença vem de tarefas de até 1 dia com front e back separados, exportação e exclusão (LGPD), o teto de consultas de seis rotas e três fechamentos de fase (o caixa teve o mesmo desvio, `docs/planos/caixa-diario/02-spec.md:383`). **Para caber em 7:** parar depois da Fase B (6,5 dias) e deixar a origem pelo caixa para depois; a rotina recomenda esse corte se o prazo apertar, porque a Fase C é a única que mexe em telas já entregues de outro módulo e o pagamento "por fora" já cobre o uso do dia a dia.

## 11. Perguntas para o dono
**P1 — Quando existir a taxa da bandeira do cartão (módulo 11), o linkcut deve oferecer o repasse dessa taxa ao barbeiro, e com que regra?**
Não bloqueia nada: as Fases A, B e C não dependem da resposta. A rotina não decidiu porque a taxa é dinheiro de terceiro e a regra diz quanto a barbearia cobra de quem; o catálogo do concorrente registra só que o "líquido" é o valor "após taxa da bandeira dividida entre as partes", com a "regra do rateio da taxa não detalhada" (`docs/planos/concorrencia/00-catalogo.md:85`).
- A) Não repassar: a comissão continua sobre o valor cobrado, e a taxa é custo da barbearia.
- B) Repassar por escolha de cada barbearia: um parâmetro "descontar a taxa do cartão da base da comissão", desligado por padrão. Falta dizer se a taxa sai inteira da base ou na proporção do percentual do barbeiro.
- C) Não tratar no linkcut: quem quiser repassar cadastra um ajuste percentual, como já dá para fazer hoje (vale para toda comissão, não só cartão).
Recomendação da rotina, sem decidir: **A agora** (é o que o código faz: a base é o valor cobrado, `backend/src/Domain/Orchestrator/Tab/Actions/RecordTabLedger.php:85-88`; ADR 0004, item 5, `docs/adr/0004-comanda-dominio-sales.md:59`) e rever com a B quando o módulo 11 trouxer a taxa por bandeira.

Nenhuma decisão desta spec contraria os ADRs 0001, 0004 ou 0005, e nenhuma trata de preço ou cobrança do linkcut.
