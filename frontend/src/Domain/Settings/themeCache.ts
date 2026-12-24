import type { ThemeSettings } from './settings.model'
import { BUTTON_SHAPES, BUTTON_STYLES, THEME_PALETTES, ThemeMode } from '@/types/theme'

/**
 * Themes kept on this device, so a page paints with the right one before the API answers.
 * Each value names its owner (a barbershop or an account and unit): it is never applied to anyone else.
 */

export const PANEL_THEME_KEY = 'linkcut.theme'

export const visitorThemeKey = (slug: string): string => `linkcut.visitor-theme.${slug}`

function isTheme(value: unknown): value is ThemeSettings {
  if (typeof value !== 'object' || value === null) return false
  const theme = value as ThemeSettings
  return (
    THEME_PALETTES.includes(theme.palette) &&
    Object.values(ThemeMode).includes(theme.mode) &&
    (theme.customAccent === null || typeof theme.customAccent === 'string') &&
    BUTTON_SHAPES.includes(theme.buttonShape) &&
    BUTTON_STYLES.includes(theme.buttonStyle)
  )
}

/** Null when there is none for this owner, the data is not a theme or the storage is blocked. */
export function readTheme(key: string, owner: string): ThemeSettings | null {
  try {
    const stored = JSON.parse(localStorage.getItem(key) ?? 'null') as { owner?: unknown; theme?: unknown } | null
    return stored?.owner === owner && isTheme(stored.theme) ? stored.theme : null
  } catch {
    return null
  }
}

export function writeTheme(key: string, owner: string, theme: ThemeSettings): void {
  try {
    localStorage.setItem(key, JSON.stringify({ owner, theme }))
  } catch {
    // Storage blocked: the theme arrives with the API.
  }
}

export function removeTheme(key: string): void {
  try {
    localStorage.removeItem(key)
  } catch {
    // Storage blocked: nothing was kept.
  }
}
