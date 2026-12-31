import type { CashierBody, CashMovementBody, CashSessionBody } from '../cashier.api'
import { useOrganizationStore } from '@/Domain/Tenant/organization.store'
import { envelope, installFakeApi, type FakeCall, type FakeHandler } from '@/utils/testFetch'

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
    cash_payments: null,
    ...overrides,
  }
}

export function cashierBody(overrides: Partial<CashierBody> = {}): CashierBody {
  const unassigned = { total_in_cents: 0, count: 0 }
  return { today: TODAY, session: null, suggested_opening_in_cents: 0, unassigned, ...overrides }
}

const permissions = { see_prices: true, see_own_commission: true, see_unit_agenda: true, manage_own_blocks: true }
const staffBody = (id: number, name: string, active: boolean, removedAt: string | null = null) => ({
  id,
  tenant_id: 10,
  user_id: null,
  name,
  avatar: null,
  active,
  pending_invite: false,
  removed_at: removedAt,
  permissions,
})

/** GET /team/staff also lists who is inactive (moved, lent out) or removed. */
export const STAFF = [
  staffBody(2, 'Bia', true),
  staffBody(3, 'Caio', false),
  staffBody(4, 'Davi', true, `${TODAY}T10:00:00+00:00`),
]

const TOTAL_OF_KIND = {
  supply: 'supplies_in_cents',
  withdrawal: 'withdrawals_in_cents',
  expense: 'expenses_in_cents',
  advance: 'advances_in_cents',
} as const

/** The session after its movements change by one: `sign` 1 when recorded, -1 when removed. */
function withMovementTotal(session: CashSessionBody, movement: CashMovementBody, sign: 1 | -1): CashSessionBody {
  const total = TOTAL_OF_KIND[movement.kind]
  const change = sign * movement.amount_in_cents
  return {
    ...session,
    [total]: session[total] + change,
    expected_in_cents: session.expected_in_cents + (movement.kind === 'supply' ? change : -change),
  }
}

const isIntegerBetween = (value: unknown, min: number, max: number) => Number.isInteger(value) && Number(value) >= min && Number(value) <= max

/** The rules of AddCashMovementData: the refused field, or null. */
function invalidMovementField(body: FakeCall['body']): string | null {
  if (!(String(body?.kind) in TOTAL_OF_KIND)) return 'kind'
  if (!isIntegerBetween(body?.amount_in_cents, 1, 10_000_000)) return 'amount_in_cents'
  if ((body?.kind === 'expense' && !body.description) || String(body?.description ?? '').length > 40) return 'description'
  return (body?.kind === 'advance') === (body?.staff_id != null) ? null : 'staff_id'
}

/** The rules of CloseCashierData: the refused field, or null. */
function invalidClosingField(body: FakeCall['body']): string | null {
  if (!isIntegerBetween(body?.counted_in_cents, 0, 100_000_000)) return 'counted_in_cents'
  if (!isIntegerBetween(body?.carry_over_in_cents ?? 0, 0, Number(body?.counted_in_cents))) return 'carry_over_in_cents'
  return String(body?.closing_note ?? '').length > 120 ? 'closing_note' : null
}

const invalid = (field: string) => envelope('VALIDATION_FAILED', 422, null, { [field]: ['invalid'] })

/** What the history screens read: newest first, as the API orders them. */
export interface FakeHistory {
  sessions?: CashSessionBody[]
  movements?: CashMovementBody[]
  pageSize?: number
}

/** The slice of a list in the period of the query; the cursor is the position to continue from. */
function slice<T>(all: T[], dateOf: (item: T) => string, query: URLSearchParams, pageSize: number) {
  const inPeriod = all.filter((item) => dateOf(item) >= query.get('from')! && dateOf(item) <= query.get('to')!)
  const start = Number(query.get('cursor') ?? 0)
  const end = start + pageSize
  return { inPeriod, isFirst: start === 0, items: inPeriod.slice(start, end), next_cursor: end < inPeriod.length ? String(end) : null }
}

