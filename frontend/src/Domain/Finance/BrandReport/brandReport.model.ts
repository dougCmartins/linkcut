export interface BrandTotals {
  revenueInCents: number
  count: number
  averageTicketInCents: number
  commissionInCents: number
}

export interface BrandUnitReport {
  unitId: number
  name: string
  slug: string
  isMain: boolean
  totals: BrandTotals
}

/** One person's commission in the period, split by unit (a barber who moved has earnings in more than one). */
export interface BrandPersonReport {
  userId: number | null
  name: string
  commissionInCents: number
  units: { unitId: number; name: string; commissionInCents: number }[]
}

export interface BrandReport {
  from: string
  to: string
  total: BrandTotals
  units: BrandUnitReport[]
  people: BrandPersonReport[]
}

export interface BrandRange {
  from: string
  to: string
}
