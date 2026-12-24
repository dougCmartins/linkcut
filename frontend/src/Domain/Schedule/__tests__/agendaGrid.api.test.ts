import { afterEach, describe, expect, it, vi } from 'vitest'
import { cancelAppointment, fetchGrid } from '../agendaGrid.api'
import { installFakeApi } from '@/utils/testFetch'

const emptyGrid = () => ({ status: 200, body: { date: '2026-12-21', columns: [] } })

describe('agendaGrid.api', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('asks the grid of the given date', async () => {
    // Arrange
    const { calls } = installFakeApi({ 'GET /schedule/grid': emptyGrid })

    // Act
    await fetchGrid('2026-12-21')

    // Assert
    expect(calls.map((call) => call.path)).toEqual(['/schedule/grid?date=2026-12-21'])
  })

  it('asks without date for today', async () => {
    // Arrange
    const { calls } = installFakeApi({ 'GET /schedule/grid': emptyGrid })

    // Act
    await fetchGrid(null)

    // Assert
    expect(calls.map((call) => call.path)).toEqual(['/schedule/grid'])
  })

  it('maps every field of the contract to camelCase', async () => {
    // Arrange
    installFakeApi({
      'GET /schedule/grid': () => ({
        status: 200,
        body: {
          date: '2026-12-21',
          columns: [
            {
              staff_id: 2,
              staff_name: 'Bruno',
              is_open: true,
              opens_at: '09:00',
              closes_at: '18:00',
              break_starts_at: '12:00',
              break_ends_at: '13:00',
              can_block: true,
              appointments: [
                {
                  id: 7,
                  staff_id: 2,
                  client_name: 'Ana',
                  client_whatsapp: '11999990000',
                  service_name: 'Corte',
                  starts_at: '10:00',
                  ends_at: '10:30',
                  status: 'confirmed',
                  can_cancel: true,
                  can_answer: true,
                  is_fit_in: true,
                  series_id: 4,
                },
              ],
              blocks: [{ id: 9, starts_at: '14:00', ends_at: '15:00', note: 'Médico', recurring: true, multi_day: true }],
            },
          ],
        },
      }),
    })

    // Act
    const grid = await fetchGrid('2026-12-21')

    // Assert
    expect(grid).toEqual({
      date: '2026-12-21',
      columns: [
        {
          staffId: 2,
          staffName: 'Bruno',
          isOpen: true,
          opensAt: '09:00',
          closesAt: '18:00',
          breakStartsAt: '12:00',
          breakEndsAt: '13:00',
          canBlock: true,
          appointments: [
            {
              id: 7,
              staffId: 2,
              clientName: 'Ana',
              clientWhatsapp: '11999990000',
              serviceName: 'Corte',
              startsAt: '10:00',
              endsAt: '10:30',
              status: 'confirmed',
              canCancel: true,
              canAnswer: true,
              isFitIn: true,
              seriesId: 4,
            },
          ],
          blocks: [{ id: 9, startsAt: '14:00', endsAt: '15:00', note: 'Médico', recurring: true, multiDay: true }],
        },
      ],
    })
  })

  it('cancels an appointment and reads it back in camelCase', async () => {
    // Arrange
    const { calls } = installFakeApi({
      'POST /schedule/requests/:id/cancel': () => ({
        status: 200,
        body: {
          id: 7,
          client_name: 'Ana',
          client_whatsapp: '11999990000',
          service_id: 3,
          service_name: 'Corte',
          duration_minutes: 30,
          date: '2026-12-21',
          starts_at: '10:00',
          ends_at: '10:30',
          status: 'cancelled',
          client_distance_meters: null,
          price_in_cents: null,
          staff_id: 2,
        },
      }),
    })

    // Act
    const cancelled = await cancelAppointment(7)

    // Assert
    expect(calls.map((call) => `${call.method} ${call.path}`)).toEqual(['POST /schedule/requests/7/cancel'])
    expect(cancelled).toMatchObject({ id: 7, clientName: 'Ana', time: '10:00', status: 'cancelled', staffId: 2, priceInCents: null })
  })
})