export function installFakeCashierApi(
  initial: Partial<CashierBody> = {},
  extraRoutes: Record<string, FakeHandler> = {},
  history: FakeHistory = {},
) {
  let cashier = cashierBody(initial)
  let closed: CashSessionBody | null = null
  const { sessions: pastSessions = [], movements: pastMovements = [], pageSize = 50 } = history
  let nextMovementId = 100

  function closeSession(open: CashSessionBody, counted: number, carryOver: number, note: string | null): CashSessionBody {
    closed = {
      ...open,
      status: 'closed',
      closed_at: `${TODAY}T22:00:00+00:00`,
      counted_in_cents: counted,
      difference_in_cents: counted - open.expected_in_cents,
      carry_over_in_cents: carryOver,
      closing_note: note,
    }
    cashier = { ...cashier, session: null, suggested_opening_in_cents: carryOver }
    return closed
  }

  const api = installFakeApi({
    'GET /cashier/current': () => ({ status: 200, body: cashier }),
    'POST /cashier/sessions': ({ body }) => {
      if (cashier.session?.status === 'open') return envelope('CASH_SESSION_ALREADY_OPEN', 409)
      const opening = Number(body?.opening_in_cents)
      const note = (body?.note ?? null) as string | null
      cashier = { ...cashier, session: sessionBody({ opening_in_cents: opening, expected_in_cents: opening, note }) }
      return { status: 200, body: cashier }
    },
    'POST /cashier/current/movements': ({ body }) => {
      const field = invalidMovementField(body)
      if (field) return invalid(field)
      if (!cashier.session) return envelope('CASH_SESSION_NOT_OPEN', 409)
      const staff = STAFF.find((member) => member.id === body?.staff_id)
      if (body?.kind === 'advance' && (!staff?.active || staff.removed_at !== null)) return envelope('STAFF_NOT_FOUND', 404)
      const movement = movementBody({
        id: nextMovementId++,
        kind: body?.kind as CashMovementBody['kind'],
        amount_in_cents: Number(body?.amount_in_cents),
        description: (body?.description ?? null) as string | null,
        staff_id: staff?.id ?? null,
        staff_name: staff?.name ?? null,
      })
      const session = withMovementTotal(cashier.session, movement, 1)
      cashier = { ...cashier, session: { ...session, movements: [movement, ...(session.movements ?? [])] } }
      return { status: 200, body: cashier }
    },
    'DELETE /cashier/current/movements/:id': ({ params }) => {
      const isAsked = (movement: CashMovementBody) => movement.id === Number(params.id)
      if (closed?.movements?.some(isAsked)) {
        return envelope('CASH_SESSION_CLOSED', 409, { cash_session_id: closed.id, business_date: closed.business_date })
      }
      const movement = cashier.session?.movements?.find(isAsked)
      if (!cashier.session || !movement) return envelope('CASH_MOVEMENT_NOT_FOUND', 404)
      const session = withMovementTotal(cashier.session, movement, -1)
      cashier = { ...cashier, session: { ...session, movements: session.movements!.filter((other) => other !== movement) } }
      return { status: 200, body: cashier }
    },
    'POST /cashier/current/include-unassigned': () => {
      if (!cashier.session) return envelope('CASH_SESSION_NOT_OPEN', 409)
      const { total_in_cents: total } = cashier.unassigned
      const session = {
        ...cashier.session,
        cash_sales_in_cents: cashier.session.cash_sales_in_cents + total,
        expected_in_cents: cashier.session.expected_in_cents + total,
      }
      cashier = { ...cashier, session, unassigned: { total_in_cents: 0, count: 0 } }
      return { status: 200, body: cashier }
    },
    'POST /cashier/current/close': ({ body }) => {
      const field = invalidClosingField(body)
      if (field) return invalid(field)
      if (!cashier.session) return envelope('CASH_SESSION_NOT_OPEN', 409)
      const note = (body?.closing_note ?? null) as string | null
      return {
        status: 200,
        body: closeSession(cashier.session, Number(body?.counted_in_cents), Number(body?.carry_over_in_cents ?? 0), note),
      }
    },
    'GET /cashier/sessions': ({ query }) => {
      const { items, next_cursor } = slice(pastSessions, (session) => session.business_date, query, pageSize)
      const body = { today: cashier.today, items: items.map((session) => ({ ...session, movements: null, cash_payments: null })), next_cursor }
      return { status: 200, body }
    },
    'GET /cashier/sessions/:id': ({ params }) => {
      const session = pastSessions.find((past) => past.id === Number(params.id))
      return session ? { status: 200, body: session } : envelope('CASH_SESSION_NOT_FOUND', 404)
    },
    'POST /cashier/sessions/:id/reopen': ({ params }) => {
      const session = pastSessions.find((past) => past.id === Number(params.id))
      if (!session) return envelope('CASH_SESSION_NOT_FOUND', 404)
      if (cashier.session) return envelope('CASH_SESSION_ALREADY_OPEN', 409)
      cashier = { ...cashier, session: { ...session, status: 'open', reopened_at: `${TODAY}T23:00:00+00:00` } }
      return { status: 200, body: cashier }
    },
    'GET /cashier/movements': ({ query }) => {
      const page = slice(pastMovements, (movement) => movement.occurred_on, query, pageSize)
      const kind = query.get('kind')
      const kindPage = slice(
        pastMovements.filter((movement) => !kind || movement.kind === kind),
        (movement) => movement.occurred_on,
        query,
        pageSize,
      )
      const totals = Object.keys(TOTAL_OF_KIND).map((key) => ({
        kind: key,
        total_in_cents: page.inPeriod.reduce((sum, movement) => sum + (movement.kind === key ? movement.amount_in_cents : 0), 0),
      }))
      const body = { items: kindPage.items, totals: kindPage.isFirst ? totals : null, next_cursor: kindPage.next_cursor }
      return { status: 200, body }
    },
    'GET /team/staff': () => ({ status: 200, body: STAFF }),
    ...extraRoutes,
  })
  /** Another tab opens the register: the screen under test does not know yet. */
  const openElsewhere = () => {
    cashier = { ...cashier, session: sessionBody() }
  }
  /** Another tab closes it. */
  const closeElsewhere = () => {
    if (cashier.session) closeSession(cashier.session, cashier.session.expected_in_cents, 0, null)
  }
  return { ...api, openElsewhere, closeElsewhere }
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
