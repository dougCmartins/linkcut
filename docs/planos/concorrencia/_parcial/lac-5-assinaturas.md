## Assinaturas e pacotes
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F172 | Cadastro de plano de assinatura multi-unidades | falta | — | Busca sem resultado em backend/src/Domain, backend/database/migrations e frontend/src (termos: assinatura, plano, subscription, membership, clube, package). Nem o billing do SaaS aparece no código; só há comentário "Not a billing plan" em backend/src/Domain/Catalog/Support/ProductLimits.php:7 |
| F173 | Plano comum x plano recorrente | fora? | — | Não existe plano em nenhuma forma. A parte recorrente (link com cartão e cobrança automática) depende de cobrar o cliente final; a parte comum (registro manual) também está ausente |
| F174 | Tipo de vencimento do plano (data fixa ou base na contratação) | falta | — | Sem entidade de plano ou fatura em backend/src/Domain nem nas migrations |
| F175 | Itens do plano: desconto por serviço e limite de usos | falta | — | Sem resultado para desconto/uso de plano; só existe ProductLimits (teto técnico de fotos, não de uso) |
| F176 | Dias da semana de uso da assinatura | falta | — | Só há StaffTimeBlockRecurrence (backend/src/Domain/Team/Enums/StaffTimeBlockRecurrence.php), que é de bloqueio de profissional, não de plano do cliente |
| F177 | Plataformas de venda e apresentação do plano | falta | — | Sem resultado para plano/venda por canal |
| F178 | Venda de plano por link de contratação ou lista de assinantes | falta | — | Sem entidade de assinante. O link com cobrança por cartão seria fora |
| F179 | Cobrança recorrente só no cartão | fora | — | Cobrança recorrente no cartão é cobrança online pelo linkcut |
| F180 | Fatura única paga/não paga | falta | — | Sem entidade de fatura no backend/src/Domain |
| F181 | Pular fatura | falta | — | Sem entidade de fatura |
| F182 | Estornar fatura com documento de estorno | falta | — | Sem entidade de fatura; Finance tem só RecordServiceRevenue/RemoveServiceRevenue (backend/src/Domain/Finance/Actions) |
| F183 | Trocar plano do assinante | falta | — | Sem entidade de plano |
| F184 | Recobrar fatura recusada (inadimplência) | fora? | — | Depende de nova tentativa de cobrança na operadora/cartão |
| F185 | Renovar fatura após pulo e pagamento manual | falta | — | Sem entidade de fatura |
| F186 | Pausar e retomar cobrança na operadora | fora | — | Cobrança recorrente na operadora (cartão) |
| F187 | Cancelar assinatura | falta | — | Sem entidade de assinatura |
| F188 | Histórico de usos do plano | falta | — | Sem contagem de usos de plano |
| F189 | Trava de remoção de item com fatura em aberto | falta | — | Sem fatura nem vínculo item-assinatura |
| F190 | Pagamento manual da fatura de plano comum | falta | — | Sem fatura; o gestor não tem como registrar pagamento de plano |
| F191 | Bloqueio de agendamento do assinante (fora dos dias e inadimplente) | falta | — | Sem regra de plano no agendamento (busca em backend/src/Domain/Orchestrator e Team) |
| F192 | Renovação e compra via PIX no plano recorrente | fora | — | Pagamento online via PIX |
| F193 | Contratação e cancelamento pelo cliente no app | fora? | — | Contratação de plano recorrente envolve cobrança online. Sem assinatura no app do cliente (backend/src/Domain/Client, Orchestrator/ClientAppointments) |
| F194 | Retentativa de pagamento via cartão | fora | — | Cobrança recorrente no cartão |
| F195 | Visibilidade da assinatura (dias da semana e hint) | falta | — | Sem assinatura para exibir |
| F196 | Associação automática da assinatura à comanda | falta | — | Sem assinatura; Finance não tem vínculo comanda-plano |
| F197 | Alterar plano / atualizar valores de assinatura ativa | falta | — | Sem entidade de assinatura |
| F198 | Cadastro de pacote (itens, quantidade, validade, total) | falta | — | Sem resultado para pacote/package em backend/src, database/migrations e frontend/src. Catalog só tem Product.php |
| F199 | Pacote visível no app e vendável online | fora? | — | Parte "vendável online" é pagamento online (fora). Parte "visível no app" falta |
| F200 | Venda de pacote com pagamento integral | falta | — | Sem entidade de pacote; RecordServiceRevenue (backend/src/Domain/Finance/Actions) não cobre venda de pacote |
| F201 | Venda de pacote com pagamento posterior | falta | — | Sem entidade de pacote |
| F202 | Venda de pacote com pagamento parcial (débito na conta do cliente) | falta | — | Sem Conta do Cliente nem débito de cliente |
| F203 | Associação da comanda ao pacote | falta | — | Sem pacote para associar à comanda |
| F204 | Cancelamento de pacote com estorno | falta | — | Sem pacote |
| F205 | Cancelamento de pacote com crédito ao cliente | falta | — | Sem pacote nem crédito de cliente |
| F206 | Clube de Assinaturas (módulo) | falta | — | Parte de planos comuns (pagos no local) falta. Parte recorrente no cartão é fora |
| F207 | Clube de Clientes (descontos em grupo) | falta | — | Busca por desconto/cupom/clube/grupo em backend/src/Domain só achou comissão (Orchestrator/CommissionReport), não clube de clientes |
| F208 | Compra de pacotes por pagamento online | fora | — | Pagamento online com Conta Digital |
| F209 | Vincular assinatura a fatura externa (GalaxPay) | fora | — | Integração com gateway de pagamento. Sem resultado para galax/gateway em backend/src ou config |
