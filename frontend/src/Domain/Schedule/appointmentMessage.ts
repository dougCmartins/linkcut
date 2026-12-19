import { formatLongDate, fromIsoDate } from '@/utils/date'

export interface AppointmentMessageInput {
  clientName: string
  /** "YYYY-MM-DD". */
  date: string
  /** "HH:mm". */
  time: string
  barbershopName: string
}

type Translate = (key: string, params: Record<string, string>) => string

/** The WhatsApp text that tells the client about the appointment the barber just made (first name, day and time). */
export function buildAppointmentMessage(translate: Translate, input: AppointmentMessageInput): string {
  return translate('appointmentNew.whatsappMessage', {
    client: input.clientName.trim().split(' ')[0] ?? '',
    day: formatLongDate(fromIsoDate(input.date)),
    time: input.time,
    barbershop: input.barbershopName,
  })
}
