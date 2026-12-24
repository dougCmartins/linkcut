import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useAgendaGridStore } from '../agendaGrid.store'
import { ApiError } from '@/http/apiError'
import { envelope, holdFirstRequest, installFakeApi, TEST_API_URL } from '@/utils/testFetch'

/** Answers the asked date, or `today` when none is asked. */
function installGridApi(today = '2026-12-21') {
  return installFakeApi({
    'GET /schedule/grid': ({ query }) => ({ status: 200, body: { date: query.get('date') ?? today, columns: [] } }),
  })
}

const response = (date: string) => new Response(JSON.stringify({ date, columns: [] }), { status: 200 })

describe('agendaGrid store', () => {
  beforeEach(() => setActivePinia(createPinia()))
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('asks the chosen date', async () => {
    // Arrange
    const { calls } = installGridApi()
    const store = useAgendaGridStore()

    // Act
    await store.load('2026-11-05')

    // Assert
    expect(calls[0]?.path).toBe('/schedule/grid?date=2026-11-05')
    expect(store.grid?.date).toBe('2026-11-05')
  })

  it('shows the date of the response', async () => {
    // Arrange
    installFakeApi({ 'GET /schedule/grid': () => ({ status: 200, body: { date: '2030-01-15', columns: [] } }) })
    const store = useAgendaGridStore()

    // Act
    await store.showToday()

    // Assert
    expect(store.grid?.date).toBe('2030-01-15')
  })

  it.each([
    ['2026-10-31', '2026-11-01'],
    ['2026-12-31', '2027-01-01'],
  ])('next from %s asks %s', async (day, next) => {
    // Arrange
    const { calls } = installGridApi()
    const store = useAgendaGridStore()
    await store.load(day)

    // Act
    await store.showNext()

    // Assert
    expect(calls.at(-1)?.path).toBe(`/schedule/grid?date=${next}`)
  })

  it.each([
    ['2026-11-01', '2026-10-31'],
    ['2027-01-01', '2026-12-31'],
  ])('previous from %s asks %s', async (day, previous) => {
    // Arrange
    const { calls } = installGridApi()
    const store = useAgendaGridStore()
    await store.load(day)

    // Act
    await store.showPrevious()

    // Assert
    expect(calls.at(-1)?.path).toBe(`/schedule/grid?date=${previous}`)
  })

  it('today asks without date', async () => {
    // Arrange
    const { calls } = installGridApi()
    const store = useAgendaGridStore()
    await store.load('2026-11-05')

    // Act
    await store.showToday()

    // Assert
    expect(calls.at(-1)?.path).toBe('/schedule/grid')
    expect(store.grid?.date).toBe('2026-12-21')
  })

  it('keeps the later day when the earlier answer arrives last', async () => {
    // Arrange
    let answerFirst: (value: Response) => void = () => {}
    vi.stubEnv('VITE_API_URL', TEST_API_URL)
    vi.stubGlobal(
      'fetch',
      vi.fn((url: string) =>
        url.endsWith('2026-12-21')
          ? new Promise<Response>((resolve) => (answerFirst = resolve))
          : Promise.resolve(response('2026-12-22')),
      ),
    )
    const store = useAgendaGridStore()
    const first = store.load('2026-12-21')
    await store.load('2026-12-22')

    // Act
    answerFirst(response('2026-12-21'))
    await first

    // Assert
    expect(store.grid?.date).toBe('2026-12-22')
    expect(store.isLoading).toBe(false)
  })

  it('keeps the error and the last grid when a reload fails', async () => {
    // Arrange
    let isDown = false
    installFakeApi({
      'GET /schedule/grid': () => (isDown ? envelope('SERVER_ERROR', 500) : { status: 200, body: { date: '2026-12-21', columns: [] } }),
    })
    const store = useAgendaGridStore()
    await store.showToday()
    isDown = true

    // Act
    await store.reload()

    // Assert
    expect(store.error).toBeInstanceOf(ApiError)
    expect(store.grid).toEqual({ date: '2026-12-21', columns: [] })
    expect(store.isLoading).toBe(false)
  })

  /** An API that fails while `down` is true. */
  function installUnstableApi() {
    const state = { down: false }
    const api = installFakeApi({
      'GET /schedule/grid': ({ query }) =>
        state.down
          ? envelope('SERVER_ERROR', 500)
          : { status: 200, body: { date: query.get('date') ?? '2026-12-21', columns: [] } },
    })
    return { ...api, state }
  }

  it.each(['reload', 'retry'] as const)('%s after a failed first load asks the same day', async (action) => {
    // Arrange
    const { calls, state } = installUnstableApi()
    const store = useAgendaGridStore()
    state.down = true
    await store.load('2026-11-05')
    state.down = false

    // Act
    await store[action]()

    // Assert
    expect(calls.at(-1)?.path).toBe('/schedule/grid?date=2026-11-05')
    expect(store.grid?.date).toBe('2026-11-05')
  })

  it.each([
    ['reload', '2026-11-05'],
    ['retry', '2026-11-06'],
  ] as const)('%s after a failed navigation asks %s', async (action, day) => {
    // Arrange
    const { calls, state } = installUnstableApi()
    const store = useAgendaGridStore()
    await store.load('2026-11-05')
    state.down = true
    await store.showNext()
    state.down = false

    // Act
    await store[action]()

    // Assert
    expect(calls.at(-1)?.path).toBe(`/schedule/grid?date=${day}`)
    expect(store.grid?.date).toBe(day)
  })

  it('clear discards the answer in flight and leaves no loading behind', async () => {
    // Arrange
    let answer: (value: Response) => void = () => {}
    vi.stubEnv('VITE_API_URL', TEST_API_URL)
    vi.stubGlobal('fetch', vi.fn(() => new Promise<Response>((resolve) => (answer = resolve))))
    const store = useAgendaGridStore()
    const pending = store.load('2026-12-21')

    // Act
    store.clear()
    const loadingAfterClear = store.isLoading
    answer(response('2026-12-21'))
    await pending

    // Assert
    expect(loadingAfterClear).toBe(false)
    expect(store.grid).toBeNull()
    expect(store.error).toBeNull()
    expect(store.isLoading).toBe(false)
  })

  it('clear forgets the grid, the error and the asked day', async () => {
    // Arrange
    const { calls, state } = installUnstableApi()
    const store = useAgendaGridStore()
    await store.load('2026-11-05')
    state.down = true
    await store.reload()
    state.down = false

    // Act
    store.clear()
    const cleared = { grid: store.grid, error: store.error }
    await store.retry()

    // Assert
    expect(cleared).toEqual({ grid: null, error: null })
    expect(calls.at(-1)?.path).toBe('/schedule/grid')
  })
})

