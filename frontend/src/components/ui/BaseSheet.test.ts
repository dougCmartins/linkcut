import { afterEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen, within } from '@testing-library/vue'
import userEvent from '@testing-library/user-event'
import { defineComponent, h, nextTick, ref } from 'vue'
import BaseSheet from './BaseSheet.vue'
import SelectField from './SelectField.vue'
import TextField from './TextField.vue'
import { renderWithPlugins } from '@/utils/testRender'

afterEach(() => {
  document.body.style.overflow = ''
  document.body.innerHTML = ''
})

describe('BaseSheet', () => {
  it('exposes dialog, aria-modal and a unique labelledby id per instance', async () => {
    // Arrange & Act
    const Dual = defineComponent({
      setup() {
        return () =>
          h('div', [
            h(BaseSheet, { title: 'Folha A' }, () => 'conteúdo A'),
            h(BaseSheet, { title: 'Folha B' }, () => 'conteúdo B'),
          ])
      },
    })
    renderWithPlugins(Dual)

    // Assert
    const dialogs = screen.getAllByRole('dialog')
    expect(dialogs).toHaveLength(2)
    const firstDialog = dialogs[0]!
    const secondDialog = dialogs[1]!
    expect(firstDialog.getAttribute('aria-modal')).toBe('true')
    expect(secondDialog.getAttribute('aria-modal')).toBe('true')
    const idA = firstDialog.getAttribute('aria-labelledby')
    const idB = secondDialog.getAttribute('aria-labelledby')
    expect(idA).toBeTruthy()
    expect(idB).toBeTruthy()
    expect(idA).not.toBe(idB)
    expect(document.getElementById(idA!)?.textContent).toBe('Folha A')
    expect(document.getElementById(idB!)?.textContent).toBe('Folha B')
  })

  it('receives focus on open and returns it to the opener on close', async () => {
    // Arrange
    const opener = document.createElement('button')
    opener.textContent = 'Abrir'
    document.body.appendChild(opener)
    opener.focus()
    expect(document.activeElement).toBe(opener)

    const Host = defineComponent({
      props: { open: { type: Boolean, required: true } },
      setup(props) {
        return () => (props.open ? h(BaseSheet, { title: 'Foco' }, () => 'corpo') : null)
      },
    })
    const view = renderWithPlugins(Host, { props: { open: true } })
    await nextTick()

    // Assert — focus moved into the sheet
    expect(document.activeElement).toBe(screen.getByRole('dialog', { name: 'Foco' }))

    // Act — unmount (close)
    await view.rerender({ open: false })
    await nextTick()

    // Assert — focus restored
    expect(document.activeElement).toBe(opener)
  })

  it('traps Tab and Shift+Tab inside the sheet', async () => {
    // Arrange
    renderWithPlugins(BaseSheet, {
      props: { title: 'Trap' },
      slots: {
        default: () =>
          h('div', [
            h('button', { type: 'button' }, 'Primeiro'),
            h('button', { type: 'button' }, 'Último'),
          ]),
      },
    })
    await nextTick()
    const dialog = screen.getByRole('dialog', { name: 'Trap' })
    const closeBtn = within(dialog).getByRole('button', { name: 'Fechar' })
    const first = within(dialog).getByRole('button', { name: 'Primeiro' })
    const last = within(dialog).getByRole('button', { name: 'Último' })

    // Act — Tab from last wraps to first focusable (close)
    last.focus()
    await fireEvent.keyDown(window, { key: 'Tab' })

    // Assert
    expect(document.activeElement).toBe(closeBtn)

    // Act — Shift+Tab from close wraps to last
    closeBtn.focus()
    await fireEvent.keyDown(window, { key: 'Tab', shiftKey: true })

    // Assert
    expect(document.activeElement).toBe(last)
    expect(first).toBeTruthy()
  })

  it('closes with Escape without notifying a listener underneath', async () => {
    // Arrange
    const underneath = vi.fn()
    window.addEventListener('keydown', underneath)
    const { emitted } = renderWithPlugins(BaseSheet, { props: { title: 'Esc' } })
    await nextTick()

    // Act
    await fireEvent.keyDown(window, { key: 'Escape' })

    // Assert
    expect(emitted('close')).toHaveLength(1)
    expect(underneath).not.toHaveBeenCalled()
    window.removeEventListener('keydown', underneath)
  })

  it('escape closes an open listbox before the sheet', async () => {
    // Arrange
    const user = userEvent.setup()
    const onClose = vi.fn()
    const FormSheet = defineComponent({
      setup() {
        const note = ref('')
        const barber = ref('')
        return () =>
          h(BaseSheet, { title: 'Formulário', onClose }, () => [
            h(TextField, { label: 'Nota', modelValue: note.value, 'onUpdate:modelValue': (text: string) => (note.value = text) }),
            h(SelectField, {
              label: 'Barbeiro',
              options: [{ value: '1', label: 'Bia' }],
              modelValue: barber.value,
              'onUpdate:modelValue': (value: string) => (barber.value = value),
            }),
          ])
      },
    })
    renderWithPlugins(FormSheet)
    await user.type(screen.getByLabelText('Nota'), 'Troco')
    const select = screen.getByRole('combobox', { name: 'Barbeiro' })
    await user.click(select)
    expect(select.getAttribute('aria-expanded')).toBe('true')

    // Act
    await user.keyboard('{Escape}')

    // Assert
    expect(select.getAttribute('aria-expanded')).toBe('false')
    expect(onClose).not.toHaveBeenCalled()
    expect((screen.getByLabelText('Nota') as HTMLInputElement).value).toBe('Troco')

    // Act
    await user.keyboard('{Escape}')

    // Assert
    expect(onClose).toHaveBeenCalledTimes(1)
  })

  it('closes only the top sheet with Escape when two are stacked', async () => {
    // Arrange
    const onBottom = vi.fn()
    const onTop = vi.fn()
    const Stacked = defineComponent({
      setup() {
        return () =>
          h('div', [
            h(BaseSheet, { title: 'Baixo', onClose: onBottom }, () => 'baixo'),
            h(BaseSheet, { title: 'Cima', onClose: onTop }, () => 'cima'),
          ])
      },
    })
    renderWithPlugins(Stacked)
    await nextTick()

    // Act
    await fireEvent.keyDown(window, { key: 'Escape' })

    // Assert
    expect(onTop).toHaveBeenCalledTimes(1)
    expect(onBottom).not.toHaveBeenCalled()
  })

  it('locks body scroll while open and unlocks on unmount', async () => {
    // Arrange
    document.body.style.overflow = ''
    const Host = defineComponent({
      props: { open: { type: Boolean, required: true } },
      setup(props) {
        return () => (props.open ? h(BaseSheet, { title: 'Scroll' }, () => 'corpo') : null)
      },
    })
    const view = renderWithPlugins(Host, { props: { open: true } })
    await nextTick()

    // Assert
    expect(document.body.style.overflow).toBe('hidden')

    // Act
    await view.rerender({ open: false })
    await nextTick()

    // Assert
    expect(document.body.style.overflow).toBe('')
  })

  it('has a close button with an accessible label', async () => {
    // Arrange & Act
    const { emitted } = renderWithPlugins(BaseSheet, { props: { title: 'Fechar rotulado' } })
    const closeBtn = screen.getByRole('button', { name: 'Fechar' })

    // Act
    await fireEvent.click(closeBtn)

    // Assert
    expect(closeBtn.getAttribute('aria-label')).toBe('Fechar')
    expect(emitted('close')).toHaveLength(1)
    expect(screen.getByRole('dialog').className).toContain('pb-[max(1.25rem,env(safe-area-inset-bottom))]')
  })
})
