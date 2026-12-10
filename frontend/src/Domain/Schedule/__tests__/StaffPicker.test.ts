import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import userEvent from '@testing-library/user-event'
import { defineComponent, h, nextTick, ref, type Ref } from 'vue'
import StaffPicker from '../StaffPicker.vue'
import type { PublicStaff } from '../booking.model'
import { renderWithPlugins } from '@/utils/testRender'

const RAFAEL: PublicStaff = { id: 1, name: 'Rafael', avatar: 'https://cdn.example/rafael.webp' }
const BRUNO: PublicStaff = { id: 2, name: 'Bruno', avatar: null }

function renderPicker(options: {
  staff?: PublicStaff[]
  isLoading?: boolean
  modelValue?: number | null
} = {}) {
  const selected = ref<number | null>(options.modelValue ?? null)
  const staff = options.staff ?? [RAFAEL, BRUNO]
  const isLoading = options.isLoading ?? false

  const Host = defineComponent({
    setup() {
      return () =>
        h(StaffPicker, {
          staff,
          isLoading,
          label: 'Escolha o barbeiro',
          modelValue: selected.value,
          'onUpdate:modelValue': (value: number | null) => {
            selected.value = value
          },
        })
    },
  })

  const result = renderWithPlugins(Host)
  return { ...result, selected: selected as Ref<number | null> }
}

describe('StaffPicker', () => {
  let scrollTo: ReturnType<typeof vi.fn>

  beforeEach(() => {
    scrollTo = vi.fn()
    HTMLElement.prototype.scrollTo = scrollTo as unknown as typeof HTMLElement.prototype.scrollTo
  })

  afterEach(() => {
    vi.restoreAllMocks()
  })

  it('renders a radiogroup with any plus one card per barber', () => {
    // Arrange & Act
    renderPicker()

    // Assert
    const group = screen.getByRole('radiogroup', { name: 'Escolha o barbeiro' })
    expect(group.querySelectorAll('[role=radio]')).toHaveLength(3)
    expect(screen.getByRole('radio', { name: 'Qualquer um disponível' })).toBeTruthy()
    expect(screen.getByRole('radio', { name: 'Rafael' })).toBeTruthy()
    expect(screen.getByRole('radio', { name: 'Bruno' })).toBeTruthy()
  })

  it('shows the barber photo and name', () => {
    // Arrange & Act
    renderPicker({ staff: [RAFAEL] })

    // Assert
    const card = screen.getByRole('radio', { name: 'Rafael' })
    const photo = card.querySelector('img')
    expect(photo?.getAttribute('src')).toBe(RAFAEL.avatar)
    expect(photo?.getAttribute('alt')).toBe('')
    expect(card.textContent).toContain('Rafael')
  })

  it('falls back to the initial when there is no photo', () => {
    // Arrange & Act
    renderPicker({ staff: [BRUNO] })

    // Assert
    const card = screen.getByRole('radio', { name: 'Bruno' })
    expect(card.querySelector('img')).toBeNull()
    expect(card.textContent).toContain('B')
    expect(card.textContent).toContain('Bruno')
  })

  it('any is checked by default', () => {
    // Arrange & Act
    renderPicker()

    // Assert
    expect(screen.getByRole('radio', { name: 'Qualquer um disponível' }).getAttribute('aria-checked')).toBe('true')
    expect(screen.getByRole('radio', { name: 'Rafael' }).getAttribute('aria-checked')).toBe('false')
    expect(screen.getByRole('radio', { name: 'Bruno' }).getAttribute('aria-checked')).toBe('false')
  })

  it('clicking a card checks only it and emits its id', async () => {
    // Arrange
    const { selected } = renderPicker()

    // Act
    await fireEvent.click(screen.getByRole('radio', { name: 'Bruno' }))

    // Assert
    expect(selected.value).toBe(2)
    expect(screen.getByRole('radio', { name: 'Bruno' }).getAttribute('aria-checked')).toBe('true')
    expect(screen.getByRole('radio', { name: 'Qualquer um disponível' }).getAttribute('aria-checked')).toBe('false')
    expect(screen.getByRole('radio', { name: 'Rafael' }).getAttribute('aria-checked')).toBe('false')
    expect(
      screen.getByRole('radio', { name: 'Bruno' }).querySelector('[aria-hidden="true"] svg'),
    ).toBeTruthy()
  })

  it('enter and space select the focused card', async () => {
    // Arrange
    const user = userEvent.setup()
    const { selected } = renderPicker()
    const rafael = screen.getByRole('radio', { name: 'Rafael' })

    // Act — Enter
    rafael.focus()
    await user.keyboard('{Enter}')

    // Assert
    expect(selected.value).toBe(1)
    expect(rafael.getAttribute('aria-checked')).toBe('true')

    // Act — Space on another card
    const bruno = screen.getByRole('radio', { name: 'Bruno' })
    bruno.focus()
    await user.keyboard(' ')

    // Assert
    expect(selected.value).toBe(2)
    expect(bruno.getAttribute('aria-checked')).toBe('true')
  })

  it('shows placeholders while loading', () => {
    // Arrange & Act
    const { container } = renderPicker({ isLoading: true, staff: [RAFAEL, BRUNO] })

    // Assert
    expect(screen.queryByRole('radiogroup')).toBeNull()
    const placeholders = container.querySelectorAll('[aria-hidden="true"] .animate-pulse')
    expect(placeholders.length).toBeGreaterThanOrEqual(3)
    placeholders.forEach((node) => {
      expect(node.className).toContain('aspect-[3/4]')
    })
  })

  it('keeps scrolling to the selected card', async () => {
    // Arrange
    renderPicker({ modelValue: null })
    scrollTo.mockClear()

    // Act
    await fireEvent.click(screen.getByRole('radio', { name: 'Rafael' }))
    await nextTick()

    // Assert
    expect(scrollTo).toHaveBeenCalledWith(expect.objectContaining({ behavior: 'smooth' }))
  })
})
