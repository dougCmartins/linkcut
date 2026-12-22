import { describe, expect, it } from 'vitest'
import { addDays, capitalize, formatLongDate, formatWeekdayShort, fromIsoDate, nextDays, toIsoDate } from './date'

describe('nextDays', () => {
  it('returns consecutive days starting today at midnight', () => {
    // Arrange
    const from = new Date(2026, 9, 30, 15, 45)

    // Act
    const days = nextDays(3, from)

    // Assert
    expect(days.map(toIsoDate)).toEqual(['2026-10-30', '2026-10-31', '2026-11-01'])
    expect(days[0]?.getHours()).toBe(0)
  })
})

describe('toIsoDate / fromIsoDate', () => {
  it('round-trips a local date without timezone shift', () => {
    // Arrange
    const isoDate = '2026-01-05'

    // Act
    const result = toIsoDate(fromIsoDate(isoDate))

    // Assert
    expect(result).toBe(isoDate)
  })
})

describe('formatLongDate', () => {
  it('writes the weekday, day and month in Portuguese', () => {
    // Arrange
    const date = new Date(2026, 9, 18)

    // Act
    const label = capitalize(formatLongDate(date))

    // Assert
    expect(label).toBe('Domingo, 18 de outubro')
  })

  it('adds the year when asked', () => {
    // Arrange
    const date = new Date(2025, 0, 6)

    // Act
    const label = formatLongDate(date, { withYear: true })

    // Assert
    expect(label).toBe('segunda-feira, 6 de janeiro de 2025')
  })
})

describe('formatWeekdayShort', () => {
  it('formats the weekday in Portuguese without the trailing dot', () => {
    // Arrange
    const monday = new Date(2026, 9, 19)

    // Act
    const weekday = formatWeekdayShort(monday)

    // Assert
    expect(weekday).toBe('seg')
  })
})

describe('addDays', () => {
  it.each([
    ['2026-12-21', 1, '2026-12-22'],
    ['2026-12-21', -1, '2026-12-20'],
    ['2026-10-31', 1, '2026-11-01'],
    ['2026-03-01', -1, '2026-02-28'],
    ['2026-12-31', 1, '2027-01-01'],
    ['2027-01-01', -1, '2026-12-31'],
  ])('%s plus %i day(s) is %s', (from, days, expected) => {
    // Arrange / Act
    const result = addDays(from, days)

    // Assert
    expect(result).toBe(expected)
  })
})
