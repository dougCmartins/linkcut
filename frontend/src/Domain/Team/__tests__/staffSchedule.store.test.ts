import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useStaffScheduleStore } from '../staffSchedule.store'
import type { NewStaffTimeBlock } from '../staffSchedule.model'
import { installFakeApi, type FakeCall } from '@/utils/testFetch'

const BLOCK: NewStaffTimeBlock = { startsAt: '2026-11-26 13:00', endsAt: '2026-11-26 18:00', recurrence: null, weekdays: null, note: null }
const row = { id: 4, staff_id: 2, starts_at: '2026-11-26 09:00', ends_at: '2026-11-26 10:00', recurrence: null, weekdays: null, note: null }

function installApi(conflicting: number | null | undefined) {
  return installFakeApi({
    'GET /team/staff/:id/blocks': () => ({ status: 200, body: [row] }),
    'POST /team/staff/:id/blocks': ({ body }: FakeCall) => ({
      status: 201,
      body: { id: 5, staff_id: 2, ...(body as object), ...(conflicting === undefined ? {} : { conflicting_bookings: conflicting }) },
    }),
    'DELETE /team/staff/:id/blocks/:blockId': () => ({ status: 204 }),
  })
}

describe('staffSchedule store', () => {
  beforeEach(() => setActivePinia(createPinia()))
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('loadBlocks fetches only the blocks, not the hours nor the services', async () => {
    // Arrange
    const { calls } = installApi(null)
    const store = useStaffScheduleStore()

    // Act
    await store.loadBlocks(2)

    // Assert
    expect(calls.map((call) => `${call.method} ${call.path}`)).toEqual(['GET /team/staff/2/blocks'])
    expect(store.blocks).toHaveLength(1)
    expect(store.staffId).toBe(2)
  })

  it('keeps the count of bookings the new block overlaps', async () => {
    // Arrange
    installApi(3)
    const store = useStaffScheduleStore()
    await store.loadBlocks(2)

    // Act
    await store.addBlock(BLOCK)

    // Assert
    expect(store.conflictingBookings).toBe(3)
    expect(store.blocks).toHaveLength(2)
    expect(store.blocks[1]).not.toHaveProperty('conflictingBookings')
  })

  it.each([0, null, undefined])('shows no warning when the count is %s', async (count) => {
    // Arrange
    installApi(count)
    const store = useStaffScheduleStore()
    await store.loadBlocks(2)

    // Act
    await store.addBlock(BLOCK)

    // Assert
    expect(store.conflictingBookings).toBeNull()
  })

  it('clears the warning when a block is removed', async () => {
    // Arrange
    installApi(2)
    const store = useStaffScheduleStore()
    await store.loadBlocks(2)
    await store.addBlock(BLOCK)

    // Act
    await store.removeBlock(4)

    // Assert
    expect(store.conflictingBookings).toBeNull()
  })

  describe('hour overrides', () => {
    const override = { id: 7, staff_id: 2, starts_on: '2026-12-24', ends_on: '2026-12-24', is_open: false, opens_at: null, closes_at: null, break_starts_at: null, break_ends_at: null, note: null }
    const NEW_OVERRIDE = { startsOn: '2026-12-20', endsOn: '2026-12-20', isOpen: true, opensAt: '10:00', closesAt: '14:00', breakStartsAt: null, breakEndsAt: null, note: null }

    function installOverridesApi(conflicting: number) {
      return installFakeApi({
        'GET /team/staff/:id/hours': () => ({ status: 200, body: [] }),
        'GET /team/staff/:id/services': () => ({ status: 200, body: { service_ids: [] } }),
        'GET /team/staff/:id/blocks': () => ({ status: 200, body: [] }),
        'GET /team/staff/:id/hour-overrides': () => ({ status: 200, body: [override] }),
        'POST /team/staff/:id/hour-overrides': ({ body }: FakeCall) => ({ status: 201, body: { id: 8, staff_id: 2, ...(body as object), conflicting_bookings: conflicting } }),
        'DELETE /team/staff/:id/hour-overrides/:overrideId': () => ({ status: 204 }),
      })
    }

    it('load fetches the overrides; add keeps them sorted and keeps the conflict count', async () => {
      // Arrange
      installOverridesApi(2)
      const store = useStaffScheduleStore()
      await store.load(2)

      // Act
      await store.addHourOverride(NEW_OVERRIDE)

      // Assert
      expect(store.hourOverrides.map((item) => item.id)).toEqual([8, 7])
      expect(store.overrideConflicts).toBe(2)
    })

    it('shows no warning for zero conflicts and clears it on remove', async () => {
      // Arrange
      installOverridesApi(0)
      const store = useStaffScheduleStore()
      await store.load(2)
      await store.addHourOverride(NEW_OVERRIDE)
      expect(store.overrideConflicts).toBeNull()
      store.overrideConflicts = 4

      // Act
      await store.removeHourOverride(7)

      // Assert
      expect(store.hourOverrides.map((item) => item.id)).toEqual([8])
      expect(store.overrideConflicts).toBeNull()
    })
  })
})
