# B-0042: revisão independente (livewire/livewire no backend)

Escopo: diff não commitado sobre `4fcadd4`; em código, só `backend/composer.lock`.
Limite: as regras deste revisor só permitem `git diff/log/show`, `ls` e `grep`. Os comandos foram executados pelo linkcut-verificador. O revisor leu os logs brutos do audit, do validate, das rotas e dos testes filtrados, sem repetir os comandos. A suíte inteira, o `pint` e o `npm audit` chegaram só como relato, sem log.

## Critérios de aceite

| # | AC | Status | Evidência |
|---|----|--------|-----------|
| 1 | `composer audit --no-dev` sai 0 | ✅ | Log: "No security vulnerability advisories found.", `exit=0`. v4.4.14 (`backend/composer.lock:2931`) está fora da faixa `>=4.3.2,<4.4.14` |
| 2 | Só `livewire/livewire` muda no lock; `composer.json` intacto; `composer validate` sem erro | ✅ | `git diff --stat HEAD`: 1 arquivo, 6 linhas a mais e 6 a menos, todas no bloco do pacote (v4.4.13 → v4.4.14). `git diff --quiet HEAD -- composer.json` sai 0. Exigência do Pulse: `^3.6.4\|^4.0` (`backend/composer.lock:1756`). Log do validate: "./composer.json is valid", sem aviso de lock desatualizado, `exit=0` |
| 3 | A aplicação sobe; `ObservabilityTest` e `ArchitectureTest` verdes | ✅ | Log do `route:list --path=livewire`: "Showing [9] routes", `exit=0`. Log dos testes: `ArchitectureTest` com 2 aprovados e `ObservabilityTest` com 7 avisos de `file_get_contents`; "7 warnings, 2 passed (21 assertions)", nenhuma falha, `exit=0` |

Contagem: 3 ✅ / 0 ❌.

Os 7 avisos são os já registrados em `docs/planos/bugs/README.md:8` (falta do `.env`), não falhas. A instalação local está na v4.4.14, com a mesma referência do lock (`backend/vendor/composer/installed.json:3390`), então os testes exercitaram o patch.

Relato recebido, sem log conferido: suíte inteira com exit 0 (1086 warnings, 41 passed, 5814 asserções), `pint --test` ok e `npm audit --omit=dev --audit-level=high` com 0 vulnerabilidades.

## Risco de a página `/pulse` quebrar

Baixo por leitura, não descartado. É uma versão de correção, o `laravel/pulse` segue em v1.12.0 e não há `config/livewire.php` nem `public/vendor` publicados que possam ficar defasados. Não há `WithPagination` no Pulse, em `app`, `src` ou `resources` (`grep` sem resultado). O código da 4.4.13 não estava disponível, então a diferença entre as duas versões não foi lida.

O que os testes existentes provam:
- `ObservabilityTest › test_pulse_asks_for_basic_auth_outside_local`: sem credencial ou com senha errada, `/pulse` responde 401. A resposta sai em `AuthorizePulse.php:31`, antes de o painel ser montado.
- `ObservabilityTest › test_pulse_opens_with_the_right_credentials`: com a credencial certa, a resposta não é 401.

O que não provam:
- Que a página abre. A asserção é `assertNotSame(401, ...)` (`ObservabilityTest.php:106`), então um erro 500 também passa.
- Que os cartões carregam. Eles são `#[Lazy]` (por exemplo, `TenantUsage.php:14`): o conteúdo vem numa segunda chamada do Livewire, que nenhum teste em `backend/tests` faz.
- Que a atualização a cada 5 s (`wire:poll.5s`, `tenant-usage.blade.php:8`) e o JavaScript funcionam no navegador.

Pendente, não bloqueia: abrir `/pulse` com a credencial certa e conferir que os cartões carregam e se atualizam (smoke do dono). O status HTTP não depende de navegador: trocar a asserção do achado 1 por `assertOk()` já o mede.

## Achados

1. **MENOR, anterior ao patch, não bloqueia** `backend/tests/Feature/ObservabilityTest.php:106`
   - Está: `assertNotSame(401, ...)` aceita 500, apesar de o nome do teste dizer que o Pulse abre.
   - Deveria: `assertOk()` e, de preferência, um teste que carregue o cartão `pulse.tenant-usage`. Regra: `CLAUDE.md`, item 4, e o critério desta revisão sobre teste que não prova o comportamento.
   - Situação: o orquestrador informou que inclui o achado no quadro de bugs.

Total: 0 CRITICAL, 0 IMPORTANTE, 1 MENOR.

## Veredito

**APROVADA**. O primeiro parecer era CORRIGIR só por falta de prova; os logs foram recebidos e conferidos depois, com o lock inalterado.
