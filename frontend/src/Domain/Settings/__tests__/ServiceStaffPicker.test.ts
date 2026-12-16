import { afterEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen, waitFor } from '@testing-library/vue'
import ServiceStaffPicker from '../ServiceStaffPicker.vue'
import type { ServiceStaffMember } from '../serviceStaff.api'
import { envelope, installFakeApi } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'

const RAFAEL: ServiceStaffMember = { staffId: 1, name: 'Rafael', serviceIds: [10, 11] }
const ANA: ServiceStaffMember = { staffId: 2, name: 'Ana', serviceIds: [11] }

function renderPicker(props: Partial<InstanceType<typeof ServiceStaffPicker>['$props']> = {}) {
  return renderWithPlugins(ServiceStaffPicker, {
    props: { serviceId: '10', staff: [RAFAEL, ANA], loading: false, loadFailed: false, ...props },
  })
}

const isOn = (name: string) => screen.getByRole('switch', { name }).getAttribute('aria-checked') === 'true'

afterEach(() => {
  vi.unstubAllGlobals()
  vi.unstubAllEnvs()
})

describe('ServiceStaffPicker', () => {
  it('shows one switch per active barber, on for those who do the service', () => {
    // Arrange / Act
    renderPicker()

    // Assert
    expect(screen.getByText('Quem faz este serviço')).toBeTruthy()
    expect(screen.getAllByRole('switch')).toHaveLength(2)
    expect(isOn('Rafael')).toBe(true)
    expect(isOn('Ana')).toBe(false)
  })

  it('a new service asks to save first', () => {
    // Arrange / Act
    renderPicker({ serviceId: 'new-123' })

    // Assert
    expect(screen.getByText('Salve a agenda para escolher os barbeiros')).toBeTruthy()
    expect(screen.queryAllByRole('switch')).toHaveLength(0)
  })

  it('a unit with one barber shows no block', () => {
    // Arrange / Act
    renderPicker({ staff: [RAFAEL] })

    // Assert
    expect(screen.queryByText('Quem faz este serviço')).toBeNull()
    expect(screen.queryAllByRole('switch')).toHaveLength(0)
  })

  it('saves the chosen barbers with its own request', async () => {
    // Arrange
    const fake = installFakeApi({
      'PUT /team/service-staff/:id': ({ body }) => ({ status: 200, body: { service_id: 10, staff_ids: body?.staff_ids } }),
    })
    const { emitted } = renderPicker()
    const save = screen.getByRole('button', { name: 'Salvar barbeiros' }) as HTMLButtonElement
    expect(save.disabled).toBe(true)

    // Act
    await fireEvent.click(screen.getByRole('switch', { name: 'Ana' }))
    expect(save.disabled).toBe(false)
    await fireEvent.click(save)

    // Assert
    await screen.findByText('Barbeiros salvos')
    const call = fake.calls.find((entry) => entry.method === 'PUT')
    expect(call?.path).toBe('/team/service-staff/10')
    expect(call?.body).toEqual({ staff_ids: [1, 2] })
    expect(emitted().saved).toEqual([[10, [1, 2]]])
  })

  it('at least one barber must stay on', async () => {
    // Arrange
    renderPicker()

    // Act
    await fireEvent.click(screen.getByRole('switch', { name: 'Rafael' }))

    // Assert
    expect((screen.getByRole('button', { name: 'Salvar barbeiros' }) as HTMLButtonElement).disabled).toBe(true)
    expect(screen.getByText('Ligue pelo menos um barbeiro')).toBeTruthy()
  })

  it('shows the error and keeps the choices', async () => {
    // Arrange
    installFakeApi({
      'PUT /team/service-staff/:id': () => envelope('VALIDATION_FAILED', 422, null, { staff_ids: ['last_service'] }),
    })
    renderPicker()
    await fireEvent.click(screen.getByRole('switch', { name: 'Ana' }))

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Salvar barbeiros' }))

    // Assert
    expect((await screen.findByRole('alert')).textContent).toContain('ficaria sem nenhum serviço')
    expect(isOn('Rafael')).toBe(true)
    expect(isOn('Ana')).toBe(true)
  })

  it('shows the generic error for another 422 on the barbers', async () => {
    // Arrange
    installFakeApi({
      'PUT /team/service-staff/:id': () => envelope('VALIDATION_FAILED', 422, null, { staff_ids: ['distinct'] }),
    })
    renderPicker()
    await fireEvent.click(screen.getByRole('switch', { name: 'Ana' }))

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Salvar barbeiros' }))

    // Assert
    const alert = await screen.findByRole('alert')
    expect(alert.textContent).not.toContain('ficaria sem nenhum serviço')
    expect(alert.textContent).toContain('Não foi possível continuar agora')
  })

  it('keeps the choices when the network fails', async () => {
    // Arrange
    installFakeApi({})
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('offline')))
    renderPicker()
    await fireEvent.click(screen.getByRole('switch', { name: 'Ana' }))

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Salvar barbeiros' }))

    // Assert
    await waitFor(() => expect(screen.getByRole('alert').textContent).toContain('Sem conexão'))
    expect(isOn('Ana')).toBe(true)
  })

  it('shows a loading state', () => {
    // Arrange / Act
    renderPicker({ loading: true, staff: [] })

    // Assert
    expect(screen.getByText('Carregando barbeiros…')).toBeTruthy()
    expect(screen.queryAllByRole('switch')).toHaveLength(0)
  })

  it('summarises who does the service', () => {
    // Arrange / Act
    const everyone = renderPicker({ serviceId: '11' })
    // Assert
    expect(screen.getByText('Todos os barbeiros')).toBeTruthy()
    everyone.unmount()

    // Arrange / Act
    const onlyOne = renderPicker({ serviceId: '10' })
    // Assert
    expect(screen.getByText('Só Rafael')).toBeTruthy()
    onlyOne.unmount()

    // Arrange / Act
    renderPicker({ serviceId: '11', staff: [RAFAEL, ANA, { staffId: 3, name: 'Caio', serviceIds: [] }] })
    // Assert
    expect(screen.getByText('Rafael e Ana')).toBeTruthy()
  })
})
