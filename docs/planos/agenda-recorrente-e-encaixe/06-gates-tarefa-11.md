# 0011 T11 — gates (19/12, rotina 18:45)

| Gate | Resultado | Evidência |
|---|---|---|
| G1/G2 | n.a. | sem backend |
| G3 | ✅ | typecheck sem erros; vitest 109 arquivos, 664 testes, 0 falhas; build ok |
| G4 | ✅ | `npm audit --omit=dev`: 0 vulnerabilidades |
| G5/G6 | ✅ | revisão `07-revisao-tarefa-11.md` (APROVADA, 0 IMPORTANTE, 6 MENOR) |
| G7 | n.a. | sem lista, rota pública nem página pública |
| G8 | n.a. | sem navegador na nuvem. Roteiro para o dono: criar série de 4 semanas com uma ocorrência já ocupada, no celular e no desktop; conferir datas criadas, puladas com motivo e a mensagem de WhatsApp; ligar "Encaixe" e ver "Repetir" desabilitado |
| G9 | ✅ | diff só em `frontend/src` dentro do escopo |
| G10 | ✅ | APROVADA no ciclo 0 |

Desvio: AC82 (série) coberto em `AppointmentNewView.test.ts`, não no teste do formulário (o formulário não chama a API).
