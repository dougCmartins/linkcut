/** What a barber sees of their own commission: nothing, only the final value, or everything with each discount. */
export type CommissionView = 'none' | 'final' | 'full'

export interface StaffPermissions {
  seePrices: boolean
  seeOwnCommission: boolean
  commissionView: CommissionView
  seeUnitAgenda: boolean
  manageOwnBlocks: boolean
}

export interface StaffMember {
  id: number
  tenantId: number
  userId: number | null
  name: string
  avatar: string | null
  active: boolean
  pendingInvite: boolean
  /** ISO moment the owner removed this barber (the "Removidos" tab); null while not removed. */
  removedAt: string | null
  permissions: StaffPermissions
}

export interface StaffInvitePreview {
  name: string
  email: string
  unitName: string
  expired: boolean
  accepted: boolean
}
