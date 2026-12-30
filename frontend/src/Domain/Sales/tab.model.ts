/** Tab (comanda) domain. Money is in cents and comes null to who may not see prices. */

export const TabStatus = { Open: 'open', Closed: 'closed' } as const
export type TabStatus = (typeof TabStatus)[keyof typeof TabStatus]

export const TabItemKind = { Service: 'service', Product: 'product', Tip: 'tip' } as const
export type TabItemKind = (typeof TabItemKind)[keyof typeof TabItemKind]

export const PaymentMethod = { Cash: 'cash', Pix: 'pix', Card: 'card' } as const
export type PaymentMethod = (typeof PaymentMethod)[keyof typeof PaymentMethod]

export const CardKind = { Credit: 'credit', Debit: 'debit' } as const
export type CardKind = (typeof CardKind)[keyof typeof CardKind]

export const CardBrand = {
  Visa: 'visa',
  Mastercard: 'mastercard',
  Elo: 'elo',
  Amex: 'amex',
  Hipercard: 'hipercard',
  Other: 'other',
} as const
export type CardBrand = (typeof CardBrand)[keyof typeof CardBrand]

export interface TabItem {
  id: number
  tabId: number
  kind: TabItemKind
  refId: number | null
  name: string
  quantity: number
  listPriceInCents: number | null
  chargedInCents: number | null
  isCourtesy: boolean
  discountInCents: number | null
  tabDiscountShareInCents: number | null
  costInCents: number | null
}

export interface TabPayment {
  id: number
  tabId: number
  method: PaymentMethod
  cardBrand: CardBrand | null
  cardKind: CardKind | null
  amountInCents: number | null
  cashSessionId: number | null
}

export interface Tab {
  id: number
  status: TabStatus
  /** "YYYY-MM-DD" */
  date: string
  clientName: string | null
  staffId: number | null
  /** Null = walk-in sale. */
  bookingRequestId: number | null
  discountInCents: number | null
  subtotalInCents: number | null
  tipInCents: number | null
  totalInCents: number | null
  paidInCents: number | null
  items: TabItem[]
  payments: TabPayment[]
  closedAt: string | null
  closedBy: number | null
}
