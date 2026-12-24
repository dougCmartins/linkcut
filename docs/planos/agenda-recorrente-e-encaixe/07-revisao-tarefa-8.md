# Revisão independente: T8 (entrada no painel, rótulo "Encaixe" no cartão de hoje)

Data: 19/12. Revisor em contexto novo (G5, G6, G10). Fontes: `03-tarefas.md` seção "## T8." (linhas 281-292), `02-spec.md:172` (AC84), `git status --short` e `git diff` não commitado (7 arquivos alterados + `booking.api.test.ts` novo, todos na lista da tarefa). Os testes não foram rodados por este revisor (Bash restrito); a evidência de execução é a saída recebida do verificador: `npm run typecheck` exit 0, `npx vitest run` com 108 arquivos e 652 testes verdes, `VITE_API_URL=/api npm run build` exit 0.

`F/` = `frontend/src`.

## ACs

| AC | Status | Código | Teste que prova |
|---|---|---|---|
| AC84: `isFitIn = true` mostra o rótulo "Encaixe" (texto, não só cor) | ✅ | `F/Dashboard/TodayAgendaCard.vue:60-62` (`<p v-if="request.isFitIn">` com `t('dashboard.agenda.fitIn')`, texto visível) | `F/Dashboard/__tests__/TodayAgendaCard.test.ts › shows the "Encaixe" label as text when it is a fit-in` (`:102-108`, `getByText('Encaixe')`) e `› has no "Encaixe" label when it is not a fit-in` (`:110-116`, `queryByText` nulo) |
| AC-T8a: `isFitIn`/`seriesId` vêm de `is_fit_in`/`series_id`; sem o campo, `false`/`null` | ✅ | `F/Domain/Schedule/booking.api.ts:23-24` (corpo) e `:42-43` (`?? false`, `?? null`); tipo em `F/Domain/Schedule/booking.model.ts:32-35` | `F/Domain/Schedule/__tests__/booking.api.test.ts › maps is_fit_in and series_id to isFitIn and seriesId` (`:20-27`) e `› defaults to isFitIn false and seriesId null when the response has no such fields` (`:29-36`) |
| AC-T8b: dona e barbeiro veem "Novo agendamento" levando a `/painel/agenda/novo` | ✅ | `F/Dashboard/DashboardView.vue:292-296` (`RouterLink :to="{ name: 'appointment-new' }"`, sem `v-if` de papel); rota em `F/router.ts:87-91` (`/painel/agenda/novo`, `requiresAuth`) | `F/Dashboard/__tests__/DashboardView.test.ts › the %s has the "Novo agendamento" button to the new appointment screen` (`:367-377`, `it.each(['owner','barber'])`, `findByRole('link')` + `href` = `/painel/agenda/novo`) |

Contagem: 3 ✅ / 0 ❌.

## Conferências

- Caminho real dos dados: os cartões de hoje recebem `BookingRequest` vindo de `toRequest` (`F/Domain/Schedule/booking.api.ts:112-154`, todos os `fetch*` passam por ele) e o backend já expõe `is_fit_in`/`series_id` (`backend/src/Domain/Schedule/Data/BookingRequestData.php:38,40`). O rótulo chega em produção, não só no teste.
- i18n: os dois textos novos estão em `F/i18n/pt-BR.ts:335` (`dashboard.newAppointment`) e `:369` (`dashboard.agenda.fitIn`); nenhum literal de tela no `.vue` (a seta `→` segue o padrão dos atalhos vizinhos, `DashboardView.vue:300,306`).
- Acessibilidade: o link tem `min-h-11` (44 px) e nome acessível pelo texto, igual aos atalhos de comissão e "Minha agenda" (`DashboardView.vue:298-308`); foco pelo estilo global, como esses vizinhos. O rótulo é texto com contorno (`ring-1`), não depende de cor. Link é a semântica certa para navegação, mesmo o AC dizendo "botão".
- Padrão dos atalhos: mesma `section` com `aria-label` + `RouterLink` por nome de rota (como `my-agenda`, `:305`). Sem link da grade da 0007 T8 a combinar (`grep appointment-new` só acha `DashboardView.vue:293`).
- Tipo opcional: `isFitIn?`/`seriesId?` seguem o precedente de `staffId?` no mesmo modelo (`booking.model.ts:30-31`); `toRequest` sempre preenche, e `!request.isFitIn` trata `undefined` como falso. Faz sentido: evita quebrar objetos montados à mão (fixtures, `BookingModal.vue:249`). Não é achado.
- Fronteiras: só `Dashboard` e `Domain/Schedule` (modelo/API do próprio domínio); nada de backend, `AppointmentNewView.vue` ou componentes do DS. Testes em AAA, nomes e código em inglês, sem segredo.
- Observação (não é achado da T8): a spec fala em rótulo "Encaixe" "nas listas" (`02-spec.md:43`), mas o AC da T8 cobre só o cartão de hoje; `F/Dashboard/UpcomingAppointmentCard.vue` não mostra o rótulo. Fica para tarefa futura se o dono quiser.
- Pendência de gate (não é achado de código): o G8 do corte 1 (`03-tarefas.md:287`) consta como n.a. na nuvem; o corte só fecha com o G8 feito no navegador.

## Achados

CRITICAL: nenhum.
IMPORTANTE: nenhum.
MENOR: nenhum.

## Veredito

APROVADA (código e testes). Para fechar o corte 1 ainda falta o G8 no navegador.
