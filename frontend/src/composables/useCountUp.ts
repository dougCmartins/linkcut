import { onBeforeUnmount, ref, watch, type Ref } from 'vue'

const DURATION_MS = 600

/** Only counts when the person accepts motion and the page is on screen (a hidden page gets no frames). */
function canAnimate(): boolean {
  return window.matchMedia?.('(prefers-reduced-motion: no-preference)').matches === true && !document.hidden
}

/**
 * Counts from zero to the first value that arrives, once. A value that was already there, and every later change,
 * shows right away. Read the target itself for accessible names: this one is only for the eyes.
 */
export function useCountUp(target: Readonly<Ref<number | undefined>>): Readonly<Ref<number | undefined>> {
  const shown = ref(target.value)
  let frame = 0

  function countTo(value: number): void {
    const start = performance.now()
    shown.value = 0
    const tick = (now: number): void => {
      const progress = Math.min(1, Math.max(0, (now - start) / DURATION_MS))
      shown.value = Math.round(value * (1 - (1 - progress) ** 3))
      if (progress < 1) frame = requestAnimationFrame(tick)
    }
    frame = requestAnimationFrame(tick)
  }

  watch(target, (value, previous) => {
    cancelAnimationFrame(frame)
    if (value && previous === undefined && canAnimate()) countTo(value)
    else shown.value = value
  })
  onBeforeUnmount(() => cancelAnimationFrame(frame))

  return shown
}
