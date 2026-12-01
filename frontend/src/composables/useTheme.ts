import { computed, reactive, ref, toValue, type MaybeRefOrGetter } from 'vue'
import type { ThemeSettings } from '@/Domain/Settings/settings.model'
import { ThemeMode, type ButtonShape, type ThemePalette } from '@/types/theme'
import { darken, isHexColor, readableTextOn } from '@/utils/color'

const CUSTOM_ACCENT_VARIABLES = ['--accent', '--on-accent', '--accent-edge'] as const
const ACCENT_EDGE_DARKEN = 0.35
const VISITOR_MODE_KEY_PREFIX = 'linkcut.visitorMode.'

export interface ThemeAttributes {
  'data-theme': ThemePalette
  'data-mode': ThemeMode
  'data-button-shape': ButtonShape
  style: Record<string, string>
}

/** CSS variables for a custom accent: the color, a readable text color on top of it and the button edge. */
export function customAccentVariables(accent: string | null): Record<string, string> {
  if (!accent || !isHexColor(accent)) return {}
  return {
    '--accent': accent,
    '--on-accent': readableTextOn(accent),
    '--accent-edge': darken(accent, ACCENT_EDGE_DARKEN),
  }
}

/** Attributes that theme any element (used on <html> and on the settings previews). */
export function themeAttributes(theme: ThemeSettings, modeOverride: ThemeMode | null = null): ThemeAttributes {
  return {
    'data-theme': theme.palette,
    'data-mode': modeOverride ?? theme.mode,
    'data-button-shape': theme.buttonShape,
    style: customAccentVariables(theme.customAccent),
  }
}

export function applyThemeToDocument(theme: ThemeSettings, modeOverride: ThemeMode | null = null): void {
  const root = document.documentElement
  const attributes = themeAttributes(theme, modeOverride)
  root.dataset.theme = attributes['data-theme']
  root.dataset.mode = attributes['data-mode']
  root.dataset.buttonShape = attributes['data-button-shape']
  CUSTOM_ACCENT_VARIABLES.forEach((name) => {
    const value = attributes.style[name]
    if (value) root.style.setProperty(name, value)
    else root.style.removeProperty(name)
  })
}

function readVisitorMode(slug: string): ThemeMode | null {
  try {
    const stored = localStorage.getItem(`${VISITOR_MODE_KEY_PREFIX}${slug}`)
    return stored === ThemeMode.Dark || stored === ThemeMode.Light ? stored : null
  } catch {
    return null
  }
}

// Shared by every use of the composable. Holds the choices made in this visit (so a blocked storage still works).
const choicesBySlug = reactive(new Map<string, ThemeMode>())
// Without a slug the choice lives only here and belongs to no barbershop.
const choiceWithoutSlug = ref<ThemeMode | null>(null)

/** Light/dark choice of the person visiting a barbershop's public pages. Overrides that barbershop's default for them only. */
export function useVisitorMode(slug: MaybeRefOrGetter<string | null>) {
  const visitorMode = computed<ThemeMode | null>(() => {
    const current = toValue(slug)
    if (current === null) return choiceWithoutSlug.value
    return choicesBySlug.get(current) ?? readVisitorMode(current)
  })

  function setVisitorMode(mode: ThemeMode): void {
    const current = toValue(slug)
    if (current === null) {
      choiceWithoutSlug.value = mode
      return
    }
    choicesBySlug.set(current, mode)
    try {
      localStorage.setItem(`${VISITOR_MODE_KEY_PREFIX}${current}`, mode)
    } catch {
      // Storage blocked: the choice still applies for this visit.
    }
  }

  function toggleVisitorMode(currentMode: ThemeMode): void {
    setVisitorMode(currentMode === ThemeMode.Dark ? ThemeMode.Light : ThemeMode.Dark)
  }

  return { visitorMode, setVisitorMode, toggleVisitorMode }
}
