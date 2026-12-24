import type { PublicStaff } from './booking.model'

/** The barber choice of the booking form: null = "Qualquer um disponível". */
export interface StaffSelection {
  staffId: number | null
  /** True when the choice was made by the form (a service done by one barber only), not by the client. */
  isAutomatic: boolean
}

/**
 * Next choice after the barbers who do the chosen services were loaded.
 * - one barber does them all: he is chosen, with no "Qualquer um" (a manual choice of him stays manual);
 * - several do them: an automatic choice goes back to "Qualquer um"; a manual one stays while he still does them;
 * - the chosen barber does not do them: "Qualquer um".
 */
export function resolveStaffSelection(current: StaffSelection, eligible: PublicStaff[], hasServices: boolean): StaffSelection {
  const stillEligible = current.staffId !== null && eligible.some((member) => member.id === current.staffId)
  const only = hasServices && eligible.length === 1 ? eligible[0] : undefined
  if (only) return stillEligible && !current.isAutomatic ? current : { staffId: only.id, isAutomatic: true }
  if (stillEligible && !current.isAutomatic) return current
  return { staffId: null, isAutomatic: false }
}

/** "Qualquer um" is offered unless a single barber does the chosen services. */
export function offersAnyStaff(eligible: PublicStaff[], hasServices: boolean): boolean {
  return !(hasServices && eligible.length === 1)
}
