import { afterEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import BookingModal from '../BookingModal.vue'
import { SLUG, installFakeScheduleApi, requestRow } from './fakeScheduleApi'
import type { PublicStaff } from '../booking.model'
import { usePublicPageStore } from '@/Domain/Settings/publicPage.store'
import { createTestSettings } from '@/Domain/Settings/__tests__/fakeSettingsApi'
import { envelope, type FakeCall } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'

const RAFAEL: PublicStaff = { id: 1, name: 'Rafael', avatar: null }
const BRUNO: PublicStaff = { id: 2, name: 'Bruno', avatar: null }
/** Bruno does not do "Barba" (service 2). */
const DOES_BARBA = [RAFAEL]

/** The modal of SLUG with these active barbers; the booking API answers who attends (Bruno for "any"). */
function renderModal(
  staff: PublicStaff[],
  options: {
    takenFor?: number
    /** Barbers of the chosen services (default: Bruno does not do "Barba"). */
    staffFor?: (serviceIds: string[]) => PublicStaff[]
    failStaff?: boolean
    /** The staff list fails for these chosen services. */
    failStaffWhen?: (serviceIds: string[]) => boolean
    /** The booking is refused with 409 STAFF_SERVICE_UNAVAILABLE. */
    refuseStaff?: boolean
    extraServices?: { id: string; name: string; durationMinutes: number; priceInCents: number; costInCents: number }[]
  } = {},
) {
  const fake = installFakeScheduleApi({}, {
    [`GET /public/${SLUG}/staff`]: ({ query }: FakeCall) => {
      const ids = query.getAll('service_ids[]')
      if ((options.failStaff && ids.length > 0) || options.failStaffWhen?.(ids)) return { status: 500, body: { message: 'Server error' } }
      if (options.staffFor) return { status: 200, body: options.staffFor(ids) }
      return { status: 200, body: ids.includes('2') ? DOES_BARBA : staff }
    },
    [`POST /public/${SLUG}/booking-requests`]: ({ body }: FakeCall) => {
      const staffId = body?.staff_id as number | undefined
      if (options.refuseStaff) return envelope('STAFF_SERVICE_UNAVAILABLE', 409)
      if (options.takenFor !== undefined && staffId === options.takenFor) return envelope('SLOT_UNAVAILABLE', 409)
      const row = requestRow({ id: 900, date: String(body?.date), starts_at: String(body?.time) })
      const name = staff.find((member) => member.id === staffId)?.name ?? BRUNO.name
      return {
        status: 201,
        body: { id: row.id, service_name: row.service_name, date: row.date, time: row.starts_at, status: 'pending', staff_name: name },
      }
    },
  })
  const rendered = renderWithPlugins(BookingModal, {}, () => {
    const settings = createTestSettings()
    const store = usePublicPageStore()
    store.slug = SLUG
    store.bookingOptions = { ...settings.schedule, services: [...settings.schedule.services, ...(options.extraServices ?? [])] }
    store.staff = staff
    store.page = {
      profile: { ...settings.profile, avatarUrl: '', backgroundUrl: '' },
      portfolio: { coverUrl: '', quote: '', story: '', highlights: [], photos: [] },
      theme: settings.theme,
      rating: { average: null, count: 0 },
      featuredReviews: [],
    }
  })
  return { ...rendered, ...fake }
}

const dayButtons = () => screen.getAllByRole('radio').filter((element) => element.getAttribute('aria-label'))
const loadedDays = () =>
  vi.waitFor(() => {
    const days = dayButtons()
    expect(days).toHaveLength(7)
    return days
  })

async function chooseCorteTomorrowAt11(): Promise<void> {
  await fireEvent.click(screen.getByRole('checkbox', { name: /^Corte(?! infantil)/ }))
  await fireEvent.click((await loadedDays())[1]!)
  await fireEvent.click(await screen.findByRole('radio', { name: '11:00' }))
}

async function fillContact(): Promise<void> {
  await fireEvent.update(screen.getByLabelText('Nome'), 'João Silva')
  await fireEvent.update(screen.getByLabelText('WhatsApp'), '(11) 91234-5678')
  await fireEvent.update(screen.getByLabelText('E-mail'), 'joao@example.com')
}

const send = () => fireEvent.click(screen.getByRole('button', { name: 'Solicitar Agendamento' }))
const sendWithoutLocation = async () => {
  await send()
  const without = screen.queryByRole('button', { name: 'Enviar sem localização' })
  if (without) await fireEvent.click(without)
}

describe('BookingModal: choosing the barber', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('a unit with one barber shows no picker and never asks for the staff', async () => {
    // Arrange & Act
    const { calls } = renderModal([RAFAEL])
    await fireEvent.click(screen.getByRole('checkbox', { name: /^Corte(?! infantil)/ }))
    await loadedDays()

    // Assert
    expect(screen.queryByText('Escolha o barbeiro')).toBeNull()
    expect(calls.some((call) => call.path.includes('/staff'))).toBe(false)
  })

  it('a unit with one barber shows who attends, with the photo', async () => {
    // Arrange & Act
    const { container } = renderModal([{ ...RAFAEL, avatar: '/storage/rafael.webp' }])

    // Assert
    expect(screen.getByText('Seu barbeiro')).toBeTruthy()
    expect(screen.getByText('Rafael')).toBeTruthy()
    expect(container.ownerDocument.querySelector('img[src="/storage/rafael.webp"]')).not.toBeNull()
  })

  it('a WhatsApp with the +55 country code (browser autofill) can book', async () => {
    // Arrange
    const { calls } = renderModal([RAFAEL])
    await chooseCorteTomorrowAt11()
    await fillContact()
    await fireEvent.update(screen.getByLabelText('WhatsApp'), '+5514998067008')

    // Act
    await sendWithoutLocation()

    // Assert
    await vi.waitFor(() => expect(calls.at(-1)?.body).toMatchObject({ client_whatsapp: '5514998067008' }))
  })

  it('a unit with two barbers shows the picker with "Qualquer um disponível" chosen', async () => {
    // Arrange & Act
    renderModal([RAFAEL, BRUNO])

    // Assert
    expect(screen.getByText('Escolha o barbeiro')).toBeTruthy()
    expect(screen.getByRole('radio', { name: 'Qualquer um disponível' }).getAttribute('aria-checked')).toBe('true')
    expect(screen.getByRole('radio', { name: /Bruno/ }).getAttribute('aria-checked')).toBe('false')
  })

  it('a chosen barber goes in the free times and in the booking, and the confirmation names them', async () => {
    // Arrange
    const { calls } = renderModal([RAFAEL, BRUNO])
    await chooseCorteTomorrowAt11()

    // Act
    await fireEvent.click(await screen.findByRole('radio', { name: /Rafael/ }))
    await vi.waitFor(() => expect(calls.some((call) => call.path.includes('staff_id=1'))).toBe(true))
    await fireEvent.click(await screen.findByRole('radio', { name: '11:00' }))
    await fillContact()
    await sendWithoutLocation()

    // Assert
    await screen.findByText(/com Rafael/)
    const availability = calls.filter((call) => call.path.startsWith(`/public/${SLUG}/availability`)).at(-1)
    expect(availability?.query.get('staff_id')).toBe('1')
    expect(calls.at(-1)?.body).toMatchObject({ staff_id: 1 })
  })

  it('"Qualquer um" sends no barber and still shows who will attend', async () => {
    // Arrange
    const { calls } = renderModal([RAFAEL, BRUNO])
    await chooseCorteTomorrowAt11()
    await fillContact()

    // Act
    await sendWithoutLocation()

    // Assert
    await screen.findByText(/com Bruno/)
    expect(calls.filter((call) => call.path.includes('/availability')).every((call) => !call.query.has('staff_id'))).toBe(true)
    expect(calls.at(-1)?.body).not.toHaveProperty('staff_id')
  })

  it('a barber who does not do a newly chosen service goes back to "Qualquer um"', async () => {
    // Arrange: "Barba" is done by Rafael and Carlos (2+ barbers, not Bruno).
    const CARLOS: PublicStaff = { id: 3, name: 'Carlos', avatar: null }
    renderModal([RAFAEL, BRUNO, CARLOS], { staffFor: (ids) => (ids.includes('2') ? [RAFAEL, CARLOS] : [RAFAEL, BRUNO, CARLOS]) })
    await fireEvent.click(screen.getByRole('radio', { name: /Bruno/ }))

    // Act
    await fireEvent.click(screen.getByRole('checkbox', { name: /^Barba/ }))

    // Assert
    const any = await screen.findByRole('radio', { name: 'Qualquer um disponível' })
    expect(any.getAttribute('aria-checked')).toBe('true')
    expect(screen.queryByRole('radio', { name: /Bruno/ })).toBeNull()
  })

  it('SLOT_UNAVAILABLE for the chosen barber says so and loads their free times again', async () => {
    // Arrange
    const { calls } = renderModal([RAFAEL, BRUNO], { takenFor: 2 })
    await chooseCorteTomorrowAt11()
    await fireEvent.click(screen.getByRole('radio', { name: /Bruno/ }))
    await fireEvent.click(await screen.findByRole('radio', { name: '11:00' }))
    await fillContact()
    const before = calls.length

    // Act
    await sendWithoutLocation()

    // Assert
    expect(await screen.findByRole('alert')).toBeTruthy()
    await vi.waitFor(() =>
      expect(calls.slice(before).some((call) => call.path.includes('/availability') && call.query.get('staff_id') === '2')).toBe(true),
    )
  })

  describe('services done by one barber', () => {
    const VIP = { id: '3', name: 'Corte VIP', durationMinutes: 60, priceInCents: 8000, costInCents: 0 }
    const OTHERS = { extraServices: [VIP] }
    /** "Corte VIP" (3) is done by Rafael only; everything else by both. */
    const staffFor = (ids: string[]) => (ids.includes('3') ? [RAFAEL] : [RAFAEL, BRUNO])
    const any = () => screen.queryByRole('radio', { name: 'Qualquer um disponível' })
    /** The picker finished loading with Rafael alone (placeholders are not radios). */
    const onlyRafael = () =>
      vi.waitFor(() => {
        expect(screen.getByRole('radio', { name: /Rafael/ }).getAttribute('aria-checked')).toBe('true')
        expect(any()).toBeNull()
      })
    const chooseVip = () => fireEvent.click(screen.getByRole('checkbox', { name: /^Corte VIP/ }))

    it('a service with one barber goes straight to him', async () => {
      // Arrange
      const { calls } = renderModal([RAFAEL, BRUNO], { ...OTHERS, staffFor })

      // Act
      await chooseVip()

      // Assert
      await onlyRafael()
      expect(screen.queryByRole('radio', { name: /Bruno/ })).toBeNull()
      await vi.waitFor(() =>
        expect(calls.filter((call) => call.path.startsWith(`/public/${SLUG}/availability`)).at(-1)?.query.get('staff_id')).toBe('1'),
      )
      await fireEvent.click((await loadedDays())[1]!)
      await fireEvent.click(await screen.findByRole('radio', { name: '11:00' }))
      await fillContact()
      await sendWithoutLocation()
      await screen.findByText(/com Rafael/)
      expect(calls.at(-1)?.body).toMatchObject({ staff_id: 1 })
    })

    it('a service with several barbers keeps "Qualquer um"', async () => {
      // Arrange
      const { calls } = renderModal([RAFAEL, BRUNO], { ...OTHERS, staffFor })

      // Act
      await fireEvent.click(screen.getByRole('checkbox', { name: /^Corte(?! infantil| VIP)/ }))
      await loadedDays()

      // Assert
      expect(any()?.getAttribute('aria-checked')).toBe('true')
      expect(screen.getByRole('radio', { name: /Bruno/ })).toBeTruthy()
      await fireEvent.click((await loadedDays())[1]!)
      await fireEvent.click(await screen.findByRole('radio', { name: '11:00' }))
      await fillContact()
      await sendWithoutLocation()
      await screen.findByText(/com Bruno/)
      expect(calls.at(-1)?.body).not.toHaveProperty('staff_id')
    })

    it('automatic choice goes back to "any" when the exclusive service is removed', async () => {
      // Arrange
      renderModal([RAFAEL, BRUNO], { ...OTHERS, staffFor })
      await chooseVip()
      await onlyRafael()

      // Act
      await chooseVip()

      // Assert
      await vi.waitFor(() => expect(any()?.getAttribute('aria-checked')).toBe('true'))
      expect(screen.getByRole('radio', { name: /Rafael/ }).getAttribute('aria-checked')).toBe('false')
    })

    it('a manual choice stays', async () => {
      // Arrange
      renderModal([RAFAEL, BRUNO], { ...OTHERS, staffFor })
      await fireEvent.click(screen.getByRole('radio', { name: /Rafael/ }))
      await chooseVip()
      await onlyRafael()

      // Act
      await chooseVip()

      // Assert
      await vi.waitFor(() => expect(any()).not.toBeNull())
      expect(screen.getByRole('radio', { name: /Rafael/ }).getAttribute('aria-checked')).toBe('true')
    })

    it('a failed staff list selects nobody', async () => {
      // Arrange
      renderModal([RAFAEL, BRUNO], { ...OTHERS, staffFor, failStaff: true })

      // Act
      await chooseVip()
      await loadedDays()

      // Assert
      await vi.waitFor(() => expect(any()?.getAttribute('aria-checked')).toBe('true'))
      expect(screen.getByRole('radio', { name: /Rafael/ }).getAttribute('aria-checked')).toBe('false')
      expect(screen.getByRole('radio', { name: /Bruno/ }).getAttribute('aria-checked')).toBe('false')
    })

    it("the price shown is the service's and the picker shows none", async () => {
      // Arrange
      renderModal([RAFAEL, BRUNO], { ...OTHERS, staffFor })

      // Act
      await chooseVip()
      await onlyRafael()

      // Assert
      const card = screen.getByRole('checkbox', { name: /^Corte VIP/ })
      expect(card.textContent).toMatch(/R\$\s?80,00/)
      await fireEvent.click(screen.getByRole('checkbox', { name: /^Barba/ }))
      expect((await screen.findByRole('status')).textContent).toMatch(/R\$\s?120,00/)
      expect((await screen.findByRole('radio', { name: /Rafael/ })).textContent).not.toMatch(/R\$/)
    })

    it('a failed staff list after an automatic choice goes back to "any"', async () => {
      // Arrange
      renderModal([RAFAEL, BRUNO], { ...OTHERS, staffFor, failStaffWhen: (ids) => ids.length > 1 })
      await chooseVip()
      await onlyRafael()

      // Act
      await fireEvent.click(screen.getByRole('checkbox', { name: /^Barba/ }))

      // Assert
      await vi.waitFor(() => expect(any()?.getAttribute('aria-checked')).toBe('true'))
      expect(screen.getByRole('radio', { name: /Rafael/ }).getAttribute('aria-checked')).toBe('false')
    })

    it('a failed staff list keeps a manual choice', async () => {
      // Arrange
      renderModal([RAFAEL, BRUNO], { ...OTHERS, staffFor, failStaffWhen: (ids) => ids.length > 0 })
      await fireEvent.click(screen.getByRole('radio', { name: /Rafael/ }))

      // Act
      await chooseVip()
      await vi.waitFor(() => expect(any()).not.toBeNull())

      // Assert
      expect(screen.getByRole('radio', { name: /Rafael/ }).getAttribute('aria-checked')).toBe('true')
    })

    it('an older free-times answer does not overwrite the newer one', async () => {
      // Arrange: the answer for Rafael is slow and empty; "any" is asked after it and answers first.
      renderModal([RAFAEL, BRUNO], OTHERS)
      const real = globalThis.fetch
      vi.stubGlobal('fetch', async (url: string, init?: RequestInit) => {
        const response = await real(url, init)
        if (!url.includes('/availability') || !url.includes('staff_id=1')) return response
        await new Promise((resolve) => setTimeout(resolve, 80))
        const body = (await response.json()) as { days: { date: string; times: string[] }[] }
        return new Response(JSON.stringify({ ...body, days: body.days.map((day) => ({ ...day, times: [] })) }), {
          status: 200,
          headers: { 'Content-Type': 'application/json' },
        })
      })
      await fireEvent.click(screen.getByRole('checkbox', { name: /^Corte(?! infantil| VIP)/ }))
      await loadedDays()

      // Act
      await fireEvent.click(screen.getByRole('radio', { name: /Rafael/ }))
      await fireEvent.click(screen.getByRole('radio', { name: 'Qualquer um disponível' }))
      await new Promise((resolve) => setTimeout(resolve, 150))
      await fireEvent.click((await loadedDays())[1]!)

      // Assert
      expect(await screen.findByRole('radio', { name: '11:00' })).toBeTruthy()
    })

    it('shows the error and reloads the barbers when the barber stopped doing the service', async () => {
      // Arrange
      let rafaelDoesVip = true
      const { calls } = renderModal([RAFAEL, BRUNO], {
        ...OTHERS,
        staffFor: (ids) => (ids.includes('3') && !rafaelDoesVip ? [BRUNO, RAFAEL] : staffFor(ids)),
        refuseStaff: true,
      })
      await chooseVip()
      await onlyRafael()
      await fireEvent.click((await loadedDays())[1]!)
      await fireEvent.click(await screen.findByRole('radio', { name: '11:00' }))
      await fillContact()
      const before = calls.filter((call) => call.path.includes('/staff')).length
      rafaelDoesVip = false

      // Act
      await sendWithoutLocation()

      // Assert
      expect((await screen.findByRole('alert')).textContent).toContain('Este barbeiro não faz um dos serviços')
      await vi.waitFor(() => expect(calls.filter((call) => call.path.includes('/staff')).length).toBeGreaterThan(before))
      await vi.waitFor(() => expect(any()?.getAttribute('aria-checked')).toBe('true'))
    })
  })
})
