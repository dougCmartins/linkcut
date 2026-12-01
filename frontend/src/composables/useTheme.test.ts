import { beforeEach, describe, expect, it, vi } from 'vitest'
import { ref } from 'vue'
import { applyThemeToDocument, themeAttributes, useVisitorMode } from './useTheme'
import { ButtonShape, ButtonStyle, ThemeMode, ThemePalette } from '@/types/theme'

const oceanDark = {
  palette: ThemePalette.Ocean,
  mode: ThemeMode.Dark,
  customAccent: null,
  buttonShape: ButtonShape.Pill,
  buttonStyle: ButtonStyle.Fill,
}

describe('applyThemeToDocument', () => {
  it('sets the palette and mode on <html>', () => {
    // Arrange
    const theme = oceanDark

    // Act
    applyThemeToDocument(theme)

    // Assert
    expect(document.documentElement.dataset.theme).toBe('ocean')
    expect(document.documentElement.dataset.mode).toBe('dark')
  })

  it('applies a custom accent with a readable text color, and removes it when turned off', () => {
    // Arrange
    const withAccent = { ...oceanDark, customAccent: '#f5d90a' }

    // Act
    applyThemeToDocument(withAccent)
    const accent = document.documentElement.style.getPropertyValue('--accent')
    const onAccent = document.documentElement.style.getPropertyValue('--on-accent')
    applyThemeToDocument(oceanDark)

    // Assert
    expect(accent).toBe('#f5d90a')
    expect(onAccent).toBe('#000000')
    expect(document.documentElement.style.getPropertyValue('--accent')).toBe('')
  })

  it('sets the button shape on <html>', () => {
    // Arrange
    const theme = { ...oceanDark, buttonShape: ButtonShape.Square }

    // Act
    applyThemeToDocument(theme)

    // Assert
    expect(document.documentElement.dataset.buttonShape).toBe('square')
  })

  it('lets a mode override win over the barber default', () => {
    // Arrange
    const override = ThemeMode.Light

    // Act
    const attributes = themeAttributes(oceanDark, override)

    // Assert
    expect(attributes['data-mode']).toBe('light')
  })
})

describe('useVisitorMode', () => {
  beforeEach(() => {
    localStorage.clear()
    vi.restoreAllMocks()
  })

  it('flips the current mode and remembers it only for that barbershop', () => {
    // Arrange
    const { visitorMode, toggleVisitorMode } = useVisitorMode('shop-a-toggle')

    // Act
    toggleVisitorMode(ThemeMode.Dark)

    // Assert
    expect(visitorMode.value).toBe(ThemeMode.Light)
    expect(localStorage.getItem('linkcut.visitorMode.shop-a-toggle')).toBe('light')
    expect(useVisitorMode('shop-b-toggle').visitorMode.value).toBeNull()
  })

  it('reads the choice again when the slug changes', () => {
    // Arrange
    localStorage.setItem('linkcut.visitorMode.shop-a-reread', 'light')
    const slug = ref<string | null>('shop-a-reread')
    const { visitorMode } = useVisitorMode(slug)
    const first = visitorMode.value

    // Act
    slug.value = 'shop-b-reread'

    // Assert
    expect(first).toBe(ThemeMode.Light)
    expect(visitorMode.value).toBeNull()
  })

  it('ignores the old single key and an invalid stored value', () => {
    // Arrange
    localStorage.setItem('linkcut.visitorMode', 'light')
    localStorage.setItem('linkcut.visitorMode.shop-invalid', 'blue')

    // Act
    const { visitorMode } = useVisitorMode('shop-invalid')

    // Assert
    expect(visitorMode.value).toBeNull()
    expect(localStorage.getItem('linkcut.visitorMode')).toBe('light')
  })

  it('treats a slug like "constructor" as having no choice', () => {
    // Arrange
    const { visitorMode } = useVisitorMode('constructor')

    // Assert
    expect(visitorMode.value).toBeNull()
  })

  it('keeps a choice without slug in memory only', () => {
    // Arrange
    const { visitorMode, setVisitorMode } = useVisitorMode(null)

    // Act
    setVisitorMode(ThemeMode.Light)

    // Assert
    expect(visitorMode.value).toBe(ThemeMode.Light)
    expect(localStorage.length).toBe(0)
    expect(useVisitorMode('shop-any-slug').visitorMode.value).toBeNull()
  })

  it('keeps the choice for the visit when the storage is blocked', () => {
    // Arrange
    vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => {
      throw new Error('blocked')
    })
    const { visitorMode, setVisitorMode } = useVisitorMode('shop-blocked')

    // Act
    setVisitorMode(ThemeMode.Light)

    // Assert
    expect(visitorMode.value).toBe(ThemeMode.Light)
  })

  it('keeps two uses of the composable in sync', () => {
    // Arrange
    const app = useVisitorMode('shop-sync')
    const toggle = useVisitorMode('shop-sync')

    // Act
    toggle.setVisitorMode(ThemeMode.Light)

    // Assert
    expect(app.visitorMode.value).toBe(ThemeMode.Light)
  })
})
