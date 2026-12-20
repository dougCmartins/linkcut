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
