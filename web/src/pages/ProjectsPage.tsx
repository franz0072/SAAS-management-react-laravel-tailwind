import { useEffect, useState, type FormEvent } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../lib/api'
import type { Project } from '../types'

export function ProjectsPage() {
  const [projects, setProjects] = useState<Project[]>([])
  const [search, setSearch] = useState('')
  const [name, setName] = useState('')
  const [description, setDescription] = useState('')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  async function load(q = search) {
    const { data } = await api.get('/projects', { params: { search: q || undefined } })
    setProjects(data.data)
  }

  useEffect(() => {
    load().catch(() => setError('Could not load projects.'))
  }, [])

  async function onCreate(e: FormEvent) {
    e.preventDefault()
    setBusy(true)
    setError('')
    try {
      await api.post('/projects', { name, description })
      setName('')
      setDescription('')
      await load()
    } catch {
      setError('Could not create project.')
    } finally {
      setBusy(false)
    }
  }

  return (
    <div>
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <p className="text-xs tracking-[0.18em] text-sea uppercase">Projects</p>
          <h1 className="font-display mt-2 text-4xl">All projects</h1>
        </div>
        <input
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          onKeyDown={(e) => {
            if (e.key === 'Enter') void load(search)
          }}
          placeholder="Search projects…"
          className="border border-line bg-transparent px-3 py-2 text-sm outline-none focus:border-sea dark:border-white/15"
        />
      </div>

      <form onSubmit={onCreate} className="mt-8 grid gap-3 border border-line bg-white/70 p-4 dark:border-white/10 dark:bg-ink-soft/80 md:grid-cols-[1fr_1fr_auto]">
        <input
          required
          value={name}
          onChange={(e) => setName(e.target.value)}
          placeholder="New project name"
          className="border border-line bg-transparent px-3 py-2 text-sm outline-none focus:border-sea dark:border-white/15"
        />
        <input
          value={description}
          onChange={(e) => setDescription(e.target.value)}
          placeholder="Short description"
          className="border border-line bg-transparent px-3 py-2 text-sm outline-none focus:border-sea dark:border-white/15"
        />
        <button
          type="submit"
          disabled={busy}
          className="bg-sea px-4 py-2 text-sm font-medium text-mist hover:bg-sea-bright disabled:opacity-60"
        >
          {busy ? 'Creating…' : 'Create'}
        </button>
      </form>

      {error && <p className="mt-4 text-sm text-brass">{error}</p>}

      <ul className="mt-8 divide-y divide-line/70 dark:divide-white/10">
        {projects.map((project) => (
          <li key={project.id} className="flex flex-wrap items-center justify-between gap-3 py-5">
            <div className="flex items-start gap-3">
              <span className="mt-1 h-3 w-3 shrink-0" style={{ background: project.color }} />
              <div>
                <Link to={`/app/projects/${project.id}`} className="text-lg font-semibold hover:text-sea">
                  {project.name}
                </Link>
                <p className="mt-1 max-w-xl text-sm text-muted">{project.description || 'No description'}</p>
              </div>
            </div>
            <p className="text-sm text-muted">{project.tasks_count ?? 0} tasks</p>
          </li>
        ))}
        {projects.length === 0 && <li className="py-8 text-sm text-muted">No projects yet. Create one above.</li>}
      </ul>
    </div>
  )
}
