import { afterEach, describe, expect, it, vi } from 'vitest'
import { cancelSeries, createAppointment, createSeries, fetchFreeTimes, searchClients } from '../appointmentNew.api'
import type { NewAppointmentInput } from '../appointmentNew.model'
import { installFakeApi } from '@/utils/testFetch'

const INPUT: NewAppointmentInput = {
  staffId: 4,
  serviceIds: ['2', '3'],
  date: '2026-12-21',
  time: '10:00',
  clientName: 'Bruno Lima',
  clientWhatsapp: '11999990000',
  clientEmail: '',
  fitIn: false,
}

describe('appointmentNew api', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('creates the appointment with exactly the eight snake_case keys and returns it in camelCase', async () => {
    // Arrange
    const { calls } = installFakeApi({
      'POST /schedule/appointments': () => ({
        status: 201,
        body: {
          id: 9,
          client_name: 'Bruno Lima',
          client_whatsapp: '11999990000',
          service_id: 2,
          service_name: 'Corte',
          duration_minutes: 30,
          date: '2026-12-21',
          starts_at: '10:00',
          ends_at: '10:30',
          status: 'confirmed',
          client_distance_meters: null,
          service_ids: [2, 3],
          staff_id: 4,
        },
      }),
    })

    // Act
    const result = await createAppointment(INPUT)

    // Assert
    expect(calls[0]?.body).toEqual({
      staff_id: 4,
      service_ids: [2, 3],
      date: '2026-12-21',
      time: '10:00',
      client_name: 'Bruno Lima',
      client_whatsapp: '11999990000',
      client_email: null,
      fit_in: false,
    })
    expect(result).toMatchObject({ id: 9, clientName: 'Bruno Lima', time: '10:00', staffId: 4, serviceIds: ['2', '3'] })
  })

  it('fetches the free times with staff_id, date and service_ids[]', async () => {
    // Arrange
    const { calls } = installFakeApi({
      'GET /schedule/free-times': () => ({ status: 200, body: { staff_id: 4, date: '2026-12-21', is_open: true, times: ['09:00', '09:30'] } }),
    })

    // Act
    const result = await fetchFreeTimes(4, '2026-12-21', ['2', '3'])

    // Assert
    expect(calls[0]?.query.get('staff_id')).toBe('4')
    expect(calls[0]?.query.get('date')).toBe('2026-12-21')
    expect(calls[0]?.query.getAll('service_ids[]')).toEqual(['2', '3'])
    expect(result).toEqual({ staffId: 4, date: '2026-12-21', isOpen: true, times: ['09:00', '09:30'] })
  })

  it('searches clients with the encoded text and returns name, whatsapp and email', async () => {
    // Arrange
    const { calls } = installFakeApi({
      'GET /schedule/clients': () => ({ status: 200, body: [{ name: 'José Ávila', whatsapp: '11988887777', email: '' }] }),
    })

    // Act
    const result = await searchClients('José Á&')

    // Assert
    expect(calls[0]?.path).toBe('/schedule/clients?q=Jos%C3%A9%20%C3%81%26')
    expect(result).toEqual([{ name: 'José Ávila', whatsapp: '11988887777', email: '' }])
  })

  it('AC-T11b: creates the series with the one-off fields without fit_in plus periodicity and occurrences, and returns camelCase', async () => {
    // Arrange
    const row = {
      id: 9,
      client_name: 'Bruno Lima',
      client_whatsapp: '11999990000',
      service_id: 2,
      service_name: 'Corte',
      duration_minutes: 30,
      date: '2026-12-21',
      starts_at: '10:00',
      ends_at: '10:30',
      status: 'confirmed',
      client_distance_meters: null,
      service_ids: [2, 3],
      staff_id: 4,
      series_id: 7,
    }
    const { calls } = installFakeApi({
      'POST /schedule/appointments/series': () => ({
        status: 201,
        body: { series_id: 7, created: [row], skipped: [{ date: '2026-12-28', code: 'SLOT_UNAVAILABLE' }] },
      }),
    })
    const { fitIn: _fitIn, ...visit } = INPUT

    // Act
    const result = await createSeries({ ...visit, periodicity: 'weekly', occurrences: 4 })

    // Assert
    expect(calls[0]?.body).toEqual({
      staff_id: 4,
      service_ids: [2, 3],
      date: '2026-12-21',
      time: '10:00',
      client_name: 'Bruno Lima',
      client_whatsapp: '11999990000',
      client_email: null,
      periodicity: 'weekly',
      occurrences: 4,
    })
    expect(result.seriesId).toBe(7)
    expect(result.created[0]).toMatchObject({ id: 9, time: '10:00', seriesId: 7 })
    expect(result.skipped).toEqual([{ date: '2026-12-28', code: 'SLOT_UNAVAILABLE' }])
  })
})

describe('cancelSeries', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it.each([
    { range: undefined, body: {} },
    { range: { fromDate: '2026-12-24' }, body: { from_date: '2026-12-24' } },
    { range: { fromDate: '2026-12-24', toDate: '2027-01-07' }, body: { from_date: '2026-12-24', to_date: '2027-01-07' } },
    { range: { fromDate: '2026-12-24', toDate: undefined }, body: { from_date: '2026-12-24' } },
  ])('AC-T16b: sends only the dates given ($body) and returns the counts', async ({ range, body }) => {
    // Arrange
    const { calls } = installFakeApi({ 'POST /schedule/series/:id/cancel': () => ({ status: 200, body: { cancelled: 3, kept: 1 } }) })

    // Act
    const result = await cancelSeries(4, range)

    // Assert
    expect(calls[0]).toMatchObject({ method: 'POST', path: '/schedule/series/4/cancel' })
    expect(calls[0]?.body).toEqual(body)
    expect(result).toEqual({ cancelled: 3, kept: 1 })
  })
})
