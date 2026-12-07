> **Nota (2026-12-05):** F25 (tempo por profissional) e F26 (valor por profissional) foram descartados por decisão do dono: todos os barbeiros cobram o mesmo valor, definido pela dona; o especial é um serviço próprio ("Corte VIP com Fulano"). Só F27 segue no módulo, agora "Serviço exclusivo de barbeiro". Ver `02-spec.md`.

# preco-e-tempo-por-profissional — concorrência (recorte do catálogo)

Fonte: `../concorrencia/00-catalogo.md` (AppBarber/AppBeleza), conferido em 2026-12-05.

| ID | Área | Funcionalidade | Como o concorrente faz | Regra/limite | Fonte |
|---|---|---|---|---|---|
| F25 | Comissão | Tempo do serviço por profissional | No mesmo lápis, altera o tempo do serviço só para aquele profissional | — | Associação de Profissional… .pdf, p.3 |
| F26 | Comissão | Valor do serviço por profissional | No mesmo lápis, altera o valor cobrado só para aquele profissional | — | Associação de Profissional… .pdf, p.3 |
| F27 | Comissão | Associação de profissional a partir do serviço | Em Cadastros > Serviços > Editar > aba "Associar Profissional", edita as mesmas informações pelo lápis | Útil para alterar valores de UM serviço | Associação de Profissional… .pdf, p.5-6 |

## No linkcut hoje (de `../concorrencia/01-lacunas.md`)
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F25 | Tempo por profissional | falta | backend/src/Domain/Team/Models/StaffService.php:14 | duração global (Service.php:21) |
| F26 | Preço por profissional | falta | backend/src/Domain/Settings/Models/Service.php:21 | price_in_cents global |
| F27 | Associação pela tela do serviço | falta | frontend/src/Domain/Settings/ServiceRow.vue:12 | só pela tela da equipe |