describe('agendaGrid store: cancel', () => {
  beforeEach(() => setActivePinia(createPinia()))
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  const appointment = {
    id: 7, staff_id: 1, client_name: 'Rui', client_whatsapp: '11912345678', service_name: 'Corte',
    starts_at: '10:00', ends_at: '10:30', status: 'confirmed', can_cancel: true, is_fit_in: false, series_id: null,
  }
  const gridBody = {
    date: '2026-12-24',
    columns: [
      {
        staff_id: 1, staff_name: 'Ana', is_open: true, opens_at: '09:00', closes_at: '12:00', break_starts_at: null,
        break_ends_at: null, can_block: true, appointments: [appointment], blocks: [],
      },
    ],
  }
  const cancelledBody = {
    id: 7, client_name: 'Rui', client_whatsapp: '11912345678', service_id: 1, service_name: 'Corte', duration_minutes: 30,
    date: '2026-12-24', starts_at: '10:00', ends_at: '10:30', status: 'cancelled', client_distance_meters: null,
  }

  async function loadedStore(cancel = () => ({ status: 200, body: cancelledBody as unknown })) {
    const api = installFakeApi({
      'GET /schedule/grid': () => ({ status: 200, body: gridBody }),
      'POST /schedule/requests/:id/cancel': cancel,
    })
    const store = useAgendaGridStore()
    await store.showToday()
    return { ...api, store, first: () => store.grid!.columns[0]!.appointments[0]! }
  }

  it('AC-T10c: takes status and canCancel from the answer without asking the grid again', async () => {
    // Arrange
    const { calls, store, first } = await loadedStore()

    // Act
    await store.cancel(first(), '2026-12-24')

    // Assert
    expect(first()).toMatchObject({ status: 'cancelled', canCancel: false, clientWhatsapp: '11912345678' })
    expect(calls.map((call) => call.path)).toEqual(['/schedule/grid', '/schedule/requests/7/cancel'])
  })

  it('keeps it cancelled when a load answers with the old status', async () => {
    // Arrange
    const { store, first } = await loadedStore()
    await store.cancel(first(), '2026-12-24')

    // Act
    await store.reload()

    // Assert
    expect(first()).toMatchObject({ status: 'cancelled', canCancel: false })
  })

  it('keeps the grid and the refusal when the API refuses', async () => {
    // Arrange
    const { store, first } = await loadedStore(() => envelope('INVALID_STATUS_TRANSITION', 409) as never)

    // Act
    await store.cancel(first(), '2026-12-24')

    // Assert
    expect(first()).toMatchObject({ status: 'confirmed', canCancel: true })
    expect(store.failures.get(7)?.error).toBeInstanceOf(ApiError)
  })

  it('does not remember an answer that arrives after clear', async () => {
    // Arrange
    const { store, first } = await loadedStore()
    const pending = store.cancel(first(), '2026-12-24')

    // Act
    store.clear()
    await pending

    // Assert
    expect(store.cancelledStatusOf(7)).toBeUndefined()
    expect(store.grid).toBeNull()
  })

  it('does not keep a refusal that arrives after clear', async () => {
    // Arrange
    const { store, first } = await loadedStore(() => envelope('INVALID_STATUS_TRANSITION', 409) as never)
    const pending = store.cancel(first(), '2026-12-24')

    // Act
    store.clear()
    await pending

    // Assert
    expect(store.failures.size).toBe(0)
  })
})

