import { ApiError } from '@/http/apiError'
import { ApiErrorCode } from '@/types/apiErrorCode'

/** API error code → i18n key under `errors.api`. Anything unknown is "unexpected". */
const MESSAGE_KEYS: Partial<Record<string, string>> = {
  [ApiErrorCode.NetworkError]: 'network',
  [ApiErrorCode.TooManyRequests]: 'tooManyRequests',
  [ApiErrorCode.InvalidCredentials]: 'invalidCredentials',
  [ApiErrorCode.ChallengeExpired]: 'challengeExpired',
  [ApiErrorCode.ResendTooSoon]: 'resendTooSoon',
  [ApiErrorCode.SendLimitReached]: 'sendLimitReached',
  [ApiErrorCode.ChannelUnavailable]: 'channelUnavailable',
  [ApiErrorCode.InvalidCode]: 'invalidCode',
  [ApiErrorCode.GoogleCodeInvalid]: 'googleCodeInvalid',
  [ApiErrorCode.CodeExpired]: 'codeExpired',
  [ApiErrorCode.TooManyAttempts]: 'tooManyAttempts',
  [ApiErrorCode.InvalidRefreshToken]: 'sessionExpired',
  [ApiErrorCode.Unauthenticated]: 'sessionExpired',
  [ApiErrorCode.TenantInactive]: 'tenantInactive',
  [ApiErrorCode.ImageNotFound]: 'imageNotFound',
  [ApiErrorCode.InvalidImage]: 'invalidImage',
  [ApiErrorCode.ExpenseNotFound]: 'expenseNotFound',
  [ApiErrorCode.SlotUnavailable]: 'slotUnavailable',
  [ApiErrorCode.InvalidStatusTransition]: 'invalidStatusTransition',
  [ApiErrorCode.BookingRequestNotFound]: 'bookingRequestNotFound',
  [ApiErrorCode.BarbershopAddressMissing]: 'barbershopAddressMissing',
  [ApiErrorCode.SlugUnavailable]: 'slugUnavailable',
  [ApiErrorCode.EmailAlreadyRegistered]: 'emailAlreadyRegistered',
  [ApiErrorCode.CancellationTooLate]: 'cancellationTooLate',
  [ApiErrorCode.ReviewNotAllowed]: 'reviewNotAllowed',
  [ApiErrorCode.ReviewAlreadyExists]: 'reviewAlreadyExists',
  [ApiErrorCode.ReviewNotFeatured]: 'reviewNotFeatured',
  [ApiErrorCode.ReviewNotFound]: 'reviewNotFound',
  [ApiErrorCode.ProductNotFound]: 'productNotFound',
  [ApiErrorCode.ProductOrderInvalid]: 'productOrderInvalid',
  [ApiErrorCode.ProductsLimitReached]: 'productsLimitReached',
  [ApiErrorCode.TenantNotFound]: 'tenantNotFound',
  [ApiErrorCode.StaffHasUpcomingAppointments]: 'staffHasUpcomingAppointments',
  [ApiErrorCode.MoveDestinationInvalid]: 'moveDestinationInvalid',
  [ApiErrorCode.StaffNotMovable]: 'staffNotMovable',
  [ApiErrorCode.LoanEndInvalid]: 'loanEndInvalid',
  [ApiErrorCode.StaffMoveNotFound]: 'staffMoveNotFound',
  [ApiErrorCode.OwnerRequired]: 'ownerRequired',
  [ApiErrorCode.OwnerPermissionsLocked]: 'ownerPermissionsLocked',
  [ApiErrorCode.StaffInviteInvalid]: 'staffInviteInvalid',
  [ApiErrorCode.StaffNotFound]: 'staffNotFound',
  [ApiErrorCode.StaffInactive]: 'staffInactive',
  [ApiErrorCode.StaffActiveElsewhere]: 'staffActiveElsewhere',
  [ApiErrorCode.StaffForbidden]: 'staffForbidden',
  [ApiErrorCode.StaffServiceUnavailable]: 'staffServiceUnavailable',
  [ApiErrorCode.CannotDeactivateSelf]: 'cannotDeactivateSelf',
  [ApiErrorCode.BrandReportForbidden]: 'brandReportForbidden',
  [ApiErrorCode.CommissionForbidden]: 'commissionForbidden',
  [ApiErrorCode.CommissionNotFound]: 'commissionNotFound',
  [ApiErrorCode.CommissionPeriodClosed]: 'commissionPeriodClosed',
  [ApiErrorCode.OwnershipTransferInvalidTarget]: 'ownershipTransferInvalidTarget',
  [ApiErrorCode.OwnershipTransferPending]: 'ownershipTransferPending',
  [ApiErrorCode.OwnershipTransferNotFound]: 'ownershipTransferNotFound',
  [ApiErrorCode.OwnershipTransferExpired]: 'ownershipTransferExpired',
  [ApiErrorCode.DateInThePast]: 'dateInThePast',
  [ApiErrorCode.FitInNotAllowed]: 'fitInNotAllowed',
  [ApiErrorCode.BookingForbidden]: 'bookingForbidden',
  [ApiErrorCode.ServiceNotFound]: 'serviceNotFound',
  [ApiErrorCode.SeriesNotFound]: 'seriesNotFound',
  [ApiErrorCode.HourOverrideOverlap]: 'hourOverrideOverlap',
  [ApiErrorCode.StaffNotBookable]: 'staffNotBookable',
  [ApiErrorCode.CashSessionNotFound]: 'cashSessionNotFound',
  [ApiErrorCode.CashSessionAlreadyOpen]: 'cashSessionAlreadyOpen',
  [ApiErrorCode.CashSessionNotOpen]: 'cashSessionNotOpen',
  [ApiErrorCode.CashSessionClosed]: 'cashSessionClosed',
  [ApiErrorCode.CashMovementNotFound]: 'cashMovementNotFound',
  [ApiErrorCode.TabNotFound]: 'tabNotFound',
  [ApiErrorCode.TabClosed]: 'tabClosed',
  [ApiErrorCode.TabEmpty]: 'tabEmpty',
  [ApiErrorCode.TabItemNotFound]: 'tabItemNotFound',
  [ApiErrorCode.TabPaymentNotFound]: 'tabPaymentNotFound',
  [ApiErrorCode.InvalidDiscount]: 'invalidDiscount',
}

