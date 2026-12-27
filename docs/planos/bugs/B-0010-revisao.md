# B-0010: revisão independente (G5, G6, G10)

Escopo: diff não commitado de `backend/composer.lock`. Executado nesta revisão: `composer audit --no-dev`, `composer validate`, `composer why` e testes pontuais. A suíte inteira ficou com outro agente; a saída dela não foi recebida.

## Critérios de aceite

| # | AC | Status | Evidência |
|---|----|--------|-----------|
| 1 | Só os dois pacotes mudam; `composer.json` igual | ✅ | O diff só troca `version` em `nesbot/carbon` (3.16.1 → 3.17.0, `composer.lock:3191`) e `spomky-labs/pki-framework` (1.6.4 → 1.7.0, `composer.lock:5679`). `composer.json` sem diff; `content-hash` (`composer.lock:7`) fora do diff; `composer validate` sai 0. |
| 2 | `composer audit --no-dev` sai 0 | ✅ | Executado: "No security vulnerability advisories found", exit 0. Sem `config.audit` no `composer.json`. |
| 3 | Suíte verde, com `ArchitectureTest` e `QueryBudgetTest` ligados | ❌ (pendente) | Falta a saída da suíte inteira. Parcial executada: 63 testes, 263 asserções, exit 0, com `ArchitectureTest` (2 passed) e `QueryBudgetTest` sem falhas nem skip. Os 61 "warnings" são o `file_get_contents` por falta de `.env`, já descrito em `README.md:8`. |
| 4 | Sem quebra para o uso do app | ✅ | Leitura do código instalado mais os testes pontuais; ver abaixo. |

Contagem: 3 ✅ / 1 ❌ (pendente de evidência, sem falha observada).

## Diff do lock

- Dependência nova do `pki-framework`: `symfony/polyfill-intl-normalizer` `^1.20` (`composer.lock:5695`). Já estava no lock (`composer.lock:7108`, em `packages`) e está instalada na v1.43.0. Nenhum pacote entra ou sai.
- `roave/security-advisories` sai só do `require-dev` do `pki-framework`; sem efeito no projeto.
- `source` e `dist` apontam para os mesmos repositórios de antes, com a mesma referência entre si. O `vendor` tem as versões e referências do lock.
- 1.7.0 em vez da correção mínima 1.6.5: aceita pela faixa `^1.2.1` do consumidor (`composer.lock:8841`).

## Uso pelo app

**`pki-framework`**: `minishlink/web-push` (`composer.json:19`) → `web-token/jwt-library` (`composer.lock:3033`) → `pki-framework` (`composer.lock:8841`). É o único consumidor (`composer why`), e o app não usa `SpomkyLabs\` nem `Jose\` diretamente.
O único envio é `WebPushSender.php:20-37`. A assinatura VAPID usa ES256 (`minishlink/web-push/src/VAPID.php:157`) e a cifra usa `Encryption.php:300-301`. Ambas passam por `ECKey::convertPublicKeyToPEM` e `convertPrivateKeyToPEM` (`web-token/jwt-library/Core/Util/ECKey.php:88-124`), que montam o DER com `pack()` e não chamam o `pki-framework`. Por leitura, o envio não executa o pacote atualizado, nem o trecho do aviso (cadeia de certificados).

**`nesbot/carbon`**: exigido por `laravel/framework` (`composer.lock:1405`, `^3.8.4`) e `laravel/pulse` (`composer.lock:1757`). O app usa sobretudo `createFromFormat`, `parse`, `now`, `canBeCreatedFromFormat` (`CashierPeriodData.php:41`) e `diffInDays` (`PeriodWithinOneYear.php:39`), todos presentes na 3.17.0. Os formatos do app são numéricos (`!Y-m-d`, `Y-m-d H:i`, `H:i`) e não entram no ramo de am/pm (`Creator.php:581-594`). A leitura de eras fica em `createFromIsoFormat` (`Creator.php:713`), que o app não chama.

## G6

- Isolamento por tenant/unidade, throttle, cache, i18n, envelope, N+1, migração: n.a., nenhum código do app muda. `QueryBudgetTest` passou.
- Fronteiras: n.a. pelo mesmo motivo; `ArchitectureTest` passou.
- Segredo no diff: nenhum.

## Achados

CRITICAL: 0. IMPORTANTE: 0.

- **MENOR** `backend/src/Domain/Notification/Tests/Unit/WebPushSenderTest.php:21` (pré-existente): o teste chama `send([])`, então nenhum teste cifra ou assina um push de verdade, e a suíte verde não prova o envio. Deveria enviar para uma inscrição com chave gerada e cliente HTTP falso (regra: teste que prova o comportamento). Não bloqueia: o caminho não usa o `pki-framework`. Registrar como follow-up.

## Não verificado

- Suíte inteira (AC3).
- Changelog: nenhum dos dois pacotes traz CHANGELOG ou UPGRADE no `vendor`, e o código antigo não foi comparado com o novo. O AC4 vem da leitura da versão instalada.
- Envio real de push a um navegador.

## Veredito

**APROVADA**, condicionada à saída verde da suíte inteira (AC3). Se ela falhar, o veredito passa a `CORRIGIR`.
