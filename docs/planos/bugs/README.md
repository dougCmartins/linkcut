# Quadro de bugs

Mantido pelo `linkcut-cacador-bugs` (rotina diária, 07:30). Corrigido na esteira pelo orquestrador
(`linkcut-implementador` em sonnet; opus em segurança, tenant ou perda de dado).

Última varredura: 2026-12-19, até 8f36edf

Nota de ambiente (19/12): `php artisan test` sem `.env` dá 605 falhas (`MissingAppKeyException`) e, só com `APP_KEY`, 46 falhas de texto (locale `en`). O CI copia `.env.example` (`ci.yml:35`). Rodando com `APP_KEY`, `APP_LOCALE=pt_BR` e `APP_FALLBACK_LOCALE=pt_BR` por variável de ambiente, a suíte fica verde (701). Os avisos `file_get_contents` vêm da falta do `.env` e não são bug.

| ID | Severidade | Módulo | Onde | O que falha | Como reproduzir | Status |
|---|---|---|---|---|---|---|
| B-0001 | alta | frontend (deps) | `frontend/package.json:18` (vue-i18n 11.4.15), `:33` (vite 8.3.4) | `npm audit --omit=dev --audit-level=high` sai com erro: 3 high (`@intlify/core-base`/`shared`/`devtools-types`, GHSA-786j-gfwp-vhm5 e GHSA-9qc3-h48f-7h96) e 1 critical (vite, GHSA-p4f5-76q4-ffq7, entra via `vue-router`), e o passo do CI (`ci.yml:66`) fica vermelho. O app não usa `v-html` nem SSR, então o risco real é baixo | `cd frontend && npm audit --omit=dev --audit-level=high` (6 vulnerabilidades: 2 moderate, 3 high, 1 critical; o fix existe via `npm audit fix`) | ✅ (19/12, cb36f89; vue-i18n 11.5.2, vite 8.4.4; revisão `B-0001-revisao.md` APROVADA; residual: `@intlify/shared` 11.4.15 só em dev) |
| B-0002 | média | backend (deps) | `.github/workflows/ci.yml:41` (symfony/routing v7.4.24) | `composer audit --no-dev` sai com código 1 por CVE-2026-149621 (low, RedirectController), então o passo do CI fica vermelho. O código não usa `RedirectController` nem `Route::redirect` | `cd backend && composer audit --no-dev; echo $?` → 1 | aberto |
| B-0003 | média | schedule (0011 T7) | `frontend/src/Domain/Schedule/ClientFields.vue:56`, `AppointmentNewView.vue:71` vs `backend/src/Domain/Orchestrator/CreateAppointment/Data/CreateAppointmentData.php:34` | O campo nome aceita até 120 caracteres e o botão libera com 1, mas a API exige de 2 a 60: um nome de 61+ ou de 1 caractere volta como 422 genérico, sem apontar o campo | Na tela "novo agendamento", digitar um nome de 70 caracteres (ou "A") e enviar: a resposta é 422 em `client_name` | aberto |
| B-0004 | média | schedule (0011 T7) | `frontend/src/Domain/Schedule/AppointmentNewView.vue:43` | O seletor de dia só mostra `bookingWindowDays` dias (a janela do link público), mas pela spec a dona agenda sem janela (D7, AC7, `CreateAppointmentByStaffTest.php:233`): com janela de 7 dias, ela não consegue marcar daqui a 60 pela tela | `booking_window_days = 7`, abrir a tela "novo agendamento" como dona: só aparecem 7 dias | aberto |
