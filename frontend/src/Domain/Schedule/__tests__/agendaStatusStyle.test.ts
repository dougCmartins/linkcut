import { describe, expect, it } from 'vitest'
import { agendaStatusStyle } from '../agendaStatusStyle'
import { i18n } from '@/i18n'

const styles = Object.values(agendaStatusStyle)

describe('agendaStatusStyle', () => {
  it('gives each state its own classes', () => {
    // Arrange / Act
    const classes = styles.map((style) => style.classes)

    // Assert
    expect(new Set(classes).size).toBe(7)
  })

  it('tells pending from confirmed by a dashed accent border', () => {
    // Arrange / Act
    const { pending, confirmed } = agendaStatusStyle

    // Assert
    expect(pending.classes.split(' ')).toEqual(expect.arrayContaining(['border-dashed', 'border-accent']))
    expect(confirmed.classes.split(' ')).not.toContain('border-dashed')
  })

  it('keeps the muted text of a cancelled appointment on `surface`, where it reaches 4.5:1', () => {
    // Arrange / Act
    const classes = agendaStatusStyle.cancelled.classes.split(' ')

    // Assert
    expect(classes).toEqual(expect.arrayContaining(['bg-surface', 'text-muted', 'line-through']))
  })

  it('gives every state its own translated label', () => {
    // Arrange / Act
    const labels = styles.map((style) => i18n.global.t(style.labelKey))

    // Assert
    expect(styles.filter((style) => !i18n.global.te(style.labelKey))).toEqual([])
    expect(new Set(labels).size).toBe(7)
  })
})
