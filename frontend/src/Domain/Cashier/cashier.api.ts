import type { Cashier, CashMovement, CashMovementKind, CashPayment, CashSession, CashSessionStatus, OpenCashierInput } from './cashier.model'
import type { DateRange } from '@/Domain/Finance/History/history.model'
import { http } from '@/http/client'

/** Cashier API (snake_case on the wire, camelCase in the SPA). */

/** Same limits as the API validation of a movement. */
export const MOVEMENT_LIMITS = { minInCents: 1, maxInCents: 10_000_000, descriptionMax: 40 } as const
/** Same limits as the API validation of the closing. */
export const CLOSING_LIMITS = { maxInCents: 100_000_000, noteMax: 120 } as const

export interface AddCashMovementInput {
  kind: CashMovementKind
  amountInCents: number
  description: string | null
  /** Only an advance has a barber: the API refuses it in the other kinds. */
  staffId: number | null
}

export interface CloseCashierInput {
  countedInCents: number
  carryOverInCents: number
  note: string | null
}

/** A slice of the sessions of a period, newest first and without their movements. */
export interface CashSessionPage {
  today: string
  items: CashSession[]
  nextCursor: string | null
}

export interface CashKindTotal {
  kind: CashMovementKind
  totalInCents: number
}

/** A slice of the movements of a period. */
export interface CashMovementPage {
  items: CashMovement[]
  /** Every kind over the whole period; comes only with the first slice. */
  totals: CashKindTotal[] | null
  nextCursor: string | null
}

export interface CashMovementBody {
  id: number
  kind: CashMovementKind
  amount_in_cents: number
  description: string | null
  staff_id: number | null
  staff_name: string | null
  occurred_on: string
  created_at: string
}

export interface CashPaymentBody {
  id: number
  tab_id: number
  client_name: string | null
  amount_in_cents: number
  paid_at: string
}

export interface CashSessionBody {
  id: number
  status: CashSessionStatus
  business_date: string
  is_from_previous_day: boolean
  opening_in_cents: number
  note: string | null
  opened_at: string
  closed_at: string | null
  reopened_at: string | null
  cash_sales_in_cents: number
  supplies_in_cents: number
  withdrawals_in_cents: number
  expenses_in_cents: number
  advances_in_cents: number
  expected_in_cents: number
  counted_in_cents: number | null
  difference_in_cents: number | null
  carry_over_in_cents: number | null
  closing_note: string | null
  movements: CashMovementBody[] | null
  cash_payments: CashPaymentBody[] | null
}

export interface UnassignedCashBody {
  total_in_cents: number
  count: number
}

export interface CashierBody {
  today: string
  session: CashSessionBody | null
  suggested_opening_in_cents: number
  unassigned: UnassignedCashBody
}

export interface CashSessionPageBody {
  today: string
  items: CashSessionBody[]
  next_cursor: string | null
}

export interface CashMovementPageBody {
  items: CashMovementBody[]
  totals: { kind: CashMovementKind; total_in_cents: number }[] | null
  next_cursor: string | null
}

const toMovement = (body: CashMovementBody): CashMovement => ({
  id: body.id,
  kind: body.kind,
  amountInCents: body.amount_in_cents,
  description: body.description,
  staffId: body.staff_id,
  staffName: body.staff_name,
  occurredOn: body.occurred_on,
  createdAt: body.created_at,
})

const toCashPayment = (body: CashPaymentBody): CashPayment => ({
  id: body.id,
  tabId: body.tab_id,
  clientName: body.client_name,
  amountInCents: body.amount_in_cents,
  paidAt: body.paid_at,
})

