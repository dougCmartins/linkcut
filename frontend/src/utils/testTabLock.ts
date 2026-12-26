import { onTestFinished, vi } from 'vitest'

/** Test helper: navigator.locks (missing in jsdom) that runs one action at a time per name. Removed when the test ends. */
export function installFakeTabLocks() {
  const names: string[] = []
  const tails = new Map<string, Promise<unknown>>()
  const locks = {
    request<T>(name: string, action: () => Promise<T>): Promise<T> {
      names.push(name)
      const granted = (tails.get(name) ?? Promise.resolve()).then(action)
      tails.set(name, granted.catch(() => undefined))
      return granted
    },
  }
  Object.defineProperty(navigator, 'locks', { configurable: true, value: locks })
  onTestFinished(() => void Reflect.deleteProperty(navigator, 'locks'))
  return { names }
}

/** Test helper: like Firefox, whoever reads `key` still gets the old value for `ms` after the next write. */
export function delayStoredWrites(key: string, ms: number) {
  const old = localStorage.getItem(key)
  const { getItem, setItem } = Storage.prototype
  let visibleAt = Infinity
  const spies = [
    vi.spyOn(Storage.prototype, 'setItem').mockImplementation(function (this: Storage, name, value) {
      if (name === key) visibleAt = Math.min(visibleAt, Date.now() + ms)
      setItem.call(this, name, value)
    }),
    vi.spyOn(Storage.prototype, 'getItem').mockImplementation(function (this: Storage, name) {
      return name === key && Date.now() < visibleAt ? old : getItem.call(this, name)
    }),
  ]
  onTestFinished(() => spies.forEach((spy) => spy.mockRestore()))
}
