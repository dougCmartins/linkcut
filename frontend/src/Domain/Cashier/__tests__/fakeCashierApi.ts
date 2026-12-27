import type { CashierBody, CashMovementBody, CashSessionBody } from '../cashier.api'
import { useOrganizationStore } from '@/Domain/Tenant/organization.store'
import { envelope, installFakeApi, type FakeHandler } from '@/utils/testFetch'

/** A fake Cashier API with the same contract as the backend. "Today" is fixed. */

export const TODAY = '2026-10-17'

export function movementBody(overrides: Partial<CashMovementBody> = {}): CashMovementBody {
  return {
    id: 1,
    kind: 'supply',
    amount_in_cents: 5_000,
    description: 'Troco',
    staff_id: null,
    staff_name: null,
    occurred_on: TODAY,
    created_at: `${TODAY}T12:00:00+00:00`,
    ...overrides,
  }
}

export function sessionBody(overrides: Partial<CashSessionBody> = {}): CashSessionBody {
  return {
    id: 1,
    status: 'open',
    business_date: TODAY,
    is_from_previous_day: false,
    opening_in_cents: 10_000,
    note: null,
    opened_at: `${TODAY}T11:00:00+00:00`,
    closed_at: null,
    reopened_at: null,
    cash_sales_in_cents: 0,
    supplies_in_cents: 0,
    withdrawals_in_cents: 0,
    expenses_in_cents: 0,
    advances_in_cents: 0,
    expected_in_cents: 10_000,
    counted_in_cents: null,
    difference_in_cents: null,
    carry_over_in_cents: null,
    closing_note: null,
    movements: [],
    ...overrides,
  }
}

export function cashierBody(overrides: Partial<CashierBody> = {}): CashierBody {
  return { today: TODAY, session: null, suggested_opening_in_cents: 0, ...overrides }
}

export function installFakeCashierApi(initial: Partial<CashierBody> = {}, extraRoutes: Record<string, FakeHandler> = {}) {
  let cashier = cashierBody(initial)
  const api = installFakeApi({
    'GET /cashier/current': () => ({ status: 200, body: cashier }),
    'POST /cashier/sessions': ({ body }) => {
      if (cashier.session?.status === 'open') return envelope('CASH_SESSION_ALREADY_OPEN', 409)
      const opening = Number(body?.opening_in_cents)
      const note = (body?.note ?? null) as string | null
      cashier = { ...cashier, session: sessionBody({ opening_in_cents: opening, expected_in_cents: opening, note }) }
      return { status: 200, body: cashier }
    },
    ...extraRoutes,
  })
  /** Another tab opens the register: the screen under test does not know yet. */
  const openElsewhere = () => {
    cashier = { ...cashier, session: sessionBody() }
  }
  return { ...api, openElsewhere }
}

/** A two-unit organization with unit 10 active, so `selectUnit(11)` really switches. */
export function useTwoUnits() {
  const organization = useOrganizationStore()
  organization.organization = {
    id: 9,
    type: 'multi_unit',
    name: 'Marca',
    slug: 'marca',
    units: [
      { id: 10, name: 'Matriz', slug: 'marca', isMain: true },
      { id: 11, name: 'Centro', slug: 'marca-centro', isMain: false },
    ],
  }
  organization.activeUnitId = 10
  return organization
}
