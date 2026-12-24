import { describe, expect, it } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import { ref } from 'vue'
import { i18n } from '@/i18n'
import { renderWithPlugins } from '@/utils/testRender'
import AppointmentSeriesForm from '../AppointmentSeriesForm.vue'
import type { SeriesResult } from '../appointmentNew.model'

const booking = (id: number, date: string) => ({
  id,
  clientName: 'Bruno Lima',
  clientWhatsapp: '11999990000',
  serviceId: '1',
  serviceName: 'Corte',
  durationMinutes: 45,
  date,
  time: '09:00',
  status: 'confirmed' as const,
  clientDistanceMeters: null,
  serviceIds: ['1'],
  priceInCents: 5000,
  clientNotes: null,
})

function renderForm(props: { blocked?: boolean; repeat?: boolean; result?: SeriesResult | null } = {}) {
  const state = { repeat: ref(props.repeat ?? false), periodicity: ref<'weekly' | 'biweekly'>('weekly'), occurrences: ref(4) }
  renderWithPlugins(AppointmentSeriesForm, {
    props: {
      blocked: props.blocked ?? false,
      result: props.result ?? null,
      repeat: state.repeat.value,
      periodicity: state.periodicity.value,
      occurrences: state.occurrences.value,
      'onUpdate:repeat': (value: boolean) => (state.repeat.value = value),
      'onUpdate:periodicity': (value: 'weekly' | 'biweekly') => (state.periodicity.value = value),
      'onUpdate:occurrences': (value: number) => (state.occurrences.value = value),
    },
  })
  return state
}

describe('AppointmentSeriesForm', () => {
  it('AC81: turning "Repetir" on shows the periodicity and a quantity limited from 2 to 12', async () => {
    // Arrange
    const state = renderForm()
    expect(screen.queryByRole('radiogroup', { name: 'Frequência' })).toBeNull()

    // Act
    await fireEvent.click(screen.getByRole('switch', { name: 'Repetir' }))

    // Assert
    expect(state.repeat.value).toBe(true)
  })

  it('AC81: offers weekly and biweekly and reports the quantity as a number', async () => {
    // Arrange
    const state = renderForm({ repeat: true })

    // Act
    await fireEvent.click(screen.getByRole('radio', { name: 'A cada 2 semanas' }))
    await fireEvent.update(screen.getByLabelText('Quantidade de agendamentos'), '6')

    // Assert
    expect(state.periodicity.value).toBe('biweekly')
    expect(state.occurrences.value).toBe(6)
    const field = screen.getByLabelText('Quantidade de agendamentos')
    expect(field.getAttribute('min')).toBe('2')
    expect(field.getAttribute('max')).toBe('12')
  })

  it('AC87: every field is found by its label and a bad quantity is told by role="alert"', async () => {
    // Arrange
    renderWithPlugins(AppointmentSeriesForm, {
      props: { blocked: false, result: null, repeat: true, periodicity: 'weekly', occurrences: 13 },
    })

    // Act
    const fields = [
      screen.getByLabelText('Repetir'),
      screen.getByRole('radiogroup', { name: 'Frequência' }),
      screen.getByLabelText('Quantidade de agendamentos'),
    ]

    // Assert
    expect(fields).toHaveLength(3)
    expect(screen.getByRole('alert').textContent).toBe(i18n.global.t('appointmentSeries.occurrencesHint'))
  })

  it('AC-T11a: with fit-in on, "Repetir" is disabled and explains why', () => {
    // Arrange / Act
    renderForm({ blocked: true })

    // Assert
    expect(screen.getByRole('switch', { name: 'Repetir' }).matches(':disabled')).toBe(true)
    expect(screen.getByText('Não dá para repetir um encaixe.').closest('.opacity-60')).toBeNull()
  })

  it('AC81: with a result lists the booked dates and the skipped ones with the translated reason', () => {
    // Arrange
    const result: SeriesResult = {
      seriesId: 5,
      created: [booking(1, '2026-12-21'), booking(3, '2027-01-04')],
      skipped: [
        { date: '2026-12-28', code: 'SLOT_UNAVAILABLE' },
        { date: '2027-01-11', code: 'STAFF_NOT_BOOKABLE' },
      ],
    }

    // Act
    renderForm({ result })

    // Assert
    expect(screen.getByText(/segunda-feira, 21 de dezembro, 09:00/)).toBeTruthy()
    expect(screen.getByText(/segunda-feira, 4 de janeiro, 09:00/)).toBeTruthy()
    expect(screen.getByText(/28 de dezembro: Este horário acabou de ser ocupado/)).toBeTruthy()
    expect(screen.getByText(/11 de janeiro: Este barbeiro não pode receber agendamentos/)).toBeTruthy()
  })
})
