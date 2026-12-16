# Gates da tarefa 0006 T4 — Link da bio (commits 306ff77, af98b5a, 9bfdbc1 wip)

| Gate | Veredito | Evidência |
|---|---|---|
| G1 estilo PHP | n.a. | sem PHP no diff |
| G2 testes backend | n.a. | `git diff --stat origin/main -- backend` vazio |
| G3 frontend | ✅ | depois do ciclo de correção: `npx vitest run` 102 arquivos, 608 testes, 0 falhas; `npm run typecheck` 0 erros; `npm run build` ok |
| G4 dependências | ✅ | `package.json`/lock intocados. `npm audit --omit=dev` acusa pré-existentes: vite 8.3.0-8.3.6 **critical** (GHSA-p4f5-76q4-ffq7, dev server) e vue-i18n/@intlify high (já nas perguntas ao dono) |
| G5 ACs | ✅ | AC27-AC32 em `frontend/src/Domain/Schedule/__tests__/BookingModalStaff.test.ts` (nomes exigidos no plano + corrida de horários e falha da lista depois de escolha automática/manual); lógica pura em `staffSelection.ts` com `staffSelection.test.ts` |
| G6 isolamento e i18n | ✅ | sem rota nova; sem texto novo (usa `booking.staff.any` e `errors.api.staffServiceUnavailable`); `Domain/Schedule` não importa de Settings/Team |
| G7 performance | ✅ (estático) | `06-gates-tarefa-4-g7.md`: chunk lazy `BookingModal` +211 B gzip, entrada idêntica; altura do seletor mantida (`h-12`, só o chip "Qualquer um" some). Lighthouse/CLS medidos não rodaram (sem stack): com o dono |
| G8 smoke | n.a. | sem navegador na nuvem; roteiro abaixo e em `00-status.md` |
| G9 escopo | ✅ | 5 arquivos de `frontend/src/Domain/Schedule/` da lista da tarefa e docs desta pasta; nenhum "Não tocar" alterado |
| G10 revisão | ✅ | sonnet; ciclo 0 REPROVADA (2 IMPORTANTE: corrida em `loadAvailability`; total do AC31 sem prova), ciclo 1 APROVADA, 0 IMPORTANTE, 2 MENOR (`07-revisao-tarefa-4.md`) |

## Desvio do plano
- O caso existente `a barber who does not do a newly chosen service goes back to "Qualquer um"` teve só o Arrange trocado: o fixture antigo ("Barba" com um só barbeiro) passou a cair no AC27. Agora "Barba" é feito por Rafael e Carlos (não pelo Bruno escolhido); nome e expectativas iguais. Revisor confirmou a intenção.
- AC31: o total só aparece com 2+ serviços (comportamento anterior à T4); o teste afirma VIP R$ 80,00 no cartão e total R$ 120,00 (VIP + Barba).

## MENOR aberto
1. `BookingModal.vue:212-215`: enquanto a lista de barbeiros recarrega, os horários do conjunto anterior seguem na tela; em rede lenta pode dar 409 `SLOT_UNAVAILABLE` (já tratado).
2. `BookingModalStaff.test.ts:316-327`: "falha mantém escolha manual" não afirma o recarregamento dos horários.

## Smoke G8 para o dono (link da bio, 375 px e desktop)
1) Com "Corte VIP" ligado só ao Rafael: abrir o link da bio, escolher o VIP → só o Rafael aparece, já marcado, sem "Qualquer um"; horários dele. 2) Trocar para o Corte (todos) → "Qualquer um" volta e fica marcado. 3) Marcar Bruno à mão e adicionar um serviço que ele faz → Bruno continua. 4) Preço do VIP R$ 80,00 no cartão; o seletor sem preço. 5) Lighthouse celular ≥ 90 e CLS ≤ 0,1 na página pública.
