import { describe, expect, it } from 'vitest'
import { installFakeApi, type FakeCall } from '@/utils/testFetch'
import { createTestSettings } from './fakeSettingsApi'
import { saveSection } from '../settings.api'

function installScheduleApi() {
  return installFakeApi({
    'PUT /settings/schedule': ({ body }: FakeCall) => ({ status: 200, body }),
  })
}

describe('settings api: service weekdays', () => {
  it('sends available_weekdays sorted', async () => {
    // Arrange
    const { calls } = installScheduleApi()
    const schedule = createTestSettings().schedule
    schedule.services[0]!.availableWeekdays = [5, 1, 3]

    // Act
    await saveSection('schedule', schedule)

    // Assert
    const services = (calls[0]?.body as { services: { available_weekdays: number[] | null }[] }).services
    expect(services[0]?.available_weekdays).toEqual([1, 3, 5])
  })

  it('sends null when no weekday is marked', async () => {
    // Arrange
    const { calls } = installScheduleApi()
    const schedule = createTestSettings().schedule
    schedule.services[0]!.availableWeekdays = []

    // Act
    await saveSection('schedule', schedule)

    // Assert
    const services = (calls[0]?.body as { services: { available_weekdays: number[] | null }[] }).services
    expect(services[0]?.available_weekdays).toBeNull()
    expect(services[1]?.available_weekdays).toBeNull()
  })

  it('reads available_weekdays back as availableWeekdays', async () => {
    // Arrange
    installFakeApi({
      'PUT /settings/schedule': ({ body }: FakeCall) => {
        const payload = body as { services: Record<string, unknown>[] }
        return { status: 200, body: { ...payload, services: payload.services.map((s, i) => ({ ...s, id: i + 1, available_weekdays: i === 0 ? [2, 4] : null })) } }
      },
    })

    // Act
    const saved = await saveSection('schedule', createTestSettings().schedule)

    // Assert
    expect(saved.services[0]?.availableWeekdays).toEqual([2, 4])
    expect(saved.services[1]?.availableWeekdays).toBeUndefined()
  })
})

describe('settings api: services off grid', () => {
  it('reads services_off_grid as servicesOffGrid and does not send it on save', async () => {
    // Arrange
    const api = installFakeApi({
      'PUT /settings/schedule': ({ body }: FakeCall) => ({ status: 200, body: { ...(body as object), services_off_grid: [2] } }),
    })
    const schedule = { ...createTestSettings().schedule, servicesOffGrid: [9] }

    // Act
    const saved = await saveSection('schedule', schedule)

    // Assert
    expect(saved.servicesOffGrid).toEqual([2])
    expect(JSON.stringify(api.calls[0]?.body)).not.toContain('off_grid')
  })
})
