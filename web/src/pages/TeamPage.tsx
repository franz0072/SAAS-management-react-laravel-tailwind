import { useEffect, useState, type FormEvent } from 'react'
import { api } from '../lib/api'
import type { User } from '../types'

type Invitation = {
  id: number
  email: string
  role: string
  token: string
  expires_at: string
}

export function TeamPage() {
  const [members, setMembers] = useState<User[]>([])
  const [invitations, setInvitations] = useState<Invitation[]>([])
  const [email, setEmail] = useState('')
  const [role, setRole] = useState('member')
  const [message, setMessage] = useState('')
  const [error, setError] = useState('')

  async function load() {
    const [membersRes, invitesRes] = await Promise.all([
      api.get('/workspace/members'),
      api.get('/workspace/invitations'),
    ])
    setMembers(membersRes.data.data)
    setInvitations(invitesRes.data.data)
  }

  useEffect(() => {
    load().catch(() => setError('Could not load team.'))
  }, [])

  async function invite(e: FormEvent) {
    e.preventDefault()
    setError('')
    setMessage('')
    try {
      const { data } = await api.post('/workspace/invitations', { email, role })
      setMessage(`Invite created. Token: ${data.data.token}`)
      setEmail('')
      await load()
    } catch {
      setError('Invite failed. You may need owner/admin role.')
    }
  }

  return (
    <div>
      <p className="text-xs tracking-[0.18em] text-sea uppercase">Team</p>
      <h1 className="font-display mt-2 text-4xl">Members & invites</h1>

      <form onSubmit={invite} className="mt-8 flex flex-wrap gap-2">
        <input
          required
          type="email"
          value={email}
          onChange={(e) => setEmail(e.target.value)}
          placeholder="colleague@company.com"
          className="min-w-[16rem] flex-1 border border-line bg-transparent px-3 py-2 text-sm outline-none focus:border-sea dark:border-white/15"
        />
        <select
          value={role}
          onChange={(e) => setRole(e.target.value)}
          className="border border-line bg-transparent px-3 py-2 text-sm dark:border-white/15 dark:bg-ink"
        >
          <option value="member">Member</option>
          <option value="admin">Admin</option>
        </select>
        <button type="submit" className="bg-sea px-4 py-2 text-sm font-medium text-mist hover:bg-sea-bright">
          Invite
        </button>
      </form>
      {message && <p className="mt-3 text-sm text-sea">{message}</p>}
      {error && <p className="mt-3 text-sm text-brass">{error}</p>}

      <div className="mt-10 grid gap-10 lg:grid-cols-2">
        <section>
          <h2 className="text-sm font-semibold tracking-wide uppercase">Members</h2>
          <ul className="mt-4 divide-y divide-line/70 dark:divide-white/10">
            {members.map((member) => (
              <li key={member.id} className="flex items-center justify-between py-3 text-sm">
                <div>
                  <p className="font-medium">{member.name}</p>
                  <p className="text-muted">{member.email}</p>
                </div>
                <span className="text-xs tracking-wide text-muted uppercase">{member.role}</span>
              </li>
            ))}
          </ul>
        </section>

        <section>
          <h2 className="text-sm font-semibold tracking-wide uppercase">Pending invites</h2>
          <ul className="mt-4 divide-y divide-line/70 dark:divide-white/10">
            {invitations.map((invite) => (
              <li key={invite.id} className="py-3 text-sm">
                <p className="font-medium">{invite.email}</p>
                <p className="mt-1 text-muted">
                  {invite.role} · expires {new Date(invite.expires_at).toLocaleDateString()}
                </p>
              </li>
            ))}
            {invitations.length === 0 && <li className="py-3 text-sm text-muted">No pending invites.</li>}
          </ul>
        </section>
      </div>
    </div>
  )
}
