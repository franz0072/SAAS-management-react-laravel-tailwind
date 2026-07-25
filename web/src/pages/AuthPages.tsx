import { useState, type FormEvent, type ReactNode } from 'react'
import { Link, Navigate, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'

export function LandingPage() {
  const { user } = useAuth()
  if (user) return <Navigate to="/app" replace />

  return (
    <div className="min-h-svh bg-ink text-mist">
      <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_70%_20%,rgba(31,111,99,0.35),transparent_50%),linear-gradient(180deg,#0a1628_0%,#071018_100%)]" />
      <div
        className="absolute inset-0 opacity-[0.12]"
        style={{
          backgroundImage:
            'linear-gradient(rgba(231,238,244,0.12) 1px, transparent 1px), linear-gradient(90deg, rgba(231,238,244,0.12) 1px, transparent 1px)',
          backgroundSize: '48px 48px',
        }}
      />

      <header className="relative z-10 mx-auto flex max-w-6xl items-center justify-between px-5 py-6 sm:px-8">
        <p className="font-display text-2xl tracking-tight">FlowBoard</p>
        <div className="flex gap-3">
          <Link to="/login" className="px-4 py-2 text-sm text-mist/80 hover:text-mist">
            Log in
          </Link>
          <Link to="/register" className="bg-sea px-4 py-2 text-sm font-medium text-mist hover:bg-sea-bright">
            Start free
          </Link>
        </div>
      </header>

      <main className="relative z-10 mx-auto flex min-h-[calc(100svh-5rem)] max-w-6xl flex-col justify-end px-5 pb-16 pt-20 sm:px-8 sm:pb-24">
        <p className="mb-4 text-sm font-medium tracking-[0.22em] text-sea-bright uppercase">
          Project management SaaS
        </p>
        <h1 className="font-display max-w-3xl text-[clamp(3rem,10vw,6.5rem)] leading-[0.95] tracking-tight">
          FlowBoard
        </h1>
        <p className="mt-6 max-w-xl text-lg text-mist/80">
          Multi-tenant workspaces, Kanban boards, and team roles — a Laravel + React SaaS built for
          clean delivery.
        </p>
        <div className="mt-10 flex flex-wrap gap-4">
          <Link to="/register" className="bg-sea px-6 py-3 text-sm font-semibold tracking-wide text-mist hover:bg-sea-bright">
            Create workspace
          </Link>
          <Link
            to="/login"
            className="border border-mist/30 px-6 py-3 text-sm font-semibold tracking-wide text-mist hover:border-mist"
          >
            View demo login
          </Link>
        </div>
      </main>
    </div>
  )
}

export function LoginPage() {
  const { login, user } = useAuth()
  const navigate = useNavigate()
  const [email, setEmail] = useState('demo@flowboard.test')
  const [password, setPassword] = useState('password')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  if (user) return <Navigate to="/app" replace />

  async function onSubmit(e: FormEvent) {
    e.preventDefault()
    setBusy(true)
    setError('')
    try {
      await login(email, password)
      navigate('/app')
    } catch {
      setError('Invalid credentials. Try demo@flowboard.test / password')
    } finally {
      setBusy(false)
    }
  }

  return (
    <AuthFrame title="Welcome back" subtitle="Log in to your FlowBoard workspace.">
      <form onSubmit={onSubmit} className="space-y-4">
        <Field label="Email" type="email" value={email} onChange={setEmail} />
        <Field label="Password" type="password" value={password} onChange={setPassword} />
        {error && <p className="text-sm text-brass">{error}</p>}
        <button
          type="submit"
          disabled={busy}
          className="w-full bg-sea py-3 text-sm font-semibold tracking-wide text-mist hover:bg-sea-bright disabled:opacity-60"
        >
          {busy ? 'Signing in…' : 'Sign in'}
        </button>
      </form>
      <p className="mt-6 text-sm text-muted">
        No account?{' '}
        <Link to="/register" className="text-sea">
          Register
        </Link>
      </p>
    </AuthFrame>
  )
}

export function RegisterPage() {
  const { register, user } = useAuth()
  const navigate = useNavigate()
  const [form, setForm] = useState({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    workspace_name: '',
  })
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  if (user) return <Navigate to="/app" replace />

  async function onSubmit(e: FormEvent) {
    e.preventDefault()
    setBusy(true)
    setError('')
    try {
      await register(form)
      navigate('/app')
    } catch {
      setError('Could not create account. Check your details and try again.')
    } finally {
      setBusy(false)
    }
  }

  return (
    <AuthFrame title="Create your workspace" subtitle="Register and start managing projects in minutes.">
      <form onSubmit={onSubmit} className="space-y-4">
        <Field label="Your name" value={form.name} onChange={(v) => setForm({ ...form, name: v })} />
        <Field
          label="Email"
          type="email"
          value={form.email}
          onChange={(v) => setForm({ ...form, email: v })}
        />
        <Field
          label="Workspace name"
          value={form.workspace_name}
          onChange={(v) => setForm({ ...form, workspace_name: v })}
        />
        <Field
          label="Password"
          type="password"
          value={form.password}
          onChange={(v) => setForm({ ...form, password: v })}
        />
        <Field
          label="Confirm password"
          type="password"
          value={form.password_confirmation}
          onChange={(v) => setForm({ ...form, password_confirmation: v })}
        />
        {error && <p className="text-sm text-brass">{error}</p>}
        <button
          type="submit"
          disabled={busy}
          className="w-full bg-sea py-3 text-sm font-semibold tracking-wide text-mist hover:bg-sea-bright disabled:opacity-60"
        >
          {busy ? 'Creating…' : 'Create account'}
        </button>
      </form>
      <p className="mt-6 text-sm text-muted">
        Already have an account?{' '}
        <Link to="/login" className="text-sea">
          Log in
        </Link>
      </p>
    </AuthFrame>
  )
}

function AuthFrame({
  title,
  subtitle,
  children,
}: {
  title: string
  subtitle: string
  children: ReactNode
}) {
  return (
    <div className="flex min-h-svh items-center justify-center bg-paper px-4 dark:bg-ink">
      <div className="w-full max-w-md border border-line bg-white p-8 dark:border-white/10 dark:bg-ink-soft">
        <Link to="/" className="font-display text-2xl text-ink dark:text-mist">
          FlowBoard
        </Link>
        <h1 className="mt-6 text-2xl font-semibold text-ink dark:text-mist">{title}</h1>
        <p className="mt-2 text-sm text-muted">{subtitle}</p>
        <div className="mt-8">{children}</div>
      </div>
    </div>
  )
}

function Field({
  label,
  value,
  onChange,
  type = 'text',
}: {
  label: string
  value: string
  onChange: (v: string) => void
  type?: string
}) {
  return (
    <label className="block">
      <span className="text-xs tracking-wide text-muted uppercase">{label}</span>
      <input
        type={type}
        required
        value={value}
        onChange={(e) => onChange(e.target.value)}
        className="mt-1.5 w-full border border-line bg-transparent px-3 py-2.5 text-sm outline-none focus:border-sea dark:border-white/15"
      />
    </label>
  )
}