export const UNEXPECTED_ERROR_KEY = 'unexpected'

/** Shared reading of the API error envelope (never parse it inside a component). */
export function useApiErrors() {
  function errorCode(caught: unknown): string {
    return caught instanceof ApiError ? caught.code : ApiErrorCode.NetworkError
  }

  function messageKey(caught: unknown): string {
    return caught instanceof ApiError ? codeMessageKey(caught.code) : UNEXPECTED_ERROR_KEY
  }

  /** Same map for a code that came in a success body (e.g. the reason of a skipped occurrence of a series). */
  function codeMessageKey(code: string): string {
    return MESSAGE_KEYS[code] || UNEXPECTED_ERROR_KEY
  }

  function hasErrorCode(caught: unknown, code: ApiErrorCode): boolean {
    return caught instanceof ApiError && caught.code === code
  }

  /** attempts_left of an INVALID_CODE error, or null. */
  function attemptsLeft(caught: unknown): number | null {
    const value = caught instanceof ApiError ? caught.data?.attempts_left : null
    return typeof value === 'number' ? value : null
  }

  /** business_date ("YYYY-MM-DD") of a CASH_SESSION_CLOSED error, or null. */
  function businessDate(caught: unknown): string | null {
    const value = caught instanceof ApiError ? caught.data?.business_date : null
    return typeof value === 'string' ? value : null
  }

  /** A VALIDATION_FAILED error names this field (e.g. a wrong current password). */
  function hasFieldError(caught: unknown, field: string): boolean {
    const errors = caught instanceof ApiError ? caught.envelope?.errors : null
    return Boolean(errors && !Array.isArray(errors) && errors[field]?.length)
  }

  function requestId(caught: unknown): string | null {
    return caught instanceof ApiError ? caught.requestId : null
  }

  return { errorCode, messageKey, codeMessageKey, hasErrorCode, hasFieldError, attemptsLeft, businessDate, requestId }
}
