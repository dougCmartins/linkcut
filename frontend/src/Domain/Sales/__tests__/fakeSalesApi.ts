import { installFakeApi, type FakeHandler } from '@/utils/testFetch'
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
