import { http } from '@/http/client'

/** Who does each service of the unit (owner only; snake_case on the wire). */

export interface ServiceStaffMember {
  staffId: number
  name: string
  serviceIds: number[]
}

interface ServiceStaffBody {
  staff_id: number
  name: string
  service_ids: number[]
}

interface SavedServiceStaffBody {
  service_id: number
  staff_ids: number[]
}

/** Active barbers of the unit with the services each one does. */
export async function fetchServiceStaff(): Promise<ServiceStaffMember[]> {
  const { data } = await http<ServiceStaffBody[]>('/team/service-staff')
  return data.map((row) => ({ staffId: row.staff_id, name: row.name, serviceIds: row.service_ids }))
}

/** Sets the barbers who do a service; answers the saved staff ids. */
export async function saveServiceStaff(serviceId: number, staffIds: number[]): Promise<number[]> {
  const { data } = await http<SavedServiceStaffBody>(`/team/service-staff/${serviceId}`, {
    method: 'PUT',
    body: { staff_ids: staffIds },
  })
  return data.staff_ids
}
