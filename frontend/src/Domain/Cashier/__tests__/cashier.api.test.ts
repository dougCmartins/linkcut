import { afterEach, describe, expect, it, vi } from 'vitest'
import { fetchCurrentCashier, openCashier } from '../cashier.api'
import { useApiErrors } from '@/composables/useApiErrors'
import { envelope } from '@/utils/testFetch'
import { installFakeCashierApi, movementBody, sessionBody, TODAY } from './fakeCashierApi'

describe('cashier api', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('reads the current cashier in camelCase', async () => {
    // Arrange
    const movement = movementBody({ kind: 'advance', staff_id: 2, staff_name: 'Bia' })
    installFakeCashierApi({ session: sessionBody({ movements: [movement] }), suggested_opening_in_cents: 3_000 })

    // Act
    const cashier = await fetchCurrentCashier()

    // Assert
    expect(cashier).toMatchObject({ today: TODAY, suggestedOpeningInCents: 3_000 })
    expect(cashier.session).toMatchObject({ businessDate: TODAY, openingInCents: 10_000, isFromPreviousDay: false })
    expect(cashier.session!.movements![0]).toMatchObject({ kind: 'advance', amountInCents: 5_000, staffName: 'Bia' })
  })

  it('sends the opening in the API format', async () => {
    // Arrange
    const { calls } = installFakeCashierApi()

    // Act
    const cashier = await openCashier({ openingInCents: 2_500, note: 'Manhã' })

    // Assert
    expect(calls.at(-1)).toMatchObject({ method: 'POST', path: '/cashier/sessions', body: { opening_in_cents: 2_500, note: 'Manhã' } })
    expect(cashier.session!.openingInCents).toBe(2_500)
  })

  it('reads the business date of a closed session error', async () => {
    // Arrange
    installFakeCashierApi({}, { 'GET /cashier/current': () => envelope('CASH_SESSION_CLOSED', 409, { business_date: TODAY }) })
    const { businessDate, messageKey } = useApiErrors()

    // Act
    const caught = await fetchCurrentCashier().catch((error: unknown) => error)

    // Assert
    expect(businessDate(caught)).toBe(TODAY)
    expect(messageKey(caught)).toBe('cashSessionClosed')
  })
})
