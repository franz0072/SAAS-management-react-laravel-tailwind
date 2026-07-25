import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../lib/api'
import type { DashboardData } from '../types'
import { STATUS_LABELS } from '../types'

export function DashboardPage() {
  const [data, setData] = useState<DashboardData | null>(null)
  const [error, setError] = useState('')

  useEffect(() => {
    api
      .get('/dashboard')
      .then((res) => setData(res.data))
      .catch(() => setError('Could not load dashboard.'))
  }, [])

  if (error) return <p className="text-brass">{error}</p>
  if (!data) return <p className="text-muted">Loading dashboard…</p>

  const tiles = [
    { label: 'Projects', value: data.stats.projects },
    { label: 'Tasks', value: data.stats.tasks },
    { label: 'Pending', value: data.stats.pending_tasks },
    { label: 'Completed', value: data.stats.completed_tasks },
    { label: 'Members', value: data.stats.members },
  ]

  return (
    <div>
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <p className="text-xs tracking-[0.18em] text-sea uppercase">Dashboard</p>
          <h1 className="font-display mt-2 text-4xl text-ink dark:text-mist">Workspace pulse</h1>
        </div>
        <Link to="/app/projects" className="bg-sea px-4 py-2 text-sm font-medium text-mist hover:bg-sea-bright">
          View projects
        </Link>
      </div>

      <div className="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        {tiles.map((tile) => (
          <div key={tile.label} className="border border-line bg-white/70 p-4 dark:border-white/10 dark:bg-ink-soft/80">
            <p className="text-xs tracking-wide text-muted uppercase">{tile.label}</p>
            <p className="mt-2 text-3xl font-semibold">{tile.value}</p>
          </div>
        ))}
      </div>

      <div className="mt-10 grid gap-8 lg:grid-cols-2">
        <section>
          <h2 className="text-sm font-semibold tracking-wide uppercase">Tasks by status</h2>
          <ul className="mt-4 space-y-2">
            {Object.entries(data.stats.tasks_by_status).map(([status, count]) => (
              <li
                key={status}
                className="flex items-center justify-between border-b border-line/70 py-2 text-sm dark:border-white/10"
              >
                <span>{STATUS_LABELS[status] ?? status}</span>
                <span className="font-semibold">{count}</span>
              </li>
            ))}
          </ul>
        </section>

        <section>
          <h2 className="text-sm font-semibold tracking-wide uppercase">Recent activity</h2>
          <ul className="mt-4 space-y-3">
            {data.activity.length === 0 && <li className="text-sm text-muted">No activity yet.</li>}
            {data.activity.map((item) => (
              <li key={item.id} className="border-b border-line/70 pb-3 text-sm dark:border-white/10">
                <p className="font-medium">{item.action}</p>
                <p className="mt-1 text-muted">
                  {item.user?.name ?? 'System'} · {new Date(item.created_at).toLocaleString()}
                </p>
              </li>
            ))}
          </ul>
        </section>
      </div>
    </div>
  )
}
