import { describe, expect, it } from 'vitest'
import { router, scrollBehavior } from '@/router'

function scrollFrom(from: string, to: string) {
  type Target = Parameters<typeof scrollBehavior>[0]
  return scrollBehavior(router.resolve(to) as Target, router.resolve(from) as Target, null)
}

describe('scrollBehavior', () => {
  it('starts a new page at the top', () => {
    // Arrange / Act
    const position = scrollFrom('/painel?menu=1', '/painel/historico')

    // Assert
    expect(position).toEqual({ top: 0 })
  })

  it('keeps the place when a sheet opens or closes on the same page', () => {
    // Arrange / Act
    const onOpen = scrollFrom('/painel/historico', '/painel/historico?menu=1')
    const onClose = scrollFrom('/painel/historico?menu=1', '/painel/historico')

    // Assert
    expect(onOpen).toBe(false)
    expect(onClose).toBe(false)
  })
})
