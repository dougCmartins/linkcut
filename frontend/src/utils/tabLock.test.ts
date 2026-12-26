import { afterEach, describe, expect, it, vi } from 'vitest'
import { withTabLock } from './tabLock'
import { installFakeTabLocks } from './testTabLock'

describe('withTabLock', () => {
  afterEach(() => void vi.useRealTimers())

  it('runs actions of the same name one at a time, and of other names right away', async () => {
    // Arrange
    installFakeTabLocks()
    const steps: string[] = []
    let release = () => {}
    const held = new Promise<void>((resolve) => (release = resolve))
    const first = withTabLock('a', async () => {
      await held
      steps.push('first a')
    })
    const second = withTabLock('a', async () => void steps.push('second a'))

    // Act
    await withTabLock('b', async () => void steps.push('b'))
    release()
    await Promise.all([first, second])

    // Assert
    expect(steps).toEqual(['b', 'first a', 'second a'])
  })

  it('without the API runs the action directly', async () => {
    // Arrange
    const action = vi.fn(async () => 'done')

    // Act
    const result = await withTabLock('a', action)

    // Assert
    expect(result).toBe('done')
    expect(action).toHaveBeenCalledTimes(1)
  })

  it('runs the action when the browser refuses the lock', async () => {
    // Arrange
    installFakeTabLocks()
    vi.spyOn(navigator.locks, 'request').mockRejectedValue(new DOMException('blocked', 'SecurityError'))

    const action = vi.fn(async () => 'done')

    // Act
    const result = await withTabLock('a', action)

    // Assert
    expect(result).toBe('done')
    expect(action).toHaveBeenCalledTimes(1)
  })

  it.each([
    { outcome: 'result', action: async () => 'done' },
    { outcome: 'failure', action: () => Promise.reject(new Error('done')) },
  ])('hands over the $outcome at once and lets the next tab in only 200 ms later', async ({ action }) => {
    // Arrange
    vi.useFakeTimers()
    installFakeTabLocks()
    const first = vi.fn(action)
    const next = vi.fn(async () => undefined)
    const settled = vi.fn()

    // Act
    void withTabLock<string>('a', first).then(settled, (error: Error) => settled(error.message))
    void withTabLock('a', next)
    await vi.advanceTimersByTimeAsync(199)
    const isNextInEarly = next.mock.calls.length > 0
    const outcomes = [...settled.mock.calls]
    await vi.advanceTimersByTimeAsync(1)

    // Assert
    expect(outcomes).toEqual([['done']])
    expect(isNextInEarly).toBe(false)
    expect(next).toHaveBeenCalledTimes(1)
    expect(first).toHaveBeenCalledTimes(1)
  })
})
