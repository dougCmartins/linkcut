import { describe, expect, it } from 'vitest'
import { toRequest, type BookingRequestBody } from '../booking.api'
import { AppointmentStatus } from '@/types/appointmentStatus'

const body: BookingRequestBody = {
  id: 1,
  client_name: 'Lucas Andrade',
  client_whatsapp: '11988887777',
  service_id: 1,
  service_name: 'Corte',
  duration_minutes: 45,
  date: '2026-10-20',
  starts_at: '14:30',
  ends_at: '15:15',
  status: AppointmentStatus.Confirmed,
  client_distance_meters: null,
}

describe('toRequest', () => {
  it('maps is_fit_in and series_id to isFitIn and seriesId', () => {
    // Arrange & Act
    const request = toRequest({ ...body, is_fit_in: true, series_id: 9 })

    // Assert
    expect(request.isFitIn).toBe(true)
    expect(request.seriesId).toBe(9)
  })

  it('defaults to isFitIn false and seriesId null when the response has no such fields', () => {
    // Arrange & Act
    const request = toRequest(body)

    // Assert
    expect(request.isFitIn).toBe(false)
    expect(request.seriesId).toBeNull()
  })
})
