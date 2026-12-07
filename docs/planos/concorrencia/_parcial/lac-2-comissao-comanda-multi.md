## Comissão · Comanda e caixa · Multi-unidades
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F66 | Auxiliares nos serviços | falta | backend/src/Domain/Finance/Models/CommissionRule.php:15 | Sem auxiliar. Busca auxiliar/assistant em backend/src/Domain e frontend/src: nada |
| F67 | Comissão de pacotes (venda, realização ou dupla) | falta | backend/src/Domain/Finance/Models/CommissionRule.php:15 | Sem pacote; regra só por % de serviço |
| F68 | Bonificações e descontos manuais | falta | backend/src/Domain/Finance/Routes/api.php:32-35 | Só deduções por regra; sem lançamento avulso de bônus/desconto por período |
| F69 | Vale/adiantamento pelo Caixa | falta | backend/src/Domain/Finance/Routes/api.php:14-24 | Sem caixa e sem vale; só despesas fixas e avulsas |
| F70 | Vale/adiantamento pelo Financeiro com data | falta | backend/src/Domain/Finance/Routes/api.php:21 | Despesa avulsa tem data, mas não desconta comissão |
| F71 | Comissão de venda de produtos por item | falta | backend/src/Domain/Catalog/Models/Product.php:22 | Produto sem campo de comissão |
| F72 | Valor bruto, líquido e descontado | parcial | backend/src/Domain/Orchestrator/CommissionReport/Actions/PresentCommissionReport.php:21 | Mostra base, % e descontos; falta bruto/líquido e rateio de taxa de bandeira (não verificado) |
| F73 | Clube: comissão fixa (%) por serviço do plano | falta | backend/src/Domain/Finance/Models/CommissionRule.php:15 | Sem clube (busca subscription/assinatura/clube: nada) |
| F74 | Clube: comissão dividida por minutos com peso | falta | backend/src/Domain/Finance/Models/CommissionRule.php:15 | Sem clube |
| F75 | Clube: comissão por produtividade | falta | backend/src/Domain/Finance/Models/CommissionRule.php:15 | Sem clube |
| F76 | Clube: geração manual de comissões com data de lançamento | parcial | backend/src/Domain/Finance/Routes/api.php:39-40 | Fechamento manual de período existe; falta comissão de clube e data de lançamento |
| F77 | Clube: pagar comissões selecionadas (origem caixa ou financeiro) | parcial | backend/src/Domain/Finance/Actions/CloseCommissionPeriod.php:17 | Fecha o período inteiro, sem seleção nem origem |
| F78 | Comissão sobre o valor original do serviço (assinatura) | falta | backend/src/Domain/Finance/Models/CommissionEntry.php:18 | Snapshot por atendimento; sem assinatura |
| F79 | Bloqueio de reabertura por comissão paga e "Desfazer Pagamento" | parcial | backend/src/Domain/Orchestrator/CompleteAppointment/Actions/ReopenAppointment.php:42 | Bloqueio só por período fechado; falta estado "paga" e "Desfazer Pagamento" |
| F80 | Comanda só de produtos | falta | backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:49 | Receita só de serviço; comanda nasce do agendamento |
| F81 | Comanda de consumo do profissional | falta | backend/src/Domain/Orchestrator/CompleteAppointment/Routes/api.php:9 | Única rota é "complete"; busca consumo/consumption: nada |
| F82 | Trava de reabertura por emissão fiscal | fora | backend/src/Domain/Orchestrator/CompleteAppointment/Actions/ReopenAppointment.php:42 | Depende do módulo fiscal (F58, fora) |
| F83 | Abertura de caixa com valor inicial, sangria e painel | falta | backend/src/Domain/Finance/Actions/CloseCommissionPeriod.php:47 | Sem caixa diário; busca caixa/cash/sangria/register: nada |
| F84 | Cortesia na comanda | falta | backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:49 | Busca cortesia/courtesy/discount: nada |
| F85 | Abrir comanda automática ou manual | parcial | backend/src/Domain/Orchestrator/CompleteAppointment/Routes/api.php:9 | Só ao concluir agendamento; falta abertura manual, cliente opcional, nº de cartão |
| F86 | Produto "Para uso" e "Cortesia" na comanda | falta | backend/src/Domain/Catalog/Models/Product.php:15-24 | Sem flag; comanda não tem produtos |
| F87 | Duas formas de pagamento na mesma comanda | falta | backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:49 | Conclusão não registra forma de pagamento |
| F88 | Editar valor unitário e comissão na comanda | parcial | backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:49 | Valor informado substitui o do catálogo (total, não por item); sem comissão por item |
| F89 | Desconto manual na comanda | falta | backend/src/Domain/Finance/Support/CommissionCalculator.php:34 | Só deduções de comissão |
| F90 | Comanda paga online com item travado | fora | docs/brief.md:34 | Pagamento online fora do produto |
| F219 | Gestão centralizada Matriz x Filial no clube | falta | backend/src/Domain/Tenant/Enums/OrganizationType.php:12 | multi_unit existe; sem clube nem planos pela matriz |
| F220 | Distribuição de valores entre unidades | falta | docs/decisoes/0003-transferencia-e-emprestimo-de-barbeiro.md | Só transferência/empréstimo de barbeiro |
| F221 | Serviço do plano por filial (abrangência) | falta | backend/src/Domain/Tenant/Tests/Feature/UnitIsolationTest.php | Isolamento existe; sem plano por filial |
| F222 | Gestão de assinantes multi-unidades | falta | backend/src/Domain/Orchestrator/ClientAccount/Routes/api.php | Sem assinantes/faturas |
| F223 | Ações sobre a fatura do assinante multi-unidades | falta | backend/src/Domain/Orchestrator/ClientAccount/Routes/api.php | Sem faturas de clube |
