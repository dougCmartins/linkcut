import { mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, nextTick, ref, type Ref } from 'vue'
import { useCountUp } from './useCountUp'

let frames: FrameRequestCallback[] = []

function setMotion(isAccepted: boolean): void {
  vi.stubGlobal('matchMedia', () => ({ matches: isAccepted }))
}

function runFrame(now: number): Promise<void> {
  const pending = frames
  frames = []
  pending.forEach((callback) => callback(now))
  return nextTick()
}

function mountCounter(target: Ref<number | undefined>) {
  return mount(
    defineComponent({
      setup() {
        const shown = useCountUp(target)
        return () => h('p', String(shown.value))
      },
    }),
  )
}

describe('useCountUp', () => {
  beforeEach(() => {
    frames = []
    vi.spyOn(performance, 'now').mockReturnValue(0)
    vi.stubGlobal('requestAnimationFrame', (callback: FrameRequestCallback) => frames.push(callback))
    vi.stubGlobal('cancelAnimationFrame', () => (frames = []))
  })
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.restoreAllMocks()
  })

  it('counts from zero to the first value', async () => {
    setMotion(true)
    const target = ref<number | undefined>()
    const wrapper = mountCounter(target)

    target.value = 1000
    await nextTick()
    const first = wrapper.text()
    await runFrame(300)
    const middle = Number(wrapper.text())
    await runFrame(600)

    expect(first).toBe('0')
    expect(middle).toBeGreaterThan(0)
    expect(middle).toBeLessThan(1000)
    expect(wrapper.text()).toBe('1000')
    expect(frames).toHaveLength(0)
  })

  it('shows the final value right away with reduced motion', async () => {
    setMotion(false)
    const target = ref<number | undefined>()
    const wrapper = mountCounter(target)

    target.value = 1000
    await nextTick()

    expect(wrapper.text()).toBe('1000')
    expect(frames).toHaveLength(0)
  })

  it('does not count again when the value changes later or was already there', async () => {
    setMotion(true)
    const target = ref<number | undefined>(500)
    const wrapper = mountCounter(target)
    const initial = wrapper.text()

    target.value = 800
    await nextTick()

    expect(initial).toBe('500')
    expect(wrapper.text()).toBe('800')
    expect(frames).toHaveLength(0)
  })

  it('a change in the middle of the count wins over it', async () => {
    setMotion(true)
    const target = ref<number | undefined>()
    const wrapper = mountCounter(target)
    target.value = 1000
    await nextTick()

    target.value = 700
    await nextTick()
    await runFrame(600)

    expect(wrapper.text()).toBe('700')
  })
})
