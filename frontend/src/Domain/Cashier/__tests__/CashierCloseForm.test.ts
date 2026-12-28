import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import CashierView from '../CashierView.vue'
import type { CashSessionBody } from '../cashier.api'
import { formatBRL } from '@/utils/currency'
import { envelope, type FakeHandler } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'
import { installFakeCashierApi, sessionBody } from './fakeCashierApi'

const plain = (text: string | null) => (text ?? '').replace(/\s/g, ' ')
const money = (cents: number) => plain(formatBRL(cents))
const NO_SALES = /Nenhuma venda em dinheiro foi registrada/
const CONFIRM = 'Fechar o caixa com esses valores?'
const counted = () => screen.getByLabelText('Dinheiro contado') as HTMLInputElement
const carryOver = () => screen.getByLabelText('Fica para o próximo caixa') as HTMLInputElement
const click = (name: string) => fireEvent.click(screen.getByRole('button', { name }))

/** The form as the owner gets it: opened from the cashier screen, with R$ 100,00 expected. */
async function startClosing(session: Partial<CashSessionBody> = {}, routes: Record<string, FakeHandler> = {}) {
  const api = installFakeCashierApi({ session: sessionBody(session) }, routes)
  renderWithPlugins(CashierView)
  await fireEvent.click(await screen.findByRole('button', { name: 'Fechar caixa' }))
  const sent = () => api.calls.filter((call) => call.path === '/cashier/current/close').map((call) => call.body)
  return { ...api, sent }
}

describe('CashierCloseForm', () => {
  beforeEach(() => localStorage.clear())

  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('shows the difference while typing', async () => {
    // Arrange
    await startClosing()
    const region = counted().closest('form')!.querySelector('[aria-live="polite"]')!
    expect(region.textContent).toBe('')

    for (const [typed, text] of [
      ['100,00', 'Confere'],
      ['112,50', `Sobra de ${money(1_250)}`],
      ['90,00', `Falta de ${money(1_000)}`],
      ['', ''],
    ] as const) {
      // Act
      await fireEvent.update(counted(), typed)

      // Assert
      expect(plain(region.textContent)).toBe(text)
    }
  })

  it('an empty count is an error', async () => {
    // Arrange
    const { sent } = await startClosing()

    // Act
    await click('Fechar caixa')

    // Assert
    expect(screen.getByText('Informe o dinheiro contado.')).toBeTruthy()
    expect(screen.queryByRole('group', { name: CONFIRM })).toBeNull()
    await vi.waitFor(() => expect(document.activeElement).toBe(counted()))

    // Act: a typed zero is a count
    await fireEvent.update(counted(), '0')
    await click('Fechar caixa')

    // Assert
    expect(screen.getByRole('group', { name: CONFIRM })).toBeTruthy()
    expect(sent()).toEqual([])
  })

  it.each(['1.000.000,01', '-0,01'])('refuses the count "%s"', async (typed) => {
    // Arrange
    const { sent } = await startClosing()
    await fireEvent.update(counted(), typed)

    // Act
    await click('Fechar caixa')

    // Assert
    expect(plain(screen.getByText(/^Informe um valor entre/).textContent)).toBe('Informe um valor entre R$ 0,00 e R$ 1.000.000,00.')
    expect(counted().getAttribute('aria-invalid')).toBe('true')
    expect(screen.queryByRole('group', { name: CONFIRM })).toBeNull()
    expect(sent()).toEqual([])
  })

  it('refuses a carry over above the count', async () => {
    // Arrange
    const { sent } = await startClosing()
    await fireEvent.update(counted(), '50,00')
    await fireEvent.update(carryOver(), '50,01')

    // Act
    await click('Fechar caixa')

    // Assert
    expect(screen.getByText('Não pode ser maior que o dinheiro contado.')).toBeTruthy()
    expect(screen.queryByRole('group', { name: CONFIRM })).toBeNull()
    expect(sent()).toEqual([])

    // Act
    await fireEvent.update(carryOver(), '50,00')
    await click('Fechar caixa')

    // Assert
    expect(screen.getByRole('group', { name: CONFIRM })).toBeTruthy()
  })

  it('closes after confirming', async () => {
    // Arrange
    const { sent } = await startClosing()
    await fireEvent.update(counted(), '90,00')
    await fireEvent.update(carryOver(), '30,00')
    await fireEvent.update(screen.getByLabelText('Observação (opcional)'), 'Noite')

    // Act
    await click('Fechar caixa')
    await click('Desistir')

    // Assert
    expect(screen.queryByRole('group', { name: CONFIRM })).toBeNull()
    expect(counted().value).toBe('90,00')
    expect(sent()).toEqual([])

    // Act
    await click('Fechar caixa')
    await click('Fechar')

    // Assert
    const done = await screen.findByRole('heading', { name: 'Caixa fechado' })
    expect(document.activeElement).toBe(done)
    expect(sent()).toEqual([{ counted_in_cents: 9_000, carry_over_in_cents: 3_000, closing_note: 'Noite' }])
    expect(plain(screen.getByRole('status').textContent)).toBe(`Falta de ${money(1_000)}`)
    for (const [label, cents] of [
      ['Saldo previsto', 10_000],
      ['Dinheiro contado', 9_000],
      ['Fica para o próximo caixa', 3_000],
    ] as const) {
      expect(plain(screen.getByText(label).closest('div')!.textContent)).toContain(money(cents))
    }

    // Act
    await click('Abrir novo caixa')

    // Assert
    expect(await screen.findByRole('button', { name: 'Abrir caixa' })).toBeTruthy()
  })

  it('an empty carry over leaves nothing', async () => {
    // Arrange
    const { sent } = await startClosing()
    await fireEvent.update(counted(), '100,00')

    // Act
    await click('Fechar caixa')
    await click('Fechar')

    // Assert
    await screen.findByRole('heading', { name: 'Caixa fechado' })
    expect(sent()).toEqual([{ counted_in_cents: 10_000, carry_over_in_cents: 0, closing_note: null }])
  })

  it('explains the difference when no cash sale was recorded', async () => {
    // Arrange / Act
    await startClosing({ cash_sales_in_cents: 0 })

    // Assert: once on the screen, inside the form
    expect(screen.getByText(NO_SALES).closest('form')).toBe(counted().closest('form'))
  })

  it('does not explain it when there were cash sales', async () => {
    // Arrange / Act
    await startClosing({ cash_sales_in_cents: 4_000 })

    // Assert
    expect(counted()).toBeTruthy()
    expect(screen.queryByText(NO_SALES)).toBeNull()
  })

  it('keeps what was typed when the API fails', async () => {
    // Arrange
    await startClosing({}, { 'POST /cashier/current/close': () => envelope('SERVER_ERROR', 500) })
    await fireEvent.update(counted(), '100,00')

    // Act
    await click('Fechar caixa')
    await click('Fechar')

    // Assert
    expect((await screen.findByRole('alert')).textContent).toBe('Não foi possível continuar agora. Tente de novo.')
    expect(counted().value).toBe('100,00')
    expect(screen.getByRole('button', { name: 'Fechar caixa' })).toBeTruthy()
  })

  it('loads the page again when the register was closed elsewhere', async () => {
    // Arrange
    const { closeElsewhere } = await startClosing()
    await fireEvent.update(counted(), '100,00')
    closeElsewhere()

    // Act
    await click('Fechar caixa')
    await click('Fechar')

    // Assert
    expect(await screen.findByRole('button', { name: 'Abrir caixa' })).toBeTruthy()
    expect((await screen.findByRole('alert')).textContent).toContain('Não há caixa aberto.')
  })
})
