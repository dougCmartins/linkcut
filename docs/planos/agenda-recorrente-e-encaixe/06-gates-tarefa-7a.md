# 0011 T7a — gates (rotina 18/12, 18:45)

| Gate | Resultado | Evidência |
|---|---|---|
| G1 pint | ✅ | `vendor/bin/pint --test` nos 6 arquivos (linkcut-verificador) |
| G2 PHPUnit | ✅ | suíte inteira: 732 testes, 3733 asserções, 0 falhas; ArchitectureTest e QueryBudgetTest ativos |
| G3/G4 | n.a. | sem front |
| G5/G6 | ✅ | `07-revisao-tarefa-7a.md` (10/10 ACs, tenant e escopo 0004 na subconsulta) |
| G7 | ✅ com ressalva | QueryBudgetTest 15/15; free-times e clients constantes; a busca segue 1 consulta; subconsulta do e-mail sem índice em `client_whatsapp` (índice `(tenant_id, client_whatsapp, id)` é decisão do dono, R11). Executor mediu free-times 7→8 consultas (+1 cobertura de serviço), não confirmado pelo performance |
| G8 | n.a. | sem tela; o smoke entra na T7 |
| G9 | ✅ | diff só nos 6 arquivos da tarefa |
| G10 | ✅ | revisor opus: APROVADA, 0 IMPORTANTE, 0 MENOR |

Audit (`composer audit --no-dev`): advisories novos em symfony/* (http-foundation, http-kernel, psr-http-message-bridge critical, mime, routing, mailer, error-handler) e laravel/pulse; não vêm desta tarefa (nenhuma dependência mudou). Levado ao dono no painel.
