import { describe, expect, it } from 'vitest'
import { offersAnyStaff, resolveStaffSelection } from '../staffSelection'
import type { PublicStaff } from '../booking.model'

const RAFAEL: PublicStaff = { id: 1, name: 'Rafael', avatar: null }
const BRUNO: PublicStaff = { id: 2, name: 'Bruno', avatar: null }
const ANY = { staffId: null, isAutomatic: false }

describe('resolveStaffSelection', () => {
  it('chooses the only barber automatically', () => {
    expect(resolveStaffSelection(ANY, [RAFAEL], true)).toEqual({ staffId: 1, isAutomatic: true })
  })

  it('keeps a manual choice of the only barber manual', () => {
    const manual = { staffId: 1, isAutomatic: false }
    expect(resolveStaffSelection(manual, [RAFAEL], true)).toEqual(manual)
  })

  it('goes back to "any" when an automatic choice meets several barbers', () => {
    expect(resolveStaffSelection({ staffId: 1, isAutomatic: true }, [RAFAEL, BRUNO], true)).toEqual(ANY)
  })

  it('keeps a manual choice while the barber still does the services', () => {
    const manual = { staffId: 2, isAutomatic: false }
    expect(resolveStaffSelection(manual, [RAFAEL, BRUNO], true)).toEqual(manual)
  })

  it('a manual choice of a barber who does not do the service becomes the only barber who does, automatically', () => {
    expect(resolveStaffSelection({ staffId: 2, isAutomatic: false }, [RAFAEL], true)).toEqual({ staffId: 1, isAutomatic: true })
  })

  it('selects nobody before any service is chosen', () => {
    expect(resolveStaffSelection(ANY, [RAFAEL], false)).toEqual(ANY)
  })

  it('offers "any" except when one barber does the chosen services', () => {
    expect(offersAnyStaff([RAFAEL], true)).toBe(false)
    expect(offersAnyStaff([RAFAEL], false)).toBe(true)
    expect(offersAnyStaff([RAFAEL, BRUNO], true)).toBe(true)
  })
})
