import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import userEvent from '@testing-library/user-event'
import CashierView from '../CashierView.vue'
import type { CashSessionBody } from '../cashier.api'
import { envelope, holdFirstRequest, type FakeHandler } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'
import { installFakeCashierApi, sessionBody, STAFF } from './fakeCashierApi'

const NEGATIVE = 'O saldo previsto vai ficar negativo. Lançar mesmo assim?'
const amountField = () => screen.getByLabelText('Valor') as HTMLInputElement
const descriptionField = () => screen.getByLabelText('Descrição') as HTMLInputElement
const submitButton = () => screen.getByRole('button', { name: 'Lançar' }) as HTMLButtonElement
const sheet = () => screen.queryByRole('dialog', { name: 'Novo movimento' })
const choose = (kind: string) => fireEvent.click(screen.getByRole('radio', { name: kind }))

/** The sheet as the owner gets it: opened from the cashier screen. */
async function openSheet(session: Partial<CashSessionBody> = {}, routes: Record<string, FakeHandler> = {}) {
  const api = installFakeCashierApi({ session: sessionBody(session) }, routes)
  renderWithPlugins(CashierView)
  await fireEvent.click(await screen.findByRole('button', { name: 'Novo movimento' }))
  await screen.findByRole('dialog', { name: 'Novo movimento' })
  const sent = () => api.calls.filter((call) => call.path === '/cashier/current/movements').map((call) => call.body)
  return { ...api, sent }
}

