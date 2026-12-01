import { describe, expect, it, vi } from 'vitest'
import { defineComponent, h, ref } from 'vue'
import { createEvent, fireEvent, render, screen } from '@testing-library/vue'
import userEvent from '@testing-library/user-event'
import SelectField from './SelectField.vue'

const options = [
  { value: 'sp', label: 'São Paulo' },
  { value: 'rj', label: 'Rio de Janeiro' },
  { value: 'mg', label: 'Minas Gerais' },
]

function renderSelect(props: Record<string, unknown> = {}) {
  const onUpdate = vi.fn()
  const result = render(SelectField, {
    props: { label: 'Estado', options, modelValue: 'rj', 'onUpdate:modelValue': onUpdate, ...props },
  })
  return { ...result, onUpdate, field: screen.getByRole('combobox', { name: 'Estado' }) }
}

describe('SelectField', () => {
  it('shows the label and the selected option text', () => {
    // Arrange
    const { field } = renderSelect()

    // Assert
    expect(field.textContent).toContain('Rio de Janeiro')
    expect(screen.getByText('Estado')).toBeTruthy()
  })

  it('shows the placeholder, but not in the list, when there is no matching value', async () => {
    // Arrange
    const user = userEvent.setup()
    const { field } = renderSelect({ modelValue: '', placeholder: 'Escolha' })

    // Act
    await user.click(field)

    // Assert
    expect(field.textContent).toContain('Escolha')
    expect(screen.getAllByRole('option')).toHaveLength(3)
  })

  it('exposes the error to assistive technology', () => {
    // Arrange
    const { field } = renderSelect({ error: 'Obrigatório' })

    // Assert
    expect(field.getAttribute('aria-invalid')).toBe('true')
    expect(field.getAttribute('aria-describedby')).toBe(screen.getByText('Obrigatório').id)
    expect(field.getAttribute('aria-haspopup')).toBe('listbox')
    expect(field.getAttribute('aria-expanded')).toBe('false')
  })

  it('does not break with an empty list', async () => {
    // Arrange
    const user = userEvent.setup()
    const { field, onUpdate } = renderSelect({ options: [], modelValue: '' })

    // Act
    await user.click(field)
    await user.keyboard('{ArrowDown}{Enter}')

    // Assert
    expect(onUpdate).not.toHaveBeenCalled()
    expect(screen.queryAllByRole('option')).toHaveLength(0)
  })

  it('opens from the label and selects an option by click, keeping the focus on the field', async () => {
    // Arrange
    const user = userEvent.setup()
    const { field, onUpdate } = renderSelect()

    // Act
    await user.click(screen.getByText('Estado'))
    await user.click(screen.getByRole('option', { name: 'Minas Gerais' }))

    // Assert
    expect(onUpdate).toHaveBeenCalledWith('mg')
    expect(field.getAttribute('aria-expanded')).toBe('false')
    expect(document.activeElement).toBe(field)
  })

  it('does not emit when the selected option is chosen again', async () => {
    // Arrange
    const user = userEvent.setup()
    const { field, onUpdate } = renderSelect()

    // Act
    await user.click(field)
    await user.click(screen.getByRole('option', { name: 'Rio de Janeiro' }))

    // Assert
    expect(onUpdate).not.toHaveBeenCalled()
  })

  it('opens with the selected option active and marks it', async () => {
    // Arrange
    const user = userEvent.setup()
    const { field } = renderSelect()

    // Act
    await user.click(field)

    // Assert
    const selected = screen.getByRole('option', { name: 'Rio de Janeiro' })
    expect(selected.getAttribute('aria-selected')).toBe('true')
    expect(field.getAttribute('aria-activedescendant')).toBe(selected.id)
  })

  it('moves with arrows without wrapping, and Home and End jump to the ends', async () => {
    // Arrange
    const user = userEvent.setup()
    const { field } = renderSelect({ modelValue: 'sp' })
    const active = () => document.getElementById(field.getAttribute('aria-activedescendant') ?? '')?.textContent

    // Act
    await user.click(field)
    await user.keyboard('{ArrowUp}')
    const atTop = active()
    await user.keyboard('{End}')
    const atEnd = active()
    await user.keyboard('{ArrowDown}')
    const pastEnd = active()
    await user.keyboard('{Home}')

    // Assert
    expect(atTop).toContain('São Paulo')
    expect(atEnd).toContain('Minas Gerais')
    expect(pastEnd).toContain('Minas Gerais')
    expect(active()).toContain('São Paulo')
  })

  it('opens with the arrow keys, Enter and Space, and selects with Enter and Space', async () => {
    // Arrange
    const user = userEvent.setup()
    const { field, onUpdate } = renderSelect({ modelValue: 'sp' })
    field.focus()

    // Act
    await user.keyboard('{ArrowDown}')
    const openedByArrow = field.getAttribute('aria-expanded')
    await user.keyboard('{ArrowDown}{Enter}')
    await user.keyboard(' ')
    const openedBySpace = field.getAttribute('aria-expanded')
    await user.keyboard('{ArrowDown}{ArrowDown} ')

    // Assert
    expect(openedByArrow).toBe('true')
    expect(openedBySpace).toBe('true')
    expect(onUpdate).toHaveBeenNthCalledWith(1, 'rj')
    expect(onUpdate).toHaveBeenNthCalledWith(2, 'mg')
  })

  it('closes with Esc without reaching the parent and without selecting', async () => {
    // Arrange
    const user = userEvent.setup()
    const parentKeydown = vi.fn()
    const { field, onUpdate } = renderSelect()
    document.body.addEventListener('keydown', parentKeydown)
    await user.click(field)

    // Act
    await user.keyboard('{ArrowDown}{Escape}')
    document.body.removeEventListener('keydown', parentKeydown)

    // Assert
    expect(field.getAttribute('aria-expanded')).toBe('false')
    expect(onUpdate).not.toHaveBeenCalled()
    expect(parentKeydown.mock.calls.filter(([event]) => (event as KeyboardEvent).key === 'Escape')).toHaveLength(0)
  })

  it('closes with Tab without selecting', async () => {
    // Arrange
    const user = userEvent.setup()
    const { field, onUpdate } = renderSelect()
    await user.click(field)

    // Act
    await user.keyboard('{ArrowDown}{Tab}')

    // Assert
    expect(field.getAttribute('aria-expanded')).toBe('false')
    expect(onUpdate).not.toHaveBeenCalled()
  })

  it('closes on a click outside without selecting', async () => {
    // Arrange
    const user = userEvent.setup()
    const { field, onUpdate } = renderSelect()
    await user.click(field)

    // Act
    await user.click(document.body)

    // Assert
    expect(field.getAttribute('aria-expanded')).toBe('false')
    expect(onUpdate).not.toHaveBeenCalled()
  })

  it('searches by the start of the text, ignoring case and accents, and selects only on Enter', async () => {
    // Arrange
    const user = userEvent.setup()
    const { field, onUpdate } = renderSelect({ modelValue: 'rj' })
    field.focus()

    // Act
    await user.keyboard('sao')
    const opened = field.getAttribute('aria-expanded')
    const onlyMoved = onUpdate.mock.calls.length
    await user.keyboard('{Enter}')

    // Assert
    expect(opened).toBe('true')
    expect(onlyMoved).toBe(0)
    expect(onUpdate).toHaveBeenCalledWith('sp')
  })

  it('takes Space as part of the text while searching', async () => {
    // Arrange
    const user = userEvent.setup()
    const { field } = renderSelect({ modelValue: 'sp' })
    field.focus()

    // Act
    await user.keyboard('rio d')

    // Assert
    const active = document.getElementById(field.getAttribute('aria-activedescendant') ?? '')
    expect(active?.textContent).toContain('Rio de Janeiro')
    expect(field.getAttribute('aria-expanded')).toBe('true')
  })

  it('does not submit the form when Enter is pressed', async () => {
    // Arrange
    const user = userEvent.setup()
    const onSubmit = vi.fn((event: Event) => event.preventDefault())
    const Host = defineComponent({
      setup() {
        const value = ref('sp')
        return () =>
          h('form', { onSubmit }, [h(SelectField, { label: 'Estado', options, modelValue: value.value, 'onUpdate:modelValue': (v: string) => (value.value = v) })])
      },
    })
    render(Host)
    const field = screen.getByRole('combobox', { name: 'Estado' })
    field.focus()

    // Act
    await user.keyboard('{Enter}{ArrowDown}{Enter}')

    // Assert
    expect(onSubmit).not.toHaveBeenCalled()
  })

  it('opens upward when it does not fit below and there is more room above', async () => {
    // Arrange
    const user = userEvent.setup()
    const { field } = renderSelect()
    vi.spyOn(field, 'getBoundingClientRect').mockReturnValue({ top: 600, bottom: 644, left: 0, right: 300, width: 300, height: 44, x: 0, y: 600, toJSON: () => ({}) })
    vi.stubGlobal('innerHeight', 700)

    // Act
    await user.click(field)

    // Assert
    const list = screen.getByRole('listbox')
    expect(list.className).toContain('bottom-full')
    expect(list.style.maxHeight).toBe('256px')
    vi.unstubAllGlobals()
  })

  it('opens downward and limits the height to the room below', async () => {
    // Arrange
    const user = userEvent.setup()
    const { field } = renderSelect()
    vi.spyOn(field, 'getBoundingClientRect').mockReturnValue({ top: 20, bottom: 64, left: 0, right: 300, width: 300, height: 44, x: 0, y: 20, toJSON: () => ({}) })
    vi.stubGlobal('innerHeight', 150)

    // Act
    await user.click(field)

    // Assert
    const list = screen.getByRole('listbox')
    expect(list.className).toContain('top-full')
    expect(list.style.maxHeight).toBe('78px')
    vi.unstubAllGlobals()
  })

  it('does not select when the pointer goes down on an option', async () => {
    // Arrange
    const user = userEvent.setup()
    const { field, onUpdate } = renderSelect()
    await user.click(field)

    // Act
    const mouseDown = createEvent.mouseDown(screen.getByRole('option', { name: 'Minas Gerais' }))
    await fireEvent(screen.getByRole('option', { name: 'Minas Gerais' }), mouseDown)

    // Assert
    expect(mouseDown.defaultPrevented).toBe(true)
    expect(onUpdate).not.toHaveBeenCalled()
  })

  it('keeps the list open and the focus when the pointer goes down on the list itself', async () => {
    // Arrange
    const user = userEvent.setup()
    const { field } = renderSelect()
    await user.click(field)
    const list = screen.getByRole('listbox')
    const mouseDown = createEvent.mouseDown(list)

    // Act
    await fireEvent(list, mouseDown)

    // Assert
    expect(mouseDown.defaultPrevented).toBe(true)
    expect(field.getAttribute('aria-expanded')).toBe('true')
    expect(document.activeElement).toBe(field)
  })

  it('focuses the button when opened by a click that does not focus it', async () => {
    // Arrange
    const { field } = renderSelect()

    // Act
    await fireEvent.click(field)

    // Assert
    expect(document.activeElement).toBe(field)
  })
})
