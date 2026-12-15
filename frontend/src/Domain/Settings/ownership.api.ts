import { http } from '@/http/client'

/** Account owner change (backend: Orchestrator/OwnershipTransfer). snake_case on the wire, camelCase in the SPA. */

export interface OwnershipPerson {
  userId: number
  name: string
}

export interface OwnershipTransfer {
  id: number
  status: string
  from: OwnershipPerson
  to: OwnershipPerson
  expiresAt: string
}

export interface OwnershipCandidate {
  userId: number
  name: string
  unitName: string
}

/** The owner sees `pending` and `candidates`; the target barber sees `incoming`. */
export interface OwnershipState {
  pending: OwnershipTransfer | null
  candidates: OwnershipCandidate[]
  incoming: OwnershipTransfer | null
}

interface PersonBody {
  user_id: number
  name: string
}

interface TransferBody {
  id: number
  status: string
  from_user: PersonBody
  to_user: PersonBody
  expires_at: string
}

interface StateBody {
  pending: TransferBody | null
  candidates: { user_id: number; name: string; unit_name: string }[]
  incoming: TransferBody | null
}

const BASE = '/organization/ownership-transfer'

function toPerson(body: PersonBody): OwnershipPerson {
  return { userId: body.user_id, name: body.name }
}

function toTransfer(body: TransferBody): OwnershipTransfer {
  return { id: body.id, status: body.status, from: toPerson(body.from_user), to: toPerson(body.to_user), expiresAt: body.expires_at }
}

export async function fetchOwnershipState(): Promise<OwnershipState> {
  const { data } = await http<StateBody>(BASE)
  return {
    pending: data.pending ? toTransfer(data.pending) : null,
    candidates: data.candidates.map((row) => ({ userId: row.user_id, name: row.name, unitName: row.unit_name })),
    incoming: data.incoming ? toTransfer(data.incoming) : null,
  }
}

export async function requestOwnershipTransfer(input: { toUserId: number; password: string }): Promise<void> {
  await http<TransferBody>(BASE, { method: 'POST', body: { to_user_id: input.toUserId, password: input.password } })
}

export async function cancelOwnershipTransfer(): Promise<void> {
  await http<TransferBody>(`${BASE}/cancel`, { method: 'POST' })
}

export async function acceptOwnershipTransfer(password: string): Promise<void> {
  await http<TransferBody>(`${BASE}/accept`, { method: 'POST', body: { password } })
}

export async function declineOwnershipTransfer(): Promise<void> {
  await http<TransferBody>(`${BASE}/decline`, { method: 'POST' })
}
