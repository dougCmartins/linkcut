# Checklist de auditoria do design system

Severidade: **bloqueante** (quebra visual/funcional, a11y crítica, valor fora de token em componente base) · **importante** (inconsistência entre componentes, prop/variante faltando, falta de doc/story) · **menor** (nome, organização).

- [ ] **Tokens**: cor, spacing, radius, tipografia, sombra só via token; nada de hex/px solto em componente. Tokens duplicados ou com mesmo valor e papéis diferentes.
- [ ] **Componentes**: API consistente (nomes de props, `variant`/`size`, eventos, slots) entre componentes irmãos; tipagem TS das props; estados (hover, focus-visible, disabled, loading, erro).
- [ ] **Duplicação**: dois componentes para o mesmo fim; componente de tela que deveria estar no DS.
- [ ] **Acessibilidade**: foco visível, navegação por teclado, `aria-*`, contraste, botão só com ícone rotulado.
- [ ] **Responsivo**: breakpoints via token/config, sem media query solta.
- [ ] **Documentação**: não há Storybook; uso correto descrito no próprio componente ou em `base-ds.md`.
- [ ] **Uso nas telas**: telas usando o DS ou recriando estilos à mão.
- [ ] **Testes**: componentes base com teste de comportamento.

Para cada achado: `arquivo:linha`, o que está, o que deveria (com o padrão de referência já existente no DS), consumidores afetados.
