import { describe, expect, it } from 'vitest'
import { screen } from '@testing-library/vue'
import { renderWithPlugins } from '@/utils/testRender'
import UpcomingAppointmentCard from '../UpcomingAppointmentCard.vue'
import type { BookingRequest } from '@/Domain/Schedule/booking.model'

const request: BookingRequest = {
  id: 1,
  clientName: 'Bruno Lima',
  clientWhatsapp: '11999990000',
  serviceId: '1',
  serviceName: 'Corte',
  durationMinutes: 45,
  date: '2026-12-28',
  time: '09:00',
  status: 'confirmed',
  clientDistanceMeters: null,
  serviceIds: ['1'],
  priceInCents: 5000,
  clientNotes: null,
}

describe('UpcomingAppointmentCard', () => {
  it.each([
    { isFitIn: true, badges: 1 },
    { isFitIn: false, badges: 0 },
  ])('shows "Encaixe" only on a fit-in ($isFitIn)', ({ isFitIn, badges }) => {
    // Arrange / Act
    renderWithPlugins(UpcomingAppointmentCard, { props: { request: { ...request, isFitIn }, priceInCents: 5000 } })

    // Assert
    expect(screen.queryAllByText('Encaixe')).toHaveLength(badges)
  })
})
