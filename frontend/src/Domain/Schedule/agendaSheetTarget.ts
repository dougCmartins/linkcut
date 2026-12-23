import type { AgendaBlock, AgendaColumn, AgendaGrid } from './agendaGrid.model'

/**
 * The agenda sheet on screen, as written in the URL (`?folha=`):
 * `bloquear.<staffId>.<HHmm>.<YYYY-MM-DD>` or `desbloquear.<staffId>.<blockId>`.
 * A free time carries its day, so that it is never blocked on another one.
 */
export type AgendaSheetTarget =
  | { mode: 'block'; staffId: number; time: string; date: string }
  | { mode: 'unblock'; staffId: number; blockId: number }

/** A target found in the loaded grid. */
export type AgendaSheet =
  | { mode: 'block'; column: AgendaColumn; time: string }
  | { mode: 'unblock'; column: AgendaColumn; block: AgendaBlock }

const BLOCK_VALUE = /^bloquear\.(\d+)\.([01]\d|2[0-3])([0-5]\d)\.(\d{4}-\d{2}-\d{2})$/
const UNBLOCK_VALUE = /^desbloquear\.(\d+)\.(\d+)$/

export function formatSheetTarget(target: AgendaSheetTarget): string {
  return target.mode === 'block'
    ? `bloquear.${target.staffId}.${target.time.replace(':', '')}.${target.date}`
    : `desbloquear.${target.staffId}.${target.blockId}`
}

export function parseSheetTarget(value: string): AgendaSheetTarget | null {
  const free = BLOCK_VALUE.exec(value)
  if (free) return { mode: 'block', staffId: Number(free[1]), time: `${free[2]}:${free[3]}`, date: free[4]! }
  const blocked = UNBLOCK_VALUE.exec(value)
  if (blocked) return { mode: 'unblock', staffId: Number(blocked[1]), blockId: Number(blocked[2]) }
  return null
}

/** Null when the value does not match the grid: unknown text or column, another day, no permission to block, block gone. */
export function resolveSheet(value: string, grid: AgendaGrid): AgendaSheet | null {
  const target = parseSheetTarget(value)
  if (!target) return null
  const column = grid.columns.find((item) => item.staffId === target.staffId)
  if (!column?.canBlock) return null
  if (target.mode === 'block') return target.date === grid.date ? { mode: 'block', column, time: target.time } : null
  const block = column.blocks.find((item) => item.id === target.blockId)
  return block ? { mode: 'unblock', column, block } : null
}
