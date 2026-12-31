/** Same values as the backend enum CashSessionStatus. */
export const CashSessionStatus = { Open: 'open', Closed: 'closed' } as const
export type CashSessionStatus = (typeof CashSessionStatus)[keyof typeof CashSessionStatus]

/** Same values as the backend enum CashMovementKind. */
export const CashMovementKind = {
  Supply: 'supply',
  Withdrawal: 'withdrawal',
  Expense: 'expense',
  Advance: 'advance',
} as const
export type CashMovementKind = (typeof CashMovementKind)[keyof typeof CashMovementKind]

/** Same limits as the API validation of the opening. */
export const OPENING_LIMITS = { maxInCents: 10_000_000, noteMax: 120 } as const

export interface CashMovement {
  id: number
  kind: CashMovementKind
  amountInCents: number
  description: string | null
  staffId: number | null
  staffName: string | null
  /** Unit date "YYYY-MM-DD". */
  occurredOn: string
  createdAt: string
}

/** A cash sale of a session: the tab, the client on it, the amount and the time. */
export interface CashPayment {
  id: number
  tabId: number
  clientName: string | null
  amountInCents: number
  paidAt: string
}

/** Cash received on tabs that the open session does not hold yet. */
export interface UnassignedCash {
  totalInCents: number
  count: number
}

export interface CashSession {
  id: number
  status: CashSessionStatus
  /** Unit date "YYYY-MM-DD" of the opening. */
  businessDate: string
  isFromPreviousDay: boolean
  openingInCents: number
  note: string | null
  openedAt: string
  closedAt: string | null
  reopenedAt: string | null
  cashSalesInCents: number
  suppliesInCents: number
  withdrawalsInCents: number
  expensesInCents: number
  advancesInCents: number
  expectedInCents: number
  countedInCents: number | null
  differenceInCents: number | null
  carryOverInCents: number | null
  closingNote: string | null
  /** Newest first; null in lists, which do not read them. */
  movements: CashMovement[] | null
  /** Newest first; only the detail of one session reads them, elsewhere null. */
  cashPayments: CashPayment[] | null
}

/** The cash register of the unit now. `today` comes from the API: the front never computes it. */
export interface Cashier {
  today: string
  session: CashSession | null
  suggestedOpeningInCents: number
  unassigned: UnassignedCash
}

export interface OpenCashierInput {
  openingInCents: number
  note: string | null
}
