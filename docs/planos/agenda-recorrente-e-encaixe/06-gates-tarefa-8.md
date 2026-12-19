# 0011 T8 — gates (19/12, rotina 08:45)

| Gate | Resultado | Evidência |
|---|---|---|
| G1/G2 | n.a. | sem PHP |
| G3 | ✅ | `npm run typecheck` exit 0; `npx vitest run` 108 arquivos, 652 testes; `VITE_API_URL=/api npm run build` exit 0 (linkcut-verificador) |
| G4 | n.a. | sem dependência nova |
| G5 / G6 | ✅ | `07-revisao-tarefa-8.md` (textos só em `pt-BR.ts:335,369`) |
| G7 | n.a. | sem rota de servidor nem lista nova |
| G8 | n.a. (nuvem) | roteiro abaixo, com o dono |
| G9 | ✅ | 7 arquivos alterados + `booking.api.test.ts` novo, todos da lista |
| G10 | ✅ | APROVADA ciclo 0, 0 achados (linkcut-revisor, opus) |

Observação da revisão (fora da T8, levada à T17): `UpcomingAppointmentCard.vue` não mostra "Encaixe" (a spec, `02-spec.md:43`, pede o rótulo "nas listas").

## Roteiro de smoke G8 do corte 1 (dono, 375 px e desktop, logins do `make seed`)
1. Dona (`dona@cortefino.app`): no painel, tocar "Novo agendamento" → abre `/painel/agenda/novo`.
2. Agendar avulso (profissional, serviços, dia, horário livre, cliente pela busca) → resultado com "Avisar no WhatsApp".
3. Repetir o mesmo horário → erro `SLOT_UNAVAILABLE` com os dados mantidos.
4. Ligar "Encaixe", hora livre no mesmo horário → criado; de volta ao painel, o cartão de hoje mostra o rótulo "Encaixe".
5. Encaixe às 23:30 com serviço de 60 min → recusado, dados mantidos.
6. Barbeiro (`barbeiro@cortefino.app`): botão "Novo agendamento" presente; profissional fixo nele; sem opção de encaixe; sem `see_prices`, nenhum "R$" na tela.
