## Financeiro · Relatórios
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F91 | Caixinha dos profissionais | falta | busca "caixinha" em backend/src e frontend/src/Domain/Finance: 0 | Sem saldo de caixinha nem integração com comissão |
| F92 | Conta do Cliente (crédito/débito) | falta | busca "crédito/saldo/wallet/balance": nada; backend/src/Domain/Finance/Routes/api.php:10-42 sem rota | Sem crédito/débito de cliente |
| F93 | Fluxo de Caixa (movimentado/disponível/a receber) | parcial | backend/src/Domain/Finance/Actions/ShowMonthToDate.php:39-48; frontend/src/Domain/Finance/financialSummary.ts:21 | Receita, despesa e lucro do mês; faltam disponível, a receber, pago x total |
| F94 | Transações da Conta Digital | fora | docs/brief.md:34 | Recebimento online fora do produto |
| F95 | Desconto por tipo de pagamento | falta | busca "desconto/discount/payment_type" em Finance: 0 | Não existe tipo de pagamento |
| F96 | Tipos de despesa e lançamento | parcial | backend/src/Domain/Finance/Models/OneOffExpense.php:18; FixedExpense.php:14 | Despesa avulsa e fixa; falta cadastro de tipos |
| F97 | Contas a Pagar (vencimento, status, baixa) | parcial | backend/src/Domain/Finance/Actions/ShowMonthToDate.php:34 | Só despesa fixa com dia de vencimento; falta status, baixa, fornecedor, nota |
| F98 | Contas a Receber por bandeira de cartão | falta | busca "bandeira/card_brand/receivable": 0 | Sem forma de pagamento nem bandeira (registro manual, não recebimento online) |
| F99 | Transferências e contas bancárias da Conta Digital | fora | docs/brief.md:34 | Conta digital fora |
| F100 | Antecipação de valores | fora | docs/brief.md:34 | Conta digital fora |
| F101 | Troca de titularidade da Conta Digital | fora | docs/brief.md:34 | Conta digital fora |
| F145 | Relatório de novas contratações de assinatura | falta | busca "assinatura/subscription/plano": só push subscription | Não há clube |
| F146 | Relatório de Cortesias | falta | busca "cortesia/courtesy": 0 | Não há cortesia |
| F147 | Dashboard Geral (regime de caixa) | parcial | backend/src/Domain/Finance/Actions/ShowMonthToDate.php:28; RevenueEntry.php:35-37 | Receita pela data do atendimento; falta data da baixa e outras datas |
| F148 | Relatório Detalhado de Movimentações | parcial | backend/src/Domain/Finance/Models/RevenueEntry.php:17; Orchestrator/HistoryReport/Routes/api.php:9-10 | Lista por atendimento com CSV por e-mail; sem produtos nem item x comanda |
| F149 | Clientes únicos atendidos no período | falta | busca "unique/distinct" e relatório de clientes: nada | Sem relatório de clientes |
| F150 | Clientes novos cadastrados no período | falta | busca "new_client" em relatórios: nada | Sem relatório de clientes |
| F151 | Retorno por período (taxa de retorno) | falta | busca "retorno/retention/return rate": nada | Sem taxa de retorno |
| F152 | Dias sem vir | falta | busca "days since/last_visit": nada | Sem relatório |
| F153 | Clientes sem agendamento e com 1 agendamento | falta | busca "visit_count/first_booking": nada | Sem relatório |
| F154 | Agendamentos por status | parcial | backend/src/Domain/Schedule/Enums/BookingStatus.php:13-18 | Status existem; falta relatório por status, gráfico e "Ausente" |
| F155 | Taxa de ocupação por profissional | falta | busca "occupancy/utilization": nada | Jornada e bloqueio existem (StaffBusinessHour.php:11, StaffTimeBlock.php:12), sem cálculo |
| F156 | Média de ocupação do estabelecimento | falta | mesma busca de F155 | Sem cálculo |
| F157 | Ticket médio (profissional, comanda, cliente) | parcial | backend/src/Domain/Finance/Actions/ListHistory.php:48 | Só ticket médio geral; falta por profissional e cliente |
| F158 | Agendamentos Geral, Clientes e Profissionais | falta | busca "payment_method" e relatório de agendamentos: nada | Sem relatório |
| F159 | Relatórios de cartões | falta | busca "cartão/bandeira/card": nada | Sem dados de cartão |
| F160 | Rankings e lucro por serviços e produtos | parcial | frontend/src/Dashboard/DashboardView.vue:263; RevenueEntry.php:17 | Lucro geral; falta ranking/lucro por item |
| F161 | Relatórios de sangrias, retiradas e reposições | falta | busca "sangria/withdraw": nada | Sem caixa |
| F162 | Dashboard Profissional | parcial | backend/src/Domain/Team/Enums/CommissionView.php:7-14 | Barbeiro vê a própria comissão; falta dashboard com métricas |
| F163 | Mapa de calor e vendas por profissional | falta | busca "heatmap/calor": nada | Sem mapa de calor |
