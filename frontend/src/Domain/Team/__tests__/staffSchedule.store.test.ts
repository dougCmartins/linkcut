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
})