describe('agendaGrid store: answer', () => {
  beforeEach(() => setActivePinia(createPinia()))
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  const appointment = (status: string) => ({
    id: 7, staff_id: 1, client_name: 'Rui', client_whatsapp: '11912345678', service_name: 'Corte', starts_at: '10:00',
    ends_at: '10:30', status, can_cancel: true, can_answer: status === 'pending', is_fit_in: false, series_id: null,
  })
  const gridOf = (appointments: unknown[]) => ({
    status: 200,
    body: {
      date: '2026-12-24',
      columns: [
        {
          staff_id: 1, staff_name: 'Ana', is_open: true, opens_at: '09:00', closes_at: '12:00', break_starts_at: null,
          break_ends_at: null, can_block: true, appointments, blocks: [],
        },
      ],
    },
  })
  const answer = (status: string) => () => ({
    status: 200,
    body: {
      id: 7, client_name: 'Rui', client_whatsapp: '11912345678', service_id: 1, service_name: 'Corte', duration_minutes: 30,
      date: '2026-12-24', starts_at: '10:00', ends_at: '10:30', status, client_distance_meters: null,
    } as unknown,
  })

  async function loadedStore(respond = answer('confirmed'), statusOnServer = () => 'pending') {
    const api = installFakeApi({
      'GET /schedule/grid': () => gridOf([appointment(statusOnServer())]),
      'PATCH /schedule/requests/:id/accept': respond,
      'PATCH /schedule/requests/:id/reject': respond,
    })
    const store = useAgendaGridStore()
    await store.showToday()
    return { ...api, store, shown: () => store.grid!.columns[0]!.appointments }
  }

  it('confirms on screen without asking the grid again, even if a load answers with the old status', async () => {
    // Arrange
    const { calls, store, shown } = await loadedStore()

    // Act
    await store.accept(shown()[0]!, '2026-12-24')
    const paths = calls.map((call) => call.path)
    await store.reload()

    // Assert
    expect(paths).toEqual(['/schedule/grid', '/schedule/requests/7/accept'])
    expect(shown()[0]).toMatchObject({ status: 'confirmed', canAnswer: false, canCancel: true })
  })

  it('does not hide what happened to a confirmed appointment afterwards', async () => {
    // Arrange
    let onServer = 'pending'
    const { store, shown } = await loadedStore(answer('confirmed'), () => onServer)
    await store.accept(shown()[0]!, '2026-12-24')
    onServer = 'completed'

    // Act
    await store.reload()

    // Assert
    expect(shown()[0]).toMatchObject({ status: 'completed' })
  })

  it('removes a rejected request from the grid, and keeps it out', async () => {
    // Arrange
    const { store, shown } = await loadedStore(answer('rejected'))

    // Act
    await store.reject(shown()[0]!, '2026-12-24')
    await store.reload()

    // Assert
    expect(shown()).toEqual([])
  })

  it('brings the real state when the request was already answered elsewhere', async () => {
    // Arrange
    let onServer = 'pending'
    const { store, shown } = await loadedStore(() => envelope('INVALID_STATUS_TRANSITION', 409) as never, () => onServer)
    onServer = 'confirmed'

    // Act
    await store.accept(shown()[0]!, '2026-12-24')

    // Assert
    await vi.waitFor(() => expect(shown()[0]).toMatchObject({ status: 'confirmed' }))
    expect(store.isLoading).toBe(false)
    expect(store.failures.get(7)).toMatchObject({ action: 'accept' })
  })

  it('keeps the grid and the refusal on any other error', async () => {
    // Arrange
    const { calls, store, shown } = await loadedStore(() => envelope('BOOKING_FORBIDDEN', 403) as never)

    // Act
    await store.reject(shown()[0]!, '2026-12-24')

    // Assert
    expect(shown()[0]).toMatchObject({ status: 'pending', canAnswer: true })
    expect(store.failures.get(7)).toMatchObject({ action: 'reject' })
    expect(calls).toHaveLength(2)
  })

  it('does not remember an answer that arrives after clear', async () => {
    // Arrange
    const { store, shown } = await loadedStore()
    const sending = store.accept(shown()[0]!, '2026-12-24')

    // Act
    store.clear()
    await sending
    await store.showToday()

    // Assert
    expect(shown()[0]).toMatchObject({ status: 'pending' })
  })
})

