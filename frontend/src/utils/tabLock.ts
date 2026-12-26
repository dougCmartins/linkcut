/**
 * How long the lock stays held after the action ends. Firefox copies localStorage to the other tabs asynchronously, so
 * a tab let in at once could still read the old value.
 */
const STORAGE_SETTLE_MS = 200

/**
 * Runs the action while no other tab of this browser holds the same lock (Web Locks API). The caller gets the outcome
 * at once; only the other tabs wait for what was stored to reach them.
 * Where locks are missing (old browser, plain http) or refused (storage blocked), it just runs the action.
 */
export function withTabLock<T>(name: string, action: () => Promise<T>): Promise<T> {
  // Typed as always present, but it is not.
  const locks = navigator.locks as LockManager | undefined
  if (!locks) return action()
  return new Promise<T>((resolve, reject) => {
    let isGranted = false
    locks
      .request(name, async () => {
        isGranted = true
        const running = action()
        resolve(running)
        await running.catch(() => undefined)
        await new Promise((release) => setTimeout(release, STORAGE_SETTLE_MS))
      })
      // Only a refused lock falls back: once granted, the action is never run again.
      .catch((error: unknown) => (isGranted ? reject(error) : resolve(action())))
  })
}
