import { afterEach, describe, expect, it, vi } from 'vitest'
import { fetchTabs } from '../tab.api'
import { installFakeSalesApi, tabBody } from './fakeSalesApi'

describe('tab api', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('maps the API payload to the model', async () => {
    // Arrange: a different value in every field, so none can be swapped unnoticed
    const body = tabBody({
      client_name: 'Ana',
      staff_id: 2,
      booking_request_id: 7,
      status: 'closed',
      discount_in_cents: 100,
      subtotal_in_cents: 3100,
      tip_in_cents: 200,
      total_in_cents: 3200,
      paid_in_cents: 3300,
      closed_at: '2026-12-30T18:00:00+00:00',
      closed_by: 3,
    })
    body.items = [
      { ...body.items[0]!, quantity: 5, list_price_in_cents: 3400, charged_in_cents: 3500, is_courtesy: true, discount_in_cents: 300, tab_discount_share_in_cents: 400, cost_in_cents: 1200 },
    ]
    body.payments = [{ ...body.payments[0]!, amount_in_cents: 1500, cash_session_id: 6 }]
    const { calls } = installFakeSalesApi({ open: [body] })

    // Act
    const tabs = await fetchTabs('open')

    // Assert
    expect(calls[0]?.path).toBe('/sales/tabs?status=open')
    expect(tabs).toEqual([
      {
        id: 1,
        status: 'closed',
        date: '2026-12-30',
        clientName: 'Ana',
        staffId: 2,
        bookingRequestId: 7,
        discountInCents: 100,
        subtotalInCents: 3100,
        tipInCents: 200,
        totalInCents: 3200,
        paidInCents: 3300,
        items: [
          {
            id: 10,
            tabId: 1,
            kind: 'product',
            refId: 4,
            name: 'Pomada',
            quantity: 5,
            listPriceInCents: 3400,
            chargedInCents: 3500,
            isCourtesy: true,
            discountInCents: 300,
            tabDiscountShareInCents: 400,
            costInCents: 1200,
          },
        ],
        payments: [{ id: 20, tabId: 1, method: 'card', cardBrand: 'elo', cardKind: 'debit', amountInCents: 1500, cashSessionId: 6 }],
        closedAt: '2026-12-30T18:00:00+00:00',
        closedBy: 3,
      },
    ])
  })

  it('keeps every money value null for who may not see prices', async () => {
    // Arrange
    const body = tabBody({ discount_in_cents: null, subtotal_in_cents: null, tip_in_cents: null, total_in_cents: null, paid_in_cents: null })
    body.items = [
      { ...body.items[0]!, list_price_in_cents: null, charged_in_cents: null, discount_in_cents: null, tab_discount_share_in_cents: null, cost_in_cents: null },
    ]
    body.payments = [{ ...body.payments[0]!, amount_in_cents: null }]
    installFakeSalesApi({ open: [body] })

    // Act
    const [tab] = await fetchTabs('open')

    // Assert
    expect(tab).toMatchObject({ discountInCents: null, subtotalInCents: null, tipInCents: null, totalInCents: null, paidInCents: null })
    expect(tab?.items[0]).toMatchObject({ listPriceInCents: null, chargedInCents: null, discountInCents: null, tabDiscountShareInCents: null, costInCents: null })
    expect(tab?.payments[0]?.amountInCents).toBeNull()
  })
})