describe('agendaGrid store: cancel series', () => {
  beforeEach(() => setActivePinia(createPinia()))
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  const appointment = {
    id: 7, staff_id: 1, client_name: 'Rui', client_whatsapp: null, service_name: 'Corte', starts_at: '10:00',
    ends_at: '10:30', status: 'confirmed', can_cancel: true, can_answer: false, is_fit_in: false, series_id: 4,
  }
  const column = { staff_id: 1, staff_name: 'Ana', is_open: true, opens_at: '09:00', closes_at: '18:00', can_block: true, appointments: [appointment], blocks: [] }

  it.each([
    { outcome: 'success', answer: () => ({ status: 200, body: { cancelled: 2, kept: 0 } }) },
    { outcome: 'refusal', answer: () => envelope('BOOKING_FORBIDDEN', 403) },
  ])('AC-T16b: a $outcome that arrives after clear leaves the state clean', async ({ answer }) => {
    // Arrange
    const { calls } = installFakeApi({
      'GET /schedule/grid': () => ({ status: 200, body: { date: '2026-12-24', columns: [column] } }),
      'POST /schedule/series/:id/cancel': answer,
    })
    const store = useAgendaGridStore()
    await store.showToday()
    const pending = store.cancelSeries(store.grid!.columns[0]!.appointments[0]!, '2026-12-24', {})

    // Act: a unit switch or a logout.
    store.clear()
    await pending

    // Assert
    expect(store.seriesResultOf(7)).toBeUndefined()
    expect(store.failures.size).toBe(0)
    expect(store.grid).toBeNull()
    expect(calls.filter((call) => call.path.startsWith('/schedule/grid'))).toHaveLength(1)
  })

  const cancelRoutes = {
    'GET /schedule/grid': () => ({ status: 200, body: { date: '2026-12-24', columns: [column] } }),
    'POST /schedule/series/:id/cancel': () => ({ status: 200, body: { cancelled: 2, kept: 0 } }),
  }

  it('M9: clear forgets a result already kept', async () => {
    // Arrange
    installFakeApi(cancelRoutes)
    const store = useAgendaGridStore()
    await store.showToday()
    await store.cancelSeries(store.grid!.columns[0]!.appointments[0]!, '2026-12-24', {})
    const kept = store.seriesResultOf(7)

    // Act
    store.clear()

    // Assert
    expect(kept?.cancelled).toBe(2)
    expect(store.seriesResultOf(7)).toBeUndefined()
  })

  it('M9: with a load in flight, the day asked is loaded again after the cancel', async () => {
    // Arrange
    const { calls } = installFakeApi(cancelRoutes)
    const store = useAgendaGridStore()
    await store.showToday()
    const held = holdFirstRequest('/schedule/grid?date=2026-12-25')
    const loading = store.load('2026-12-25')
    await held.started()

    // Act
    await store.cancelSeries(store.grid!.columns[0]!.appointments[0]!, '2026-12-24', {})
    await vi.waitFor(() => expect(store.isLoading).toBe(false))
    held.release()
    await loading

    // Assert
    const asked = calls.filter((call) => call.path === '/schedule/grid?date=2026-12-25')
    expect(asked).toHaveLength(2)
  })
})