describe('CashMovementSheet', () => {
  beforeEach(() => localStorage.clear())

  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('advance asks for the barber', async () => {
    // Arrange
    const user = userEvent.setup()
    const { sent } = await openSheet()
    expect(screen.getByRole('radiogroup', { name: 'Tipo' })).toBeTruthy()
    expect(screen.queryByRole('combobox', { name: 'Profissional' })).toBeNull()

    // Act
    await choose('Vale')
    await fireEvent.update(amountField(), '20,00')
    await fireEvent.click(submitButton())

    // Assert
    const barber = screen.getByRole('combobox', { name: 'Profissional' })
    expect(screen.getByText('Escolha o profissional.')).toBeTruthy()
    await vi.waitFor(() => expect(document.activeElement).toBe(barber))
    expect(barber.compareDocumentPosition(descriptionField()) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy()
    expect(sent()).toEqual([])

    // Act
    await user.click(barber)
    await user.click(screen.getByRole('option', { name: 'Bia' }))
    await fireEvent.click(submitButton())

    // Assert
    await vi.waitFor(() => expect(sheet()).toBeNull())
    expect(sent()).toEqual([{ kind: 'advance', amount_in_cents: 2_000, description: null, staff_id: 2 }])
  })

  it('the barber list leaves out removed and inactive members', async () => {
    // Arrange
    const user = userEvent.setup()
    await openSheet()

    // Act
    await choose('Vale')
    await user.click(screen.getByRole('combobox', { name: 'Profissional' }))

    // Assert
    await vi.waitFor(() => expect(screen.getAllByRole('option').map((option) => option.textContent)).toEqual(['Bia']))
    expect(STAFF).toHaveLength(3)
  })

  it('tells when the team cannot be loaded and tries again', async () => {
    // Arrange
    let isDown = true
    await openSheet({}, { 'GET /team/staff': () => (isDown ? envelope('SERVER_ERROR', 500) : { status: 200, body: STAFF }) })
    await choose('Vale')
    expect((await screen.findByRole('alert')).textContent).toBe('Não foi possível carregar a equipe. Tente de novo.')

    // Act
    isDown = false
    await fireEvent.click(screen.getByRole('button', { name: 'Tentar de novo' }))

    // Assert
    expect(await screen.findByRole('option', { name: 'Bia', hidden: true })).toBeTruthy()
    expect(screen.queryByRole('alert')).toBeNull()
  })

  it('expense requires a description', async () => {
    // Arrange
    const { sent } = await openSheet()
    await choose('Despesa')
    await fireEvent.update(amountField(), '10,00')

    // Act
    await fireEvent.click(submitButton())

    // Assert
    expect(screen.getByText('Informe a descrição.')).toBeTruthy()
    expect(sent()).toEqual([])

    // Act
    await fireEvent.update(descriptionField(), 'Lâminas')
    await fireEvent.click(submitButton())

    // Assert
    await vi.waitFor(() => expect(sheet()).toBeNull())
    expect(sent()).toEqual([{ kind: 'expense', amount_in_cents: 1_000, description: 'Lâminas', staff_id: null }])
  })

  it.each([
    ['', 'Informe o valor.'],
    ['0', 'Informe um valor entre R$ 0,01 e R$ 100.000,00.'],
    ['100.000,01', 'Informe um valor entre R$ 0,01 e R$ 100.000,00.'],
  ])('refuses the amount "%s"', async (amount, message) => {
    // Arrange
    const { sent } = await openSheet()
    await fireEvent.update(amountField(), amount)

    // Act
    await fireEvent.click(submitButton())

    // Assert
    expect(screen.getByText(message)).toBeTruthy()
    expect(sent()).toEqual([])
  })

  it('asks to confirm when the balance would go negative', async () => {
    // Arrange
    const nativeConfirm = vi.fn()
    vi.stubGlobal('confirm', nativeConfirm)
    const { sent } = await openSheet({ expected_in_cents: 1_000 })
    await choose('Sangria')
    await fireEvent.update(amountField(), '10,01')
    expect(screen.queryByText(NEGATIVE)).toBeNull()

    // Act
    await fireEvent.click(submitButton())

    // Assert
    expect(screen.getByText(NEGATIVE)).toBeTruthy()
    expect(sent()).toEqual([])

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Desistir' }))

    // Assert
    expect(screen.queryByText(NEGATIVE)).toBeNull()
    expect(amountField().value).toBe('10,01')

    // Act
    await fireEvent.click(submitButton())
    await fireEvent.update(amountField(), '10,02')

    // Assert: another amount is another question
    expect(screen.queryByText(NEGATIVE)).toBeNull()

    // Act
    await fireEvent.click(submitButton())
    await fireEvent.click(submitButton())

    // Assert
    await vi.waitFor(() => expect(sheet()).toBeNull())
    expect(sent()).toEqual([{ kind: 'withdrawal', amount_in_cents: 1_002, description: null, staff_id: null }])
    expect(nativeConfirm).not.toHaveBeenCalled()
  })

  it.each([
    ['Sangria', '10,00'],
    ['Reposição', '50,00'],
  ])('does not ask when the balance stays positive (%s)', async (kind, amount) => {
    // Arrange
    const { sent } = await openSheet({ expected_in_cents: 1_000 })
    await choose(kind)
    await fireEvent.update(amountField(), amount)

    // Act
    await fireEvent.click(submitButton())

    // Assert
    await vi.waitFor(() => expect(sheet()).toBeNull())
    expect(sent()).toHaveLength(1)
  })

  it('shows the translated API error', async () => {
    // Arrange
    const { closeElsewhere } = await openSheet()
    await fireEvent.update(amountField(), '15,00')
    await fireEvent.update(descriptionField(), 'Troco')
    closeElsewhere()

    // Act
    await fireEvent.click(submitButton())

    // Assert
    expect((await screen.findByRole('alert')).textContent).toBe('Não há caixa aberto.')
    expect(sheet()).toBeTruthy()
    expect(amountField().value).toBe('15,00')
    expect(descriptionField().value).toBe('Troco')
    expect(submitButton().disabled).toBe(false)

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Fechar' }))

    // Assert: the page under it no longer shows the closed register
    expect(await screen.findByRole('button', { name: 'Abrir caixa' })).toBeTruthy()
  })

  it('sends once while the answer is on its way', async () => {
    // Arrange
    const { sent } = await openSheet()
    const held = holdFirstRequest('/cashier/current/movements')
    await fireEvent.update(amountField(), '15,00')

    // Act
    await fireEvent.click(submitButton())
    await held.started()
    expect(submitButton().disabled).toBe(true)
    await fireEvent.submit(submitButton().closest('form')!)
    held.release()

    // Assert
    await vi.waitFor(() => expect(sheet()).toBeNull())
    expect(sent()).toHaveLength(1)
  })

  it('stays open while sending, so a refusal is not lost', async () => {
    // Arrange
    const user = userEvent.setup()
    const { sent } = await openSheet({}, { 'POST /cashier/current/movements': () => envelope('SERVER_ERROR', 500) })
    const held = holdFirstRequest('/cashier/current/movements')
    await fireEvent.update(amountField(), '15,00')
    await fireEvent.update(descriptionField(), 'Troco')
    await fireEvent.click(submitButton())
    await held.started()

    // Act
    await user.keyboard('{Escape}')
    await fireEvent.click(screen.getByRole('button', { name: 'Fechar' }))

    // Assert
    expect(sheet()).toBeTruthy()

    // Act
    held.release()

    // Assert
    expect((await screen.findByRole('alert')).textContent).toBe('Não foi possível continuar agora. Tente de novo.')
    expect(amountField().value).toBe('15,00')
    expect(descriptionField().value).toBe('Troco')
    expect(sent()).toHaveLength(1)

    // Act: with the answer on the screen, it closes again
    await user.keyboard('{Escape}')

    // Assert
    await vi.waitFor(() => expect(sheet()).toBeNull())
  })

  it('keeps the screen locked and shows the refusal when the back button removes the sheet mid-send', async () => {
    // Arrange
    const api = installFakeCashierApi(
      { session: sessionBody() },
      { 'POST /cashier/current/movements': () => envelope('SERVER_ERROR', 500) },
    )
    const held = holdFirstRequest('/cashier/current/movements')
    const { router } = renderWithPlugins(CashierView)
    await fireEvent.click(await screen.findByRole('button', { name: 'Novo movimento' }))
    await screen.findByRole('dialog', { name: 'Novo movimento' })
    await fireEvent.update(amountField(), '20,00')
    await fireEvent.click(submitButton())
    await held.started()

    // Act
    await router.replace({ query: {} })

    // Assert
    await vi.waitFor(() => expect(sheet()).toBeNull())
    for (const name of ['Novo movimento', 'Fechar caixa']) {
      expect((screen.getByRole('button', { name }) as HTMLButtonElement).disabled).toBe(true)
    }

    // Act
    held.release()

    // Assert
    expect((await screen.findByRole('alert')).textContent?.trim()).toBeTruthy()
    expect((screen.getByRole('button', { name: 'Novo movimento' }) as HTMLButtonElement).disabled).toBe(false)
    expect(api.calls.filter((call) => call.path === '/cashier/current/movements')).toHaveLength(1)
  })
})
