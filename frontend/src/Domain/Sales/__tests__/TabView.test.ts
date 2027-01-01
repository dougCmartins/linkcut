import { afterEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen, waitFor } from '@testing-library/vue'
import App from '@/App.vue'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import { useTwoUnits } from '@/Domain/Cashier/__tests__/fakeCashierApi'
import { useTabStore } from '../tab.store'
import { toTab } from '../tab.api'
import { envelope, holdFirstRequest, installFakeApi } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'
import { installFakeTabApi, tabBody } from './fakeSalesApi'

const spaced = (text: string | null) => text?.replace(/\s/g, ' ') ?? ''
/** Lets every answer already on its way reach the screen. */
const settle = () => new Promise((resolve) => setTimeout(resolve, 20))
const button = (name: string) => screen.getByRole('button', { name }) as HTMLButtonElement
/** The screen takes one action at a time: waits until the previous one is over. */
const idle = (name: string) => waitFor(() => expect(button(name).disabled).toBe(false))
const emptyTab = () => tabBody({ items: [], payments: [], total_in_cents: 0, paid_in_cents: 0 })
/** The text of the metric card with this label. */
const metric = (label: string) => spaced(screen.getByText(label, { selector: 'article p' }).closest('article')!.textContent)

function signIn(role: string) {
  useAuthStore().startSession({
    accessToken: 'a',
    refreshToken: 'r',
    accessExpiresAt: Date.now() + 60_000,
    refreshExpiresAt: Date.now() + 120_000,
    user: {
      id: 7,
      tenantId: 10,
      name: 'Rafa',
      email: 'rafa@example.com',
      phoneMasked: null,
      role,
      twoFactorChannel: null,
      availableChannels: [],
    },
  })
}

async function renderTab(role = 'owner') {
  let organization!: ReturnType<typeof useTwoUnits>
  const view = renderWithPlugins({ template: '<RouterView />' }, {}, () => {
    signIn(role)
    organization = useTwoUnits()
  })
  await view.router.push('/painel/comandas/1')
  await screen.findByText('Total')
  return { ...view, organization }
}

async function pick(field: string, option: RegExp | string) {
  await fireEvent.click(await screen.findByRole('combobox', { name: field }))
  await fireEvent.click(screen.getByRole('option', { name: option }))
}

async function pay(method: string, amount: string) {
  await fireEvent.click(screen.getByRole('radio', { name: method }))
  await fireEvent.update(screen.getByLabelText('Valor (R$)'), amount)
  await fireEvent.click(button('Registrar pagamento'))
}

