import { useState, type FormEvent } from 'react'
import { useAuth } from '../context/AuthContext'
import { api } from '../lib/api'

export function SettingsPage() {
  const { user, refreshUser } = useAuth()
  const [name, setName] = useState(user?.name ?? '')
  const [email, setEmail] = useState(user?.email ?? '')
  const [message, setMessage] = useState('')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  async function onSubmit(e: FormEvent) {
    e.preventDefault()
    setBusy(true)
    setMessage('')
    setError('')
    try {
      await api.put('/user', { name, email })
      await refreshUser()
      setMessage('Profile updated.')
    } catch {
      setError('Could not update profile.')
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="max-w-lg">
      <p className="text-xs tracking-[0.18em] text-sea uppercase">Settings</p>
      <h1 className="font-display mt-2 text-4xl">Profile</h1>
      <p className="mt-2 text-sm text-muted">
        Workspace: {user?.current_workspace?.name ?? '—'}
      </p>

      <form onSubmit={onSubmit} className="mt-8 space-y-4">
        <label className="block">
          <span className="text-xs tracking-wide text-muted uppercase">Name</span>
          <input
            required
            value={name}
            onChange={(e) => setName(e.target.value)}
            className="mt-1.5 w-full border border-line bg-transparent px-3 py-2.5 text-sm outline-none focus:border-sea dark:border-white/15"
          />
        </label>
        <label className="block">
          <span className="text-xs tracking-wide text-muted uppercase">Email</span>
          <input
            required
            type="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            className="mt-1.5 w-full border border-line bg-transparent px-3 py-2.5 text-sm outline-none focus:border-sea dark:border-white/15"
          />
        </label>
        {message && <p className="text-sm text-sea">{message}</p>}
        {error && <p className="text-sm text-brass">{error}</p>}
        <button
          type="submit"
          disabled={busy}
          className="bg-sea px-5 py-2.5 text-sm font-medium text-mist hover:bg-sea-bright disabled:opacity-60"
        >
          {busy ? 'Saving…' : 'Save changes'}
        </button>
      </form>
    </div>
  )
}