const toSession = (body: CashSessionBody): CashSession => ({
  id: body.id,
  status: body.status,
  businessDate: body.business_date,
  isFromPreviousDay: body.is_from_previous_day,
  openingInCents: body.opening_in_cents,
  note: body.note,
  openedAt: body.opened_at,
  closedAt: body.closed_at,
  reopenedAt: body.reopened_at,
  cashSalesInCents: body.cash_sales_in_cents,
  suppliesInCents: body.supplies_in_cents,
  withdrawalsInCents: body.withdrawals_in_cents,
  expensesInCents: body.expenses_in_cents,
  advancesInCents: body.advances_in_cents,
  expectedInCents: body.expected_in_cents,
  countedInCents: body.counted_in_cents,
  differenceInCents: body.difference_in_cents,
  carryOverInCents: body.carry_over_in_cents,
  closingNote: body.closing_note,
  movements: body.movements?.map(toMovement) ?? null,
  cashPayments: body.cash_payments?.map(toCashPayment) ?? null,
})

const toCashier = (body: CashierBody): Cashier => ({
  today: body.today,
  session: body.session ? toSession(body.session) : null,
  suggestedOpeningInCents: body.suggested_opening_in_cents,
  unassigned: { totalInCents: body.unassigned.total_in_cents, count: body.unassigned.count },
})

export async function fetchCurrentCashier(): Promise<Cashier> {
  const { data } = await http<CashierBody>('/cashier/current')
  return toCashier(data)
}

export async function openCashier(input: OpenCashierInput): Promise<Cashier> {
  const { data } = await http<CashierBody>('/cashier/sessions', {
    method: 'POST',
    body: { opening_in_cents: input.openingInCents, note: input.note },
  })
  return toCashier(data)
}

export async function addCashMovement(input: AddCashMovementInput): Promise<Cashier> {
  const { data } = await http<CashierBody>('/cashier/current/movements', {
    method: 'POST',
    body: {
      kind: input.kind,
      amount_in_cents: input.amountInCents,
      description: input.description,
      staff_id: input.staffId,
    },
  })
  return toCashier(data)
}

export async function removeCashMovement(id: number): Promise<Cashier> {
  const { data } = await http<CashierBody>(`/cashier/current/movements/${id}`, { method: 'DELETE' })
  return toCashier(data)
}

/** Puts the cash the API reports as outside into the open session; repeating it changes nothing. */
export async function includeUnassignedCash(): Promise<Cashier> {
  const { data } = await http<CashierBody>('/cashier/current/include-unassigned', { method: 'POST' })
  return toCashier(data)
}

/** Answers the closed session, not the cashier: the next opening is read with `fetchCurrentCashier`. */
export async function closeCashier(input: CloseCashierInput): Promise<CashSession> {
  const { data } = await http<CashSessionBody>('/cashier/current/close', {
    method: 'POST',
    body: {
      counted_in_cents: input.countedInCents,
      carry_over_in_cents: input.carryOverInCents,
      closing_note: input.note,
    },
  })
  return toSession(data)
}

function periodQuery(range: DateRange, filters: Record<string, string | null>): string {
  const query = new URLSearchParams({ from: range.from, to: range.to })
  for (const [name, value] of Object.entries(filters)) if (value) query.set(name, value)
  return query.toString()
}

export async function fetchCashSessions(range: DateRange, cursor: string | null = null): Promise<CashSessionPage> {
  const { data } = await http<CashSessionPageBody>(`/cashier/sessions?${periodQuery(range, { cursor })}`)
  return { today: data.today, items: data.items.map(toSession), nextCursor: data.next_cursor }
}

export async function fetchCashSession(id: number): Promise<CashSession> {
  const { data } = await http<CashSessionBody>(`/cashier/sessions/${id}`)
  return toSession(data)
}

export async function reopenCashSession(id: number): Promise<Cashier> {
  const { data } = await http<CashierBody>(`/cashier/sessions/${id}/reopen`, { method: 'POST' })
  return toCashier(data)
}

/** Without a kind, the movements of every kind; the totals always cover every kind. */
export async function fetchCashMovements(
  range: DateRange,
  kind: CashMovementKind | null,
  cursor: string | null = null,
): Promise<CashMovementPage> {
  const { data } = await http<CashMovementPageBody>(`/cashier/movements?${periodQuery(range, { kind, cursor })}`)
  return {
    items: data.items.map(toMovement),
    totals: data.totals?.map((total) => ({ kind: total.kind, totalInCents: total.total_in_cents })) ?? null,
    nextCursor: data.next_cursor,
  }
}