describe('TabView', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('adds a product and shows the total', async () => {
    // Arrange
    const { calls } = installFakeTabApi(emptyTab())
    await renderTab()
    await fireEvent.click(await screen.findByRole('combobox', { name: 'Produto' }))
    expect(screen.queryByRole('option', { name: /Cera antiga/ })).toBeNull()

    // Act
    await fireEvent.click(screen.getByRole('option', { name: /Pomada/ }))
    await fireEvent.click(button('Adicionar produto'))

    // Assert
    expect(await screen.findByRole('button', { name: 'Remover Pomada' })).toBeTruthy()
    expect(metric('Total')).toContain('R$ 30,00')
    expect(calls.find((call) => call.method === 'POST')?.body).toEqual({ kind: 'product', ref_id: 4, quantity: 1 })
  })

  it('shows a hidden price, not zero, to who may not see prices', async () => {
    // Arrange
    const product = { id: 4, name: 'Pomada', price_in_cents: null, description: null, image: null, is_active: true, position: 1 }
    installFakeTabApi(emptyTab(), { 'GET /products': () => ({ status: 200, body: [product] }) })
    await renderTab('barber')

    // Act
    await fireEvent.click(await screen.findByRole('combobox', { name: 'Produto' }))

    // Assert
    expect(spaced(screen.getByRole('option').textContent).trim()).toBe('Pomada · —')
  })

  it('shows that the products are loading', async () => {
    // Arrange
    installFakeTabApi(emptyTab())
    const held = holdFirstRequest('/products')

    // Act
    await renderTab()
    await held.started()

    // Assert
    expect(screen.getByRole('status').textContent).toContain('Carregando os produtos')
    expect(screen.queryByRole('combobox', { name: 'Produto' })).toBeNull()

    // Act
    held.release()

    // Assert
    expect(await screen.findByRole('combobox', { name: 'Produto' })).toBeTruthy()
    expect(screen.queryByRole('status')).toBeNull()
  })

  it('removes an item', async () => {
    // Arrange
    const { calls } = installFakeTabApi(tabBody({ payments: [], paid_in_cents: 0 }))
    await renderTab()

    // Act
    await fireEvent.click(button('Remover Pomada'))

    // Assert
    expect(await screen.findByText('Nenhum item na comanda.')).toBeTruthy()
    expect(metric('Total')).toContain('R$ 0,00')
    expect(calls.filter((call) => call.method === 'DELETE').map((call) => call.path)).toEqual(['/sales/tabs/1/items/10'])
  })

  it('does not offer to remove the service of an appointment', async () => {
    // Arrange
    const service = { ...tabBody().items[0]!, id: 11, kind: 'service' as const, name: 'Corte' }
    installFakeTabApi(tabBody({ booking_request_id: 5, items: [service, tabBody().items[0]!] }))

    // Act
    await renderTab()

    // Assert
    expect(screen.getByText('Corte')).toBeTruthy()
    expect(screen.queryByRole('button', { name: 'Remover Corte' })).toBeNull()
    expect(button('Remover Pomada')).toBeTruthy()
  })

  it('records a split payment and shows what is left', async () => {
    // Arrange
    const { calls } = installFakeTabApi(tabBody({ payments: [], paid_in_cents: 0 }))
    await renderTab()

    // Act
    await pay('Dinheiro', '10,00')
    await waitFor(() => expect(metric('Restante')).toContain('R$ 20,00'))
    await pay('Pix', '25,00')

    // Assert: more than the total does not block (D11)
    await waitFor(() => expect(metric('Restante')).toContain('-R$ 5,00'))
    expect(calls.filter((call) => call.method === 'POST').map((call) => call.body)).toEqual([
      { method: 'cash', amount_in_cents: 1000 },
      { method: 'pix', amount_in_cents: 2500 },
    ])
    await waitFor(() => expect(button('Fechar comanda').disabled).toBe(false))
  })

  it('card asks for brand and kind', async () => {
    // Arrange
    const { calls } = installFakeTabApi(tabBody({ payments: [], paid_in_cents: 0 }))
    await renderTab()
    const posts = () => calls.filter((call) => call.method === 'POST')

    // Act
    await pay('Cartão', '30,00')

    // Assert
    expect(screen.getByText('Escolha crédito ou débito.')).toBeTruthy()
    expect(screen.getByText('Escolha a bandeira.')).toBeTruthy()
    expect(posts()).toHaveLength(0)

    // Act
    await fireEvent.click(screen.getByRole('radio', { name: 'Débito' }))
    await pick('Bandeira', 'Elo')
    await fireEvent.click(button('Registrar pagamento'))

    // Assert
    expect(await screen.findByText('Cartão · Débito · Elo')).toBeTruthy()
    expect(posts()[0]?.body).toEqual({ method: 'card', amount_in_cents: 3000, card_kind: 'debit', card_brand: 'elo' })
  })

  it('closes the tab and shows the summary', async () => {
    // Arrange
    installFakeTabApi(tabBody())
    await renderTab()

    // Act
    await fireEvent.click(button('Fechar comanda'))

    // Assert
    expect(await screen.findByText('Comanda fechada')).toBeTruthy()
    expect(screen.getByText('Pomada')).toBeTruthy()
    expect(screen.getByText('Cartão · Débito · Elo')).toBeTruthy()
    expect(metric('Total')).toContain('R$ 30,00')
    expect(metric('Restante')).toContain('R$ 20,00')
  })

  it('shows the translated API error', async () => {
    // Arrange
    installFakeTabApi(emptyTab(), { 'POST /sales/tabs/:id/close': () => envelope('TAB_EMPTY', 422) })
    await renderTab()

    // Act
    await fireEvent.click(button('Fechar comanda'))

    // Assert
    expect((await screen.findByRole('alert')).textContent).toContain('Adicione pelo menos um item antes de fechar a comanda.')
    expect(button('Fechar comanda').disabled).toBe(false)
  })

  it('shows the closed cash session error with its date', async () => {
    // Arrange
    const refusal = () => envelope('CASH_SESSION_CLOSED', 409, { cash_session_id: 3, business_date: '2026-12-26' })
    installFakeTabApi(emptyTab(), { 'POST /sales/tabs/:id/payments': refusal })
    await renderTab()

    // Act
    await pay('Dinheiro', '10,00')

    // Assert
    expect((await screen.findByRole('alert')).textContent?.trim()).toBe(
      'Esse dinheiro está no caixa de 26 de dez, que já foi fechado. Reabra esse caixa primeiro.',
    )
  })

  it('shows the translated error when the tab cannot be loaded, and retries', async () => {
    // Arrange
    installFakeTabApi(tabBody(), { 'GET /sales/tabs/:id': () => envelope('TAB_NOT_FOUND', 404) })
    const { router } = renderWithPlugins({ template: '<RouterView />' }, {}, () => signIn('owner'))

    // Act
    await router.push('/painel/comandas/1')

    // Assert
    expect((await screen.findByRole('alert')).textContent).toContain('Esta comanda não existe mais.')

    // Act
    installFakeTabApi(tabBody())
    await fireEvent.click(button('Tentar de novo'))

    // Assert
    expect(await screen.findByText('Pomada')).toBeTruthy()
  })

  it('closed tab has no edit controls', async () => {
    // Arrange
    installFakeTabApi(tabBody({ status: 'closed' }))

    // Act
    await renderTab()

    // Assert
    expect(screen.getByText('Pomada')).toBeTruthy()
    expect(screen.queryByRole('button', { name: 'Remover Pomada' })).toBeNull()
    expect(screen.queryByRole('combobox')).toBeNull()
    expect(screen.queryByRole('radio')).toBeNull()
    expect(screen.queryByRole('textbox')).toBeNull()
    expect(screen.queryByRole('button', { name: 'Editar Pomada' })).toBeNull()
    for (const name of ['Adicionar gorjeta', 'Aplicar desconto', 'Adicionar produto', 'Registrar pagamento', 'Fechar comanda', 'Descartar comanda']) {
      expect(screen.queryByRole('button', { name })).toBeNull()
    }
  })

  it('only the owner sees reopen', async () => {
    // Arrange
    installFakeTabApi(tabBody({ status: 'closed', booking_request_id: 5 }))
    const barber = await renderTab('barber')
    expect(screen.queryByRole('button', { name: 'Reabrir comanda' })).toBeNull()
    barber.unmount()

    // Act
    await renderTab()
    await fireEvent.click(button('Reabrir comanda'))

    // Assert
    expect(await screen.findByRole('button', { name: 'Fechar comanda' })).toBeTruthy()
  })

  it('owner discards an open tab after confirming', async () => {
    // Arrange
    const { calls } = installFakeTabApi(emptyTab())
    const confirm = vi.fn(() => false)
    vi.stubGlobal('confirm', confirm)
    const { router } = await renderTab()
    const deletes = () => calls.filter((call) => call.method === 'DELETE').map((call) => call.path)

    // Act
    await fireEvent.click(button('Descartar comanda'))

    // Assert
    expect(deletes()).toEqual([])

    // Act
    confirm.mockReturnValue(true)
    await fireEvent.click(button('Descartar comanda'))

    // Assert
    await waitFor(() => expect(router.currentRoute.value.fullPath).toBe('/painel/comandas'))
    expect(deletes()).toEqual(['/sales/tabs/1'])
  })

  it('team barber has no discard', async () => {
    // Arrange
    installFakeTabApi(tabBody({ booking_request_id: 5 }))

    // Act
    await renderTab('barber')

    // Assert
    expect(button('Fechar comanda')).toBeTruthy()
    expect(screen.queryByRole('button', { name: 'Descartar comanda' })).toBeNull()
  })

  it('leaves the tab of the previous unit and drops its late answer', async () => {
    // Arrange
    installFakeTabApi(tabBody(), { 'POST /sales/tabs/:id/close': () => envelope('SERVER_ERROR', 500) })
    const held = holdFirstRequest('/sales/tabs/1/close')
    const { organization, router } = await renderTab()
    await fireEvent.click(button('Fechar comanda'))
    await held.started()

    // Act
    await organization.selectUnit(11).catch(() => undefined)
    held.release()
    await settle()

    // Assert
    expect(router.currentRoute.value.fullPath).toBe('/painel/comandas')
    expect(screen.queryByRole('alert')).toBeNull()
    expect(useTabStore().current).toBeNull()
  })

  it('sends a team barber to the panel when the unit changes', async () => {
    // Arrange
    installFakeTabApi(tabBody({ booking_request_id: 5 }))
    const { organization, router } = await renderTab('barber')
    // The guard also lands on '/painel' from the owner's list, so what counts is where the screen asked to go.
    const replace = vi.spyOn(router, 'replace')

    // Act
    await organization.selectUnit(11).catch(() => undefined)

    // Assert
    await waitFor(() => expect(replace).toHaveBeenCalledWith('/painel'))
  })

  it('owner sees courtesy, discount and edit controls', async () => {
    // Arrange
    const { calls } = installFakeTabApi(tabBody({ payments: [], paid_in_cents: 0 }))
    await renderTab()
    const sent = (method: string) => calls.filter((call) => call.method === method).map((call) => call.body)

    // Act
    await fireEvent.click(button('Editar Pomada'))
    await fireEvent.click(screen.getByRole('switch', { name: 'Cortesia' }))

    // Assert
    await waitFor(() => expect(metric('Total')).toContain('R$ 0,00'))
    expect(screen.getByRole('switch', { name: 'Cortesia' }).getAttribute('aria-checked')).toBe('true')

    // Act
    await idle('Salvar desconto')
    await fireEvent.update(screen.getByLabelText('Desconto no item (R$)'), '5,00')
    await fireEvent.click(button('Salvar desconto'))

    // Assert: a discount takes the courtesy off
    expect(await screen.findByText(/Desconto de R\$\s5,00/)).toBeTruthy()
    expect(screen.getByRole('switch', { name: 'Cortesia' }).getAttribute('aria-checked')).toBe('false')

    // Act
    await idle('Salvar valor')
    await fireEvent.update(screen.getByLabelText('Valor do item (R$)'), '40,00')
    await fireEvent.click(button('Salvar valor'))
    await waitFor(() => expect(metric('Total')).toContain('R$ 40,00'))
    await idle('Aplicar desconto')
    await fireEvent.click(screen.getByRole('radio', { name: 'Porcentagem' }))
    await fireEvent.update(screen.getByLabelText('Desconto (%)'), '10')
    await fireEvent.click(button('Aplicar desconto'))

    // Assert
    await waitFor(() => expect(metric('Total')).toContain('R$ 36,00'))

    // Act
    await idle('Aplicar desconto')
    await fireEvent.click(screen.getByRole('radio', { name: 'Valor' }))
    await fireEvent.update(screen.getByLabelText('Desconto (R$)'), '15,00')
    await fireEvent.click(button('Aplicar desconto'))

    // Assert
    await waitFor(() => expect(metric('Total')).toContain('R$ 25,00'))
    expect(sent('PATCH')).toEqual([{ is_courtesy: true }, { discount_in_cents: 500 }, { charged_in_cents: 4000 }])
    expect(sent('PUT')).toEqual([{ percent: 10 }, { discount_in_cents: 1500 }])
  })

  it('team barber does not', async () => {
    // Arrange
    const courtesy = { ...tabBody().items[0]!, is_courtesy: true, charged_in_cents: 0, discount_in_cents: 3000 }
    installFakeTabApi(tabBody({ booking_request_id: 5, items: [courtesy] }))

    // Act
    await renderTab('barber')

    // Assert: the barber reads the courtesy but has no control over it
    expect(screen.getByText('Pomada')).toBeTruthy()
    expect(screen.getByText('Cortesia')).toBeTruthy()
    expect(screen.queryByRole('button', { name: 'Editar Pomada' })).toBeNull()
    expect(screen.queryByRole('switch')).toBeNull()
    expect(screen.queryByRole('button', { name: 'Aplicar desconto' })).toBeNull()
    expect(screen.queryByRole('radio', { name: 'Porcentagem' })).toBeNull()
    expect(button('Adicionar gorjeta')).toBeTruthy()
  })

  it('does not offer the price of a courtesy as its discount', async () => {
    // Arrange
    const { calls } = installFakeTabApi(tabBody({ payments: [], paid_in_cents: 0 }))
    await renderTab()
    await fireEvent.click(button('Editar Pomada'))
    const courtesy = screen.getByRole('switch', { name: 'Cortesia' })
    const field = () => screen.getByLabelText('Desconto no item (R$)') as HTMLInputElement
    const before = field()

    // Act
    await fireEvent.click(courtesy)
    await waitFor(() => expect(courtesy.getAttribute('aria-checked')).toBe('true'))
    await idle('Salvar desconto')
    await fireEvent.click(button('Salvar desconto'))

    // Assert: nothing to confirm by accident, and the fields were refilled in place
    expect(field().value).toBe('')
    expect(field()).toBe(before)
    expect(calls.filter((call) => call.method === 'PATCH').map((call) => call.body)).toEqual([{ is_courtesy: true }])
    expect(courtesy.getAttribute('aria-checked')).toBe('true')
  })

  it('fills the item value with the charge plus the discount', async () => {
    // Arrange
    const discounted = { ...tabBody().items[0]!, charged_in_cents: 2500, discount_in_cents: 500 }
    installFakeTabApi(tabBody({ items: [discounted] }))
    await renderTab()

    // Act
    await fireEvent.click(button('Editar Pomada'))

    // Assert
    expect((screen.getByLabelText('Valor do item (R$)') as HTMLInputElement).value).toBe('30,00')
    expect((screen.getByLabelText('Desconto no item (R$)') as HTMLInputElement).value).toBe('5,00')
  })

  it('sends nothing when the discount is saved as it was filled', async () => {
    // Arrange
    const discounted = { ...tabBody().items[0]!, charged_in_cents: 2500, discount_in_cents: 500 }
    const { calls } = installFakeTabApi(tabBody({ items: [discounted] }))
    await renderTab()
    await fireEvent.click(button('Editar Pomada'))
    const patches = () => calls.filter((call) => call.method === 'PATCH').map((call) => call.body)
    const save = async (text?: string) => {
      if (text !== undefined) await fireEvent.update(screen.getByLabelText('Desconto no item (R$)'), text)
      await fireEvent.click(button('Salvar desconto'))
      await settle()
    }

    // Act: untouched, then the same amount written another way
    await save()
    await save('5')

    // Assert
    expect(patches()).toEqual([])

    // Act: a value typed and put back does not hold the other field
    await fireEvent.update(screen.getByLabelText('Valor do item (R$)'), '40,00')
    await fireEvent.update(screen.getByLabelText('Valor do item (R$)'), '30,00')
    await save('6,00')

    // Assert
    expect(patches()).toEqual([{ discount_in_cents: 600 }])
  })

  it('sends nothing when the value is saved as it was filled', async () => {
    // Arrange
    const discounted = { ...tabBody().items[0]!, charged_in_cents: 2500, discount_in_cents: 500 }
    const { calls } = installFakeTabApi(tabBody({ items: [discounted] }))
    await renderTab()
    await fireEvent.click(button('Editar Pomada'))
    const patches = () => calls.filter((call) => call.method === 'PATCH').map((call) => call.body)
    const save = async (text?: string) => {
      if (text !== undefined) await fireEvent.update(screen.getByLabelText('Valor do item (R$)'), text)
      await fireEvent.click(button('Salvar valor'))
      await settle()
    }

    // Act: untouched, then the same amount written another way
    await save()
    await save('30')

    // Assert
    expect(patches()).toEqual([])

    // Act: a discount typed and put back does not hold the other field
    await fireEvent.update(screen.getByLabelText('Desconto no item (R$)'), '9,00')
    await fireEvent.update(screen.getByLabelText('Desconto no item (R$)'), '5,00')
    await save('40,00')

    // Assert
    expect(patches()).toEqual([{ charged_in_cents: 4000 }])
  })

  it('refuses a percent out of 1 to 100 before asking the API', async () => {
    // Arrange
    const { calls } = installFakeTabApi(tabBody({ payments: [], paid_in_cents: 0 }))
    await renderTab()
    await fireEvent.click(screen.getByRole('radio', { name: 'Porcentagem' }))
    const apply = async (percent: string) => {
      await idle('Aplicar desconto')
      await fireEvent.update(screen.getByLabelText('Desconto (%)'), percent)
      await fireEvent.click(button('Aplicar desconto'))
    }
    const puts = () => calls.filter((call) => call.method === 'PUT').map((call) => call.body)

    for (const percent of ['0', '-5', '101', '150', '10,5', '']) {
      // Act
      await apply(percent)

      // Assert
      expect(screen.getByText('Informe uma porcentagem inteira, de 1 a 100.')).toBeTruthy()
    }
    expect(puts()).toEqual([])

    // Act
    await apply('1')
    await apply('100')

    // Assert
    await waitFor(() => expect(puts()).toEqual([{ percent: 1 }, { percent: 100 }]))
    expect(screen.queryByText('Informe uma porcentagem inteira, de 1 a 100.')).toBeNull()
  })

  it('keeps the percent mode after applying, and follows a discount changed by another path', async () => {
    // Arrange
    const clipped = tabBody({ items: [], discount_in_cents: 0, subtotal_in_cents: 0, total_in_cents: 0 })
    installFakeTabApi(tabBody({ payments: [], paid_in_cents: 0 }), {
      'DELETE /sales/tabs/:id/items/:itemId': () => ({ status: 200, body: clipped }),
    })
    await renderTab()
    const percent = screen.getByRole('radio', { name: 'Porcentagem' })

    // Act
    await fireEvent.click(percent)
    await fireEvent.update(screen.getByLabelText('Desconto (%)'), '10')
    await fireEvent.click(button('Aplicar desconto'))

    // Assert
    await waitFor(() => expect(metric('Total')).toContain('R$ 27,00'))
    // Asked again: a remounted form would leave the first radio detached and still checked.
    expect(screen.getByRole('radio', { name: 'Porcentagem' }).getAttribute('aria-checked')).toBe('true')

    // Act
    await idle('Aplicar desconto')
    await fireEvent.click(screen.getByRole('radio', { name: 'Valor' }))
    await fireEvent.update(screen.getByLabelText('Desconto (R$)'), '3,00')
    await fireEvent.click(button('Remover Pomada'))

    // Assert: the API shrank the discount to nothing, and so did the field
    await waitFor(() => expect((screen.getByLabelText('Desconto (R$)') as HTMLInputElement).value).toBe(''))
  })

  it('shows the closed period error on close and on reopen', async () => {
    // Arrange
    const message = 'Esta data está em um período fechado. Reabra o fechamento para fazer alterações.'
    const refusal = () => envelope('COMMISSION_PERIOD_CLOSED', 409)
    installFakeTabApi(tabBody(), { 'POST /sales/tabs/:id/close': refusal })
    const open = await renderTab()

    // Act
    await fireEvent.click(button('Fechar comanda'))

    // Assert
    expect((await screen.findByRole('alert')).textContent?.trim()).toBe(message)
    open.unmount()

    // Arrange
    installFakeTabApi(tabBody({ status: 'closed' }), { 'POST /sales/tabs/:id/reopen': refusal })
    await renderTab()

    // Act
    await fireEvent.click(button('Reabrir comanda'))

    // Assert
    expect((await screen.findByRole('alert')).textContent?.trim()).toBe(message)
  })

  it('shows the translated INVALID_DISCOUNT error', async () => {
    // Arrange
    installFakeTabApi(tabBody(), { 'PUT /sales/tabs/:id/discount': () => envelope('INVALID_DISCOUNT', 422) })
    await renderTab()

    // Act
    await fireEvent.update(screen.getByLabelText('Desconto (R$)'), '99,00')
    await fireEvent.click(button('Aplicar desconto'))

    // Assert
    expect((await screen.findByRole('alert')).textContent).toContain('Desconto ou valor não aceito.')
  })

  it('adds a tip and shows it apart from the revenue', async () => {
    // Arrange
    const { calls } = installFakeTabApi(tabBody({ payments: [], paid_in_cents: 0 }))
    await renderTab()
    const line = (label: string) => spaced(screen.getByText(label, { selector: 'dt' }).parentElement!.textContent)

    // Act
    await fireEvent.update(screen.getByLabelText('Gorjeta (R$)'), '5,00')
    await fireEvent.click(button('Adicionar gorjeta'))

    // Assert
    await waitFor(() => expect(metric('Total')).toContain('R$ 35,00'))
    expect(line('Receita')).toContain('R$ 30,00')
    expect(line('Gorjeta')).toContain('R$ 5,00')
    expect(calls.find((call) => call.method === 'POST')?.body).toEqual({ kind: 'tip', amount_in_cents: 500 })
    await waitFor(() => expect((screen.getByLabelText('Gorjeta (R$)') as HTMLInputElement).value).toBe(''))
    expect(screen.queryByRole('button', { name: 'Editar Gorjeta' })).toBeNull()
    expect(button('Remover Gorjeta')).toBeTruthy()
  })

  it('forgets the discarded tab in the store', async () => {
    // Arrange
    installFakeTabApi(emptyTab())
    renderWithPlugins({ template: '<div />' })
    const store = useTabStore()
    await store.loadTab(1)

    // Act
    await store.discard(1)

    // Assert
    expect(store.current).toBeNull()
  })

  it('does not leave for the list when the discard is answered after the screen is left', async () => {
    // Arrange
    installFakeTabApi(emptyTab())
    vi.stubGlobal('confirm', () => true)
    const { router, unmount } = await renderTab()
    const held = holdFirstRequest('/sales/tabs/1')
    await fireEvent.click(button('Descartar comanda'))
    await held.started()
    const push = vi.spyOn(router, 'push')

    // Act
    unmount()
    held.release()
    await settle()

    // Assert
    expect(push).not.toHaveBeenCalled()
  })

  it('is cleared from the store when the user leaves', async () => {
    // Arrange
    installFakeApi({})
    renderWithPlugins(App, {}, () => signIn('owner'))
    const store = useTabStore()
    store.current = toTab(tabBody())
    store.openTabs = [toTab(tabBody())]

    // Act
    useAuthStore().forget()

    // Assert
    await waitFor(() => expect(store.current).toBeNull())
    expect(store.openTabs).toEqual([])
  })
})
