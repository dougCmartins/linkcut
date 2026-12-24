import { describe, expect, it } from 'vitest'
import { i18n } from '@/i18n'
import { buildAppointmentMessage, buildCancellationMessage } from '../appointmentMessage'

const translate = (key: string, params: Record<string, string>) => i18n.global.t(key, params)

describe('buildAppointmentMessage', () => {
  it('greets the first name and tells the day, the time and the barbershop', () => {
    // Arrange
    const input = { clientName: 'Bruno Lima Souza', date: '2026-12-21', time: '09:30', barbershopName: 'Rafael Costa' }

    // Act
    const message = buildAppointmentMessage(translate, input)

    // Assert
    expect(message).toContain('Oi, Bruno!')
    expect(message).not.toContain('Lima')
    expect(message).toContain('segunda-feira, 21 de dezembro')
    expect(message).toContain('09:30')
    expect(message).toContain('Rafael Costa')
  })

  it('AC83: for a series lists every date and tells the time once', () => {
    // Arrange
    const input = {
      clientName: 'Bruno Lima',
      date: '2026-12-21',
      time: '09:30',
      barbershopName: 'Rafael Costa',
      seriesDates: ['2026-12-21', '2026-12-28'],
    }

    // Act
    const message = buildAppointmentMessage(translate, input)

    // Assert
    expect(message).toContain('Oi, Bruno!')
    expect(message).toContain('- segunda-feira, 21 de dezembro\n- segunda-feira, 28 de dezembro')
    expect(message).toContain('09:30')
    expect(message).toContain('Rafael Costa')
  })
})

describe('buildCancellationMessage', () => {
  it.each([
    ['Rafael Costa', 'na Rafael Costa, foi cancelado.'],
    ['', 'às 09:30, foi cancelado.'],
  ])('AC23b: tells the first name, the day and the time (barbershop "%s")', (barbershopName, ending) => {
    // Arrange
    const input = { clientName: 'Bruno Lima Souza', date: '2026-12-21', time: '09:30', barbershopName }

    // Act
    const message = buildCancellationMessage(translate, input)

    // Assert
    expect(message).toContain('Oi, Bruno!')
    expect(message).not.toContain('Lima')
    expect(message).toContain('segunda-feira, 21 de dezembro')
    expect(message).toContain('09:30')
    expect(message.endsWith(ending)).toBe(true)
  })
})
