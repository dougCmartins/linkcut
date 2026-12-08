# Revisão independente — T1 (telas-da-dona)

Decisão: `docs/decisoes/0008-telas-da-dona-so-para-a-dona.md` · Tarefa: `docs/planos/telas-da-dona/03-tarefas.md:37-45`
Revisor: linkcut-revisor (contexto novo, sem o relatório do executor) · Data: 2026-12-08
Diff revisado: `git diff` (6 Actions + `03-tarefas.md`) e 6 arquivos novos não rastreados (`git status --short`). Caminhos abaixo relativos a `backend/src/Domain/`, salvo indicação.

## Rodada 2 (reavaliação após correção) — veredito final

| Gate | Resultado | Evidência |
|---|---|---|
| G5 ACs cobertos | ✅ | AC1-AC7 provados por teste (tabela abaixo). A suíte dos dois arquivos é a saída informada pelo orquestrador: 19 testes, 0 falhas; `pint --test` passou. A conta bate com o código: 5 × 3 casos do provider + 1 em `SettingsOwnerOnlyTest` e 3 em `OnboardingOwnerOnlyTest`. Não rodei `php artisan test`, porque meu Bash está limitado a `git diff/log/show`, `ls` e `grep`: a execução é **não verificada por mim**. |
| G6 Isolamento e segurança | ✅ | Sem mudança desde a rodada 1. A checagem é a 1ª instrução em `Settings/Actions/UpdateProfileSettings.php:42`, `UpdatePortfolioSettings.php:33`, `UpdateScheduleSettings.php:37`, `UpdateThemeSettings.php:25`, `UploadImage.php:25` e `Tenant/Actions/CompleteOnboarding.php:20`. 403 no envelope padrão (`backend/bootstrap/app.php:103-110`). Sem rota nova, sem cache a invalidar e sem texto de UI. |
| G10 Revisão independente | ✅ (APROVADA) | Os 4 achados da rodada 1 foram corrigidos (conferência abaixo). Não há CRITICAL nem IMPORTANTE em aberto. Sobra 1 MENOR de documentação (achado 5). |

### Conferência dos achados da rodada 1
1. IMPORTANTE, AC7 sem teste: **resolvido.** `SettingsOwnerOnlyTest.php:118-129` (`test_write_routes_require_a_session`, provider com as 5 rotas, `assertUnauthorized` + `code=UNAUTHENTICATED`) e `OnboardingOwnerOnlyTest.php:48-60` (`test_onboarding_requires_a_session`, que também confere que `onboarded_at` continua `null`).
2. MENOR, status 2xx genérico: **resolvido.** O provider tem o status esperado (`SettingsOwnerOnlyTest.php:41-45`: 200 ×4, 201 na imagem) e o teste usa `assertStatus($status)` (`:114`).
3. MENOR, redação do AC5: **resolvido.** `03-tarefas.md:43` agora diz 201, e o teste usa `assertCreated()` (`OnboardingOwnerOnlyTest.php:44`).
4. MENOR, snapshot incompleto: **resolvido.** O snapshot inclui `BookingSettings` e `BusinessHour` (`SettingsOwnerOnlyTest.php:77-78`).

### ACs

| AC | Status | Prova |
|---|---|---|
| AC1 | ✅ | `Settings/Tests/Feature/SettingsOwnerOnlyTest.php › test_barber_cannot_write_any_settings_tab_and_nothing_changes` (:83-99; snapshot :70-81 com perfil, tema, portfólio, serviços, booking, horários e contagem de `images`) |
| AC2 | ✅ | `SettingsOwnerOnlyTest.php › test_owner_still_writes_every_settings_tab` (:101-116, `assertStatus` 200/201 + dado gravado) |
| AC3 | ✅ | `SettingsOwnerOnlyTest.php › test_barber_still_reads_the_settings` (:131-143) |
| AC4 | ✅ | `Tenant/Tests/Feature/OnboardingOwnerOnlyTest.php › test_barber_cannot_complete_the_onboarding` (:17-31) |
| AC5 | ✅ | `OnboardingOwnerOnlyTest.php › test_owner_completes_the_onboarding` (:33-46, `assertCreated` + `onboarded=true`) |
| AC6 | ✅ | Suíte completa exit 0 (saída G2 recebida). O grep por `Domain\(Team\|Finance\|Identity\|Orchestrator)` em Settings/Tenant fora de `/Tests/` não acha nada. |
| AC7 | ✅ | `SettingsOwnerOnlyTest.php › test_write_routes_require_a_session` (:118-129) e `OnboardingOwnerOnlyTest.php › test_onboarding_requires_a_session` (:48-60) |

### Achado aberto
5. **MENOR**, `docs/planos/telas-da-dona/03-tarefas.md:45` e `:69`.
   O que está: o texto ainda diz que o AC7 é "travado por teste existente `SettingsEditorTest.php:202`" e que esse teste "inclui AC7".
   O que deveria: citar os testes novos `SettingsOwnerOnlyTest::test_write_routes_require_a_session` e `OnboardingOwnerOnlyTest::test_onboarding_requires_a_session`, porque `SettingsEditorTest.php:202-210` só cobre `GET /api/settings` (regra G5 de gates.md: o AC aponta o teste que o prova). É ajuste de redação para o orquestrador e não bloqueia.

### Escopo
`git status --short`: só os arquivos listados na tarefa, mais `03-tarefas.md` (correção do AC5 pedida na revisão) e este parecer.

## Veredito
**APROVADA**

---

## Rodada 1 (histórico)
Veredito: CORRIGIR. ACs: 6 ✅ / 1 ❌ (AC7). Achados: 1 IMPORTANTE (AC7 sem teste; `SettingsEditorTest.php:202-210` só cobre GET) e 3 MENOR (status 2xx genérico em `SettingsOwnerOnlyTest.php:110`; AC5 dizia 200 quando a rota devolve 201, ver `backend/vendor/spatie/laravel-data/src/Concerns/ResponsableData.php:68`; snapshot sem `BookingSettings`/`BusinessHour`). Outros caminhos de escrita das mesmas tabelas já travam para a dona: `Orchestrator/Organization/Actions/CreateUnit.php:46-48` e `Orchestrator/BarbershopAccount/Actions/DeleteBarbershopAccount.php:49-50`; os demais são cadastro ou o console (`backend/routes/console.php:43`).
