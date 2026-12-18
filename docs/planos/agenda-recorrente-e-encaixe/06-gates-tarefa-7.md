# 0011 T7 — gates (rotina 18/12, 18:45)

| Gate | Resultado | Evidência |
|---|---|---|
| G1/G2 | n.a. | sem PHP |
| G3 | ✅ | ciclo 1: `npm run typecheck` exit 0; `npx vitest run` 107 arquivos, 646 testes, 0 falhas; `VITE_API_URL=/api npm run build` ok (linkcut-verificador) |
| G4 | ✅ sem novo | `npm audit --omit=dev`: só os já conhecidos (vite 8.3.0-8.3.6 critical; cadeia vue-i18n/@intlify) |
| G5/G6 | ✅ | `07-revisao-tarefa-7.md`; grep sem string de UI solta |
| G7 | n.a. | sem rota de servidor nova |
| G8 | n.a. (nuvem) | roteiro para o dono abaixo |
| G9 | ✅ | só os arquivos da T7 |
| G10 | ✅ | ciclo 0 CORRIGIR (2 IMPORTANTE: "Novo agendamento" zerava o profissional do barbeiro; data crua no resumo) → ciclo 1 APROVADA, 0 IMPORTANTE, 2 MENOR (A: sem teste da fila de buscas de horários; B: erro de busca descartada pode ficar na tela) levados à T17 |

## Roteiro de smoke (G8) para o dono
Logins do `make seed` (`dona@cortefino.app`, `barbeiro@cortefino.app`), 375 px e desktop, abrindo `/painel/agenda/novo` pelo endereço:
1. Dona: escolhe profissional, serviço, dia e horário livre, preenche cliente (busca com 2+ letras sugere), "Agendar" → resultado com dia por extenso e "Avisar no WhatsApp".
2. Dona: agenda num horário que acabou de ser ocupado → alerta `SLOT_UNAVAILABLE` e os dados continuam.
3. Dona: liga "Encaixe" → campo de hora livre e aviso; 23:30 com serviço de 60 min é recusado.
4. Barbeiro: profissional fixo nele, sem "Encaixe"; sem `see_prices` não vê preço; "Novo agendamento" depois do resultado volta a mostrar horários.
