import { formatLongDate, fromIsoDate } from '@/utils/date'

export interface AppointmentMessageInput {
  clientName: string
  /** "YYYY-MM-DD". */
  date: string
  /** "HH:mm". */
  time: string
  barbershopName: string
  /** Every date of a series ("YYYY-MM-DD"); when present the message lists them instead of one day. */
  seriesDates?: string[]
}

type Translate = (key: string, params: Record<string, string>) => string

/** The WhatsApp text that tells the client about the appointment the barber just made (first name, day and time). */
export function buildAppointmentMessage(translate: Translate, input: AppointmentMessageInput): string {
  if (input.seriesDates && input.seriesDates.length > 0) {
    return translate('appointmentSeries.whatsappMessage', {
      client: input.clientName.trim().split(' ')[0] ?? '',
      time: input.time,
      barbershop: input.barbershopName,
      dates: input.seriesDates.map((date) => `- ${formatLongDate(fromIsoDate(date))}`).join('\n'),
    })
  }
  return translate('appointmentNew.whatsappMessage', {
    client: input.clientName.trim().split(' ')[0] ?? '',
    day: formatLongDate(fromIsoDate(input.date)),
    time: input.time,
    barbershop: input.barbershopName,
  })
}

export type CancellationMessageInput = Pick<AppointmentMessageInput, 'clientName' | 'date' | 'time' | 'barbershopName'>

/** The WhatsApp text that tells the client the barbershop cancelled (first name, day and time). */
export function buildCancellationMessage(translate: Translate, input: CancellationMessageInput): string {
  return translate(input.barbershopName ? 'agendaGrid.cancelMessageAt' : 'agendaGrid.cancelMessage', {
    client: input.clientName.trim().split(' ')[0] ?? '',
    day: formatLongDate(fromIsoDate(input.date)),
    time: input.time,
    barbershop: input.barbershopName,
  })
}

export type SeriesCancellationMessageInput = Pick<AppointmentMessageInput, 'clientName' | 'time' | 'barbershopName'> & {
  /** "YYYY-MM-DD". Without it, every upcoming time was cancelled. */
  fromDate?: string
  toDate?: string
  cancelled: number
  /** Above zero, some occurrences still hold their time and the answer does not say which. */
  kept: number
}

/** The WhatsApp text that tells the client the barbershop cancelled a series. It only claims all of it when nothing was kept. */
export function buildSeriesCancellationMessage(translate: Translate, input: SeriesCancellationMessageInput): string {
  const day = (date?: string) => (date ? formatLongDate(fromIsoDate(date)) : '')
  const whole = input.toDate ? 'seriesCancelMessageBetween' : input.fromDate ? 'seriesCancelMessageFrom' : 'seriesCancelMessage'
  const key = input.kept > 0 ? 'seriesCancelMessageSome' : whole
  return translate(`agendaGrid.${key}`, {
    client: input.clientName.trim().split(' ')[0] ?? '',
    time: input.time,
    place: input.barbershopName ? translate('agendaGrid.seriesCancelPlace', { barbershop: input.barbershopName }) : '',
    from: day(input.fromDate),
    to: day(input.toDate),
    count: String(input.cancelled),
  })
}
