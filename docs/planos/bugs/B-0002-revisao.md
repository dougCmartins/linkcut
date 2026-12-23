# B-0002: revisão independente (G5, G6, G10)

Escopo: diff não commitado de `backend/composer.lock` (196+/200-). Limite do revisor: só leitura (`git diff/log/show`, `ls`, `grep`). As saídas de `composer validate`, `composer audit`, `pint` e `php artisan test` foram recebidas do coordenador, não reexecutadas.

## Critérios de aceite

| # | AC | Status | Evidência |
|---|----|--------|-----------|
| 1 | `composer audit --no-dev` sai 0 sem ignorar avisos por config | ✅ | Saída recebida: exit 0. `backend/composer.json` não tem `config.audit` e não há `config.json` global em `~/.config/composer`. As versões do lock saem das faixas anotadas no bug (symfony 7.4.27, guzzle 7.19.1, laravel 12.78.0, phpseclib 4.0.5). |
| 2 | Só `composer.lock` muda; sem major, pacote novo/removido ou origem estranha | ✅ | `git diff --stat`: 1 arquivo. 152 pacotes antes e depois, nenhuma linha `name` de pacote no diff, `content-hash` igual. Só minor/patch. Todo `dist` alterado aponta para o mesmo repositório `api.github.com/repos/...` de antes, com commit de 40 hex, e `source.reference` igual a `dist.reference`. A exigência nova `symfony/polyfill-php83` (http-foundation) já estava no lock. |
| 3 | Suíte e pint verdes | ✅ | Saídas recebidas: `pint` exit 0; `php artisan test` exit 0 (39 passed + 860 warnings de `file_get_contents` por falta de `.env`, 4489 asserções). |

Contagem: 3 ✅ / 0 ❌.

## Quebra de comportamento nos saltos minor

| Pacote | Resultado |
|---|---|
| laravel/pulse 1.8.1 → 1.12.0 | Sem quebra encontrada. A migration publicada é idêntica à do pacote; `config/pulse.php` e `dashboard.blade.php` só diferem pelas customizações do projeto (`AuthorizePulse`, `basic_auth`, `TenantRequests`, card de tenants). As APIs do card (`Card::aggregate`, `periodForHumans`, componentes `x-pulse::*`) seguem com a assinatura usada. O pacote deixou de aceitar Laravel 10/11 e PHP 8.1; o projeto usa 12 e 8.3. |
| laravel/framework 12.75 → 12.78 | Sem quebra observada na suíte. O pacote não traz changelog no `vendor`; as mudanças internas não foram lidas uma a uma. |
| guzzlehttp/guzzle 7.17.2 → 7.19.1 | Changelog lido. A mudança com efeito externo é parar de ler `HTTP_PROXY` de `$_SERVER`; nenhum uso de proxy encontrado no repo (`.env*` não consultado). Os usos diretos (`AddressGeocoder.php`, `Heartbeat.php`) são GET simples com timeout e `catch`. |
| phpseclib/phpseclib 4.0.3 → 4.0.5 | Uso indireto: `passport:keys` (`RSA::createKey`, `getPublicKey`), métodos presentes na 4.0.5, e o driver Facebook do socialite, que o projeto não usa. A geração de chaves não foi executada nesta revisão. |

## Achados

Nenhum CRITICAL ou IMPORTANTE.

- **MENOR** `backend/tests/Feature/ObservabilityTest.php:106` (pré-existente): o teste do `/pulse` com credencial certa só confere `assertNotSame(401, ...)`, então passaria com 500. Além disso, `TenantUsage` é `#[Lazy]` e a suíte não renderiza o conteúdo do card. A suíte verde, portanto, não prova o painel no Pulse 1.12 / Livewire 4.4.13; a compatibilidade acima vem de leitura. Deveria usar `assertOk()` e ter um teste do card (regra: teste que prova o comportamento). Até lá, abrir `/pulse` uma vez após o deploy.
- **MENOR** `backend/docker/entrypoint.sh:69` (pré-existente): o start roda `cache:clear`, mas não `view:clear`, e `storage` é volume persistente (`docker-compose.prod.yml:29`). O Blade só recompila se o arquivo-fonte for mais novo que o compilado, e as views do pacote vêm com a data do release; uma view de `vendor` alterada pode continuar na versão antiga após o deploy. Nas duas views do Pulse comparadas com o compilado anterior (`pulse`, `period-selector`) não há mudança de conteúdo, então não vi efeito neste upgrade. Deveria incluir `php artisan view:clear`.

Os dois ficam fora do escopo do AC2 (só o lock muda): registrar como follow-up.

## Veredito

**APROVADA**. G7 e G8 n.a., conforme informado.
