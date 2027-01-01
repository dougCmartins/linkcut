import {
  TabItemKind,
  type CardBrand,
  type CardKind,
  type PaymentMethod,
  type Tab,
  type TabItem,
  type TabPayment,
  type TabStatus,
} from './tab.model'
import { http, type HttpOptions } from '@/http/client'

/** Tab API (snake_case on the wire, camelCase in the SPA). */

/** A payment to record. Kind and brand only come with a card. */
export interface NewTabPayment {
  method: PaymentMethod
  amountInCents: number
  cardKind?: CardKind
  cardBrand?: CardBrand
}

/** One pricing change of an item: the API takes exactly one per call. */
export type TabItemChange = { isCourtesy: boolean } | { discountInCents: number } | { chargedInCents: number }

export const DiscountMode = { Amount: 'amount', Percent: 'percent' } as const
export type DiscountMode = (typeof DiscountMode)[keyof typeof DiscountMode]

/** The discount of the whole tab: money or percent, never both. */
export type TabDiscount = { discountInCents: number } | { percent: number }

export interface TabItemBody {
  id: number
  tab_id: number
  kind: TabItemKind
  ref_id: number | null
  name: string
  quantity: number
  list_price_in_cents: number | null
  charged_in_cents: number | null
  is_courtesy: boolean
  discount_in_cents: number | null
  tab_discount_share_in_cents: number | null
  cost_in_cents: number | null
}

export interface TabPaymentBody {
  id: number
  tab_id: number
  method: PaymentMethod
  card_brand: CardBrand | null
  card_kind: CardKind | null
  amount_in_cents: number | null
  cash_session_id: number | null
}

export interface TabBody {
  id: number
  status: TabStatus
  date: string
  client_name: string | null
  staff_id: number | null
  booking_request_id: number | null
  discount_in_cents: number | null
  subtotal_in_cents: number | null
  tip_in_cents: number | null
  total_in_cents: number | null
  paid_in_cents: number | null
  items: TabItemBody[]
  payments: TabPaymentBody[]
  closed_at: string | null
  closed_by: number | null
}

const toItem = (body: TabItemBody): TabItem => ({
  id: body.id,
  tabId: body.tab_id,
  kind: body.kind,
  refId: body.ref_id,
  name: body.name,
  quantity: body.quantity,
  listPriceInCents: body.list_price_in_cents,
  chargedInCents: body.charged_in_cents,
  isCourtesy: body.is_courtesy,
  discountInCents: body.discount_in_cents,
  tabDiscountShareInCents: body.tab_discount_share_in_cents,
  costInCents: body.cost_in_cents,
})

const toPayment = (body: TabPaymentBody): TabPayment => ({
  id: body.id,
  tabId: body.tab_id,
  method: body.method,
  cardBrand: body.card_brand,
  cardKind: body.card_kind,
  amountInCents: body.amount_in_cents,
  cashSessionId: body.cash_session_id,
})

export const toTab = (body: TabBody): Tab => ({
  id: body.id,
  status: body.status,
  date: body.date,
  clientName: body.client_name,
  staffId: body.staff_id,
  bookingRequestId: body.booking_request_id,
  discountInCents: body.discount_in_cents,
  subtotalInCents: body.subtotal_in_cents,
  tipInCents: body.tip_in_cents,
  totalInCents: body.total_in_cents,
  paidInCents: body.paid_in_cents,
  items: body.items.map(toItem),
  payments: body.payments.map(toPayment),
  closedAt: body.closed_at,
  closedBy: body.closed_by,
})

/** Open tabs of any day, or (closed) the ones closed today: without a date the API uses the unit's today. */
export async function fetchTabs(status: TabStatus): Promise<Tab[]> {
  const { data } = await http<TabBody[]>(`/sales/tabs?status=${status}`)
  return data.map(toTab)
}

/** A sale without an appointment. */
export async function openWalkInTab(): Promise<Tab> {
  const { data } = await http<TabBody>('/sales/tabs', { method: 'POST' })
  return toTab(data)
}

async function requestTab(path: string, method: HttpOptions['method'] = 'GET', body?: object): Promise<Tab> {
  const { data } = await http<TabBody>(`/sales/tabs/${path}`, { method, body })
  return toTab(data)
}

export const fetchTab = (tabId: number) => requestTab(`${tabId}`)

/** The tab of one of today's confirmed appointments: created on the first call, the same one afterwards. */
export const openTabFromBooking = (bookingRequestId: number) => requestTab(`from-booking/${bookingRequestId}`, 'POST')

export const addProductItem = (tabId: number, productId: number) =>
  requestTab(`${tabId}/items`, 'POST', { kind: TabItemKind.Product, ref_id: productId, quantity: 1 })

/** A tip points at nothing in the catalog: it brings the amount it is worth. */
export const addTipItem = (tabId: number, amountInCents: number) =>
  requestTab(`${tabId}/items`, 'POST', { kind: TabItemKind.Tip, amount_in_cents: amountInCents })

export const changeTabItem = (tabId: number, itemId: number, change: TabItemChange) =>
  requestTab(
    `${tabId}/items/${itemId}`,
    'PATCH',
    'isCourtesy' in change
      ? { is_courtesy: change.isCourtesy }
      : 'discountInCents' in change
        ? { discount_in_cents: change.discountInCents }
        : { charged_in_cents: change.chargedInCents },
  )

export const applyTabDiscount = (tabId: number, discount: TabDiscount) =>
  requestTab(
    `${tabId}/discount`,
    'PUT',
    'percent' in discount ? { percent: discount.percent } : { discount_in_cents: discount.discountInCents },
  )

export const removeTabItem = (tabId: number, itemId: number) => requestTab(`${tabId}/items/${itemId}`, 'DELETE')

/** The API refuses card fields on any other method, so they are only sent for a card. */
export const addTabPayment = (tabId: number, payment: NewTabPayment) =>
  requestTab(`${tabId}/payments`, 'POST', {
    method: payment.method,
    amount_in_cents: payment.amountInCents,
    ...(payment.cardKind && { card_kind: payment.cardKind }),
    ...(payment.cardBrand && { card_brand: payment.cardBrand }),
  })

export const closeTab = (tabId: number) => requestTab(`${tabId}/close`, 'POST')

export const reopenTab = (tabId: number) => requestTab(`${tabId}/reopen`, 'POST')

export async function discardTab(tabId: number): Promise<void> {
  await http(`/sales/tabs/${tabId}`, { method: 'DELETE' })
}
