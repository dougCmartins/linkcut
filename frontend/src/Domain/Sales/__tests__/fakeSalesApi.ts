import { envelope, installFakeApi, type FakeHandler } from '@/utils/testFetch'
import type { TabBody } from '../tab.api'

/** A walk-in tab with one product, as the API sends it. */
export function tabBody(overrides: Partial<TabBody> = {}): TabBody {
  return {
    id: 1,
    status: 'open',
    date: '2026-12-30',
    client_name: null,
    staff_id: null,
    booking_request_id: null,
    discount_in_cents: 0,
    subtotal_in_cents: 3000,
    tip_in_cents: 0,
    total_in_cents: 3000,
    paid_in_cents: 1000,
    items: [
      {
        id: 10,
        tab_id: 1,
        kind: 'product',
        ref_id: 4,
        name: 'Pomada',
        quantity: 1,
        list_price_in_cents: 3000,
        charged_in_cents: 3000,
        is_courtesy: false,
        discount_in_cents: 0,
        tab_discount_share_in_cents: 0,
        cost_in_cents: 1200,
      },
    ],
    payments: [{ id: 20, tab_id: 1, method: 'card', card_brand: 'elo', card_kind: 'debit', amount_in_cents: 1000, cash_session_id: null }],
    closed_at: null,
    closed_by: null,
    ...overrides,
  }
}

export function installFakeSalesApi(tabs: { open?: TabBody[]; closed?: TabBody[] } = {}, extra: Record<string, FakeHandler> = {}) {
  return installFakeApi({
    'GET /sales/tabs': ({ query }) => ({ status: 200, body: (query.get('status') === 'closed' ? tabs.closed : tabs.open) ?? [] }),
    'POST /sales/tabs': () => ({ status: 201, body: tabBody({ id: 9, items: [], payments: [], total_in_cents: 0 }) }),
    ...extra,
  })
}

const productBody = (id: number, name: string, price: number, isActive = true) => ({
  id,
  name,
  price_in_cents: price,
  description: null,
  image: null,
  is_active: isActive,
  position: id,
})

/** One tab that keeps what is done to it, with its totals, and a catalog of two active products and an inactive one. */
export function installFakeTabApi(initial: TabBody, extra: Record<string, FakeHandler> = {}) {
  let tab = initial
  const products = [productBody(4, 'Pomada', 3000), productBody(5, 'Shampoo', 2000), productBody(6, 'Cera antiga', 1000, false)]

  const save = (changes: Partial<TabBody>) => {
    const next = { ...tab, ...changes }
    const sumOf = (items: typeof next.items) => items.reduce((sum, item) => sum + (item.charged_in_cents ?? 0), 0)
    const subtotal = sumOf(next.items.filter((item) => item.kind !== 'tip'))
    const tip = sumOf(next.items.filter((item) => item.kind === 'tip'))
    const total = subtotal - (next.discount_in_cents ?? 0) + tip
    const paid = next.payments.reduce((sum, payment) => sum + (payment.amount_in_cents ?? 0), 0)
    tab = { ...next, subtotal_in_cents: subtotal, tip_in_cents: tip, total_in_cents: total, paid_in_cents: paid }
    return { status: 200, body: tab }
  }

  return installFakeApi({
    'GET /products': () => ({ status: 200, body: products }),
    'GET /sales/tabs/:id': () => ({ status: 200, body: tab }),
    'POST /sales/tabs/:id/items': ({ body }) => {
      if (body?.kind === 'tip') {
        const amount = Number(body.amount_in_cents)
        const tip = { ...tabBody().items[0]!, id: 100 + tab.items.length, kind: 'tip' as const, ref_id: null, name: 'Gorjeta' }
        return save({ items: [...tab.items, { ...tip, list_price_in_cents: amount, charged_in_cents: amount, cost_in_cents: 0 }] })
      }
      const product = products.find((candidate) => candidate.id === body?.ref_id)
      if (!product) return envelope('PRODUCT_NOT_FOUND', 404)
      const item = {
        ...tabBody().items[0]!,
        id: 100 + tab.items.length,
        ref_id: product.id,
        name: product.name,
        list_price_in_cents: product.price_in_cents,
        charged_in_cents: product.price_in_cents,
      }
      return save({ items: [...tab.items, item] })
    },
    'DELETE /sales/tabs/:id/items/:itemId': ({ params }) =>
      save({ items: tab.items.filter((item) => item.id !== Number(params.itemId)) }),
    'PATCH /sales/tabs/:id/items/:itemId': ({ params, body }) =>
      save({
        items: tab.items.map((item) => {
          if (item.id !== Number(params.itemId)) return item
          const value = (item.charged_in_cents ?? 0) + (item.discount_in_cents ?? 0)
          const change = body as { is_courtesy?: boolean; discount_in_cents?: number; charged_in_cents?: number }
          if (change.charged_in_cents !== undefined) {
            return { ...item, charged_in_cents: change.charged_in_cents, discount_in_cents: 0, is_courtesy: false }
          }
          const discount = change.discount_in_cents ?? (change.is_courtesy ? value : 0)
          return { ...item, charged_in_cents: value - discount, discount_in_cents: discount, is_courtesy: change.is_courtesy === true }
        }),
      }),
    'PUT /sales/tabs/:id/discount': ({ body }) => {
      const { percent, discount_in_cents: cents } = body as { percent?: number; discount_in_cents?: number }
      return save({ discount_in_cents: cents ?? Math.round(((tab.subtotal_in_cents ?? 0) * percent!) / 100) })
    },
    'POST /sales/tabs/:id/payments': ({ body }) => {
      const payment = { id: 200 + tab.payments.length, tab_id: tab.id, card_brand: null, card_kind: null, cash_session_id: null }
      return save({ payments: [...tab.payments, { ...payment, ...(body as { method: 'cash'; amount_in_cents: number }) }] })
    },
    'POST /sales/tabs/:id/close': () => save({ status: 'closed', closed_at: '2026-12-30T15:00:00-03:00', closed_by: 7 }),
    'POST /sales/tabs/:id/reopen': () => save({ status: 'open', closed_at: null, closed_by: null }),
    'DELETE /sales/tabs/:id': () => ({ status: 204 }),
    'GET /sales/tabs': () => ({ status: 200, body: [] }),
    ...extra,
  })
}
