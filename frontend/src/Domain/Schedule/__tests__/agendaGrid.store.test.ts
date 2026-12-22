import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useAgendaGridStore } from '../agendaGrid.store'
import { ApiError } from '@/http/apiError'
import { envelope, installFakeApi, TEST_API_URL } from '@/utils/testFetch'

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
