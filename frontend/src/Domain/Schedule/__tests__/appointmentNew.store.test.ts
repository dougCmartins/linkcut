import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useAppointmentNewStore } from '../appointmentNew.store'
import { ApiError } from '@/http/apiError'
import { ApiErrorCode } from '@/types/apiErrorCode'
import { envelope, installFakeApi } from '@/utils/testFetch'

const TIMES = { staff_id: 4, date: '2026-12-21', is_open: true, times: ['09:00'] }
const CLIENTS = [{ name: 'Bruno Lima', whatsapp: '11999990000', email: 'b@x.com' }]

function fillForm(store: ReturnType<typeof useAppointmentNewStore>): void {
  store.form = {
    staffId: 4,
    serviceIds: ['2'],
    date: '2026-12-21',
    time: '09:00',
    clientName: 'Bruno Lima',
    clientWhatsapp: '11999990000',
    clientEmail: '',
    fitIn: false,
  }
}

describe('appointmentNew store', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
  })

  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('keeps the form and the last free times when creating fails', async () => {
    // Arrange
    installFakeApi({
      'GET /schedule/free-times': () => ({ status: 200, body: TIMES }),
      'POST /schedule/appointments': () => envelope(ApiErrorCode.SlotUnavailable, 409),
    })
    const store = useAppointmentNewStore()
    fillForm(store)
    await store.loadFreeTimes()

    // Act
    const ok = await store.submit()

    // Assert
    expect(ok).toBe(false)
    expect(store.error).toBeInstanceOf(ApiError)
    expect((store.error as ApiError).code).toBe(ApiErrorCode.SlotUnavailable)
    expect(store.form.clientName).toBe('Bruno Lima')
    expect(store.freeTimes?.times).toEqual(['09:00'])
    expect(store.created).toBeNull()
  })

  it('keeps the last free times when a new fetch fails', async () => {
    // Arrange
    let calls = 0
    installFakeApi({
      'GET /schedule/free-times': () => (++calls === 1 ? { status: 200, body: TIMES } : envelope(ApiErrorCode.ValidationFailed, 422)),
    })
    const store = useAppointmentNewStore()
    fillForm(store)
    await store.loadFreeTimes()

    // Act
    await store.loadFreeTimes()

    // Assert
    expect(store.error).toBeInstanceOf(ApiError)
    expect(store.freeTimes?.times).toEqual(['09:00'])
    expect(store.form.date).toBe('2026-12-21')
  })

  it('keeps the last suggestions when a new search fails', async () => {
    // Arrange
    let calls = 0
    installFakeApi({
      'GET /schedule/clients': () => (++calls === 1 ? { status: 200, body: CLIENTS } : envelope(ApiErrorCode.ValidationFailed, 422)),
    })
    const store = useAppointmentNewStore()
    await store.search('Bruno')

    // Act
    await store.search('B')

    // Assert
    expect(store.error).toBeInstanceOf(ApiError)
    expect(store.suggestions).toEqual(CLIENTS)
  })

  it('stores the created appointment and clears the error on success', async () => {
    // Arrange
    installFakeApi({
      'POST /schedule/appointments': () => ({
        status: 201,
        body: {
          id: 1,
          client_name: 'Bruno Lima',
          client_whatsapp: '11999990000',
          service_id: 2,
          service_name: 'Corte',
          duration_minutes: 30,
          date: '2026-12-21',
          starts_at: '09:00',
          ends_at: '09:30',
          status: 'confirmed',
          client_distance_meters: null,
        },
      }),
    })
    const store = useAppointmentNewStore()
    fillForm(store)
    store.error = new Error('old')

    // Act
    const ok = await store.submit()

    // Assert
    expect(ok).toBe(true)
    expect(store.error).toBeNull()
    expect(store.created).toMatchObject({ id: 1, time: '09:00' })
  })
})
