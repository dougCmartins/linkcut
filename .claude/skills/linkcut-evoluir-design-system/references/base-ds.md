# Base do design system do linkcut

O que JÁ está definido e vale como referência. Só vale para o linkcut. [PREENCHER] = lacuna: não invente.

- Tokens: `frontend/src/styles/core.css`, Tailwind 4 com `@theme inline` (linha ~51). Fontes: sans Inter, display Manrope. Cores semânticas: `page`, `surface`, `raised`, `ink`, `muted`, `line`, `accent`, `on-accent`, `danger`, `success` (todas via CSS var). Também `shadow-soft`, `shadow-float`, `radius-card`.
- Modos: `[data-mode='dark'|'light']`. Paletas da barbearia: `[data-theme=default|classic|ocean|forest|wine|minimal]`, cada uma com claro e escuro.
- Componentes base em `frontend/src/components/ui` (prefixo `Base*` para os genéricos): AuthCardLayout, AuthHeading, AuthSplitLayout, AuthSwitch, AvatarImage, BaseButton (+ `buttonSkin.ts`), BaseCard, BaseTabs, ChoiceChips, HorizontalScroller, ImageUploader, InfoTooltip, MetricCard, OtpInput, PaletteToggle, ProfileLinkIcon, SelectField, ShareButton, ShareSheet, SmartImage, SocialIcon, SocialLinks, TextArea, TextField, ToggleSwitch, UndoToast.
- Com teste: BaseTabs, buttonSkin, HorizontalScroller, InfoTooltip, OtpInput, SelectField, ShareSheet, ToggleSwitch. Os demais não têm.
- Documentação: não há Storybook. Referências visuais em `docs/screenshots/` (ler só sob demanda).
- Regras de frontend: `.cursor/rules/vue-frontend.md` e `.cursor/rules/09-frontend.md`. Atenção: `.cursor/rules/04-architecture.md` também contém regras de Vue (arquivo com nome trocado).
- Figma: conector Figma do claude.ai com leitura (`get_design_context`, `get_screenshot`, `get_metadata`). Arquivo de referência da página da marca: "Linktree UI Kit" citado em `docs/decisoes/0001-filiais-e-equipe.md`, seção 3. [PREENCHER: arquivo do DS próprio, se houver]
- Padrões aprovados (atualizar a cada rodada):
  - **SelectField (rodada 1):** botão + lista própria (`combobox`/`listbox`), nunca `<select>` nativo. Campo e lista usam `rounded-button` com `--control-height` 2.75rem; opções, 2.25rem. Seta de traço fino dentro do `px-5`. Lista `z-[35]` (acima da SaveBar, abaixo dos avisos), até 16rem, abre para cima se faltar espaço. Sem Teleport: dentro de contêiner com overflow, pode ser cortada. Nos testes: `getByRole('combobox', { name })`, abrir e clicar na `option`; para afirmar ausência de opção, abrir a lista antes.
  - **Forma dos campos:** só o SelectField segue o formato do botão. TextField (`rounded-full`) e TextArea (`1.25rem`) não seguem; mudar isso é sistêmico e precisa de aprovação.
  - **ToggleSwitch (rodada 1):** usar `hide-label` quando a linha já mostra o nome; o label continua como nome acessível.
  - **Modo do visitante (rodada 1):** `useVisitorMode(slug)` salva em `linkcut.visitorMode.<slug>`. Sem escolha, vale o modo da barbearia. A chave global antiga é ignorada.
- Backlog: `docs/planos/design-system/` (último arquivo de auditoria/rodada).
