import { useI18n } from 'vue-i18n'
import { formatBRL } from '@/utils/currency'

/** How the counted money compares with the expected balance: matches, over or short. */
export function useDifferenceText(): (inCents: number) => string {
  const { t } = useI18n()
  return (inCents) => {
    if (inCents === 0) return t('cashier.close.matches')
    return t(inCents > 0 ? 'cashier.close.over' : 'cashier.close.short', { amount: formatBRL(Math.abs(inCents)) })
  }
}
