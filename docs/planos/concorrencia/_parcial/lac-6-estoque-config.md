## Produtos e estoque · Configurações
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F135 | Valor de venda diferenciado para profissionais | falta | backend/src/Domain/Catalog/Models/Product.php:16 | produto tem um único `price_in_cents`; sem preço por profissional |
| F136 | Cadastro de produto | parcial | backend/src/Domain/Catalog/Models/Product.php:15-17 | tem nome, preço, descrição, imagem, ativo, ordem; faltam marca, categoria, limite mínimo, comissão, fornecedor, preço profissional e quantidade inicial |
| F137 | Produto "Apenas para Uso" (consumo interno) | falta | backend/src/Domain/Catalog/Models/Product.php:15-17; backend/src/Domain/Settings/Models/Service.php:21 | busca de "uso"/"for_use" em backend/src e frontend/src: nada; sem flag e sem vínculo serviço-produto |
| F138 | Entrada de estoque com opções financeiras | falta | busca "estoque\|stock" em backend/src e frontend/src: zero | não existe módulo de estoque (RecordServiceRevenue.php:28 é custo de serviço) |
| F139 | Saída manual de estoque (ajuste ou perda) | falta | mesma busca de F138: zero | não existe módulo de estoque |
| F140 | Reserva de estoque na comanda aberta | falta | backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:49-50 | comanda soma só `price_in_cents`/`cost_in_cents` de serviços; sem produto nem reserva |
| F141 | Produto consignado | falta | busca "consign" em backend/src e frontend/src: zero | sem fluxo de consignação |
| F142 | Combos de produtos | falta | busca "combo" em backend/src e frontend/src: zero | sem entidade de combo de produto |
| F143 | Leitor de código de barras | falta | busca "barcode\|código de barras": zero; Product.php:15-17 sem campo de código | nada encontrado |
| F144 | Estoque no app só para consulta | falta | backend/src/Domain/Catalog/Models/Product.php:15-17 | produto não tem quantidade de estoque |
| F164 | Parâmetros numerados que ligam recursos | parcial | backend/src/Domain/Settings/Models/BookingSettings.php:15 | há configs de agenda (intervalo, janela, férias); faltam parâmetros que ativam recursos opcionais |
| F165 | Programar alteração de valor do serviço | falta | backend/src/Domain/Settings/Models/Service.php:21 | preço único sem data de vigência; busca "programad\|scheduled": zero |
| F166 | Desconto do serviço por dia da semana e horário | falta | backend/src/Domain/Settings/Models/Service.php:21 | busca "desconto\|discount" em Settings: zero; os "descontos" existentes são de comissão (PresentCommissionReport.php:21) |
| F167 | Cadastro de serviço (campos) | parcial | backend/src/Domain/Settings/Data/ServiceInputData.php:21-31 | tem nome, tempo (5-240, múltiplo de 5), valor e custo; faltam tempo de retorno, fidelidade e comissão no cadastro (comissão em CommissionRule.php:16) |
| F168 | Autenticação em duas etapas | tem | backend/src/Domain/Identity/Enums/TwoFactorChannel.php:9-10 | código por e-mail; canal SMS é "fora" |
| F169 | Alterar senha do WebAdmin | falta | backend/src/Domain/Identity/Routes/api.php:12-15 | rotas autenticadas só têm me, two-factor-channel e logout; troca de senha só para cliente (Client/Routes/api.php:26) |
| F170 | Tipo de atendimento (agendamento, ordem de chegada ou lista de espera) | falta | backend/src/Domain/Settings/Models/BookingSettings.php:15 | busca "ordem de chegada\|lista de espera\|waitlist\|fila": zero (ver F11, F20) |
| F171 | Categorias de profissional, produto e serviço | falta | Product.php:15-17; Service.php:21; Team/Models/Staff.php:19-25 | busca "categor": sem categoria nos três |
