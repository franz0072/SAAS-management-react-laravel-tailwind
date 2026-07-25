import { useEffect, useState, type FormEvent } from 'react'
import { Link, useParams } from 'react-router-dom'
import { api } from '../lib/api'
import type { Project, Task } from '../types'
import { STATUS_LABELS, TASK_STATUSES } from '../types'

export function ProjectBoardPage() {
  const { id } = useParams()
  const [project, setProject] = useState<Project | null>(null)
  const [columns, setColumns] = useState<Record<string, Task[]>>({})
  const [title, setTitle] = useState('')
  const [error, setError] = useState('')

  async function load() {
    const [projectRes, boardRes] = await Promise.all([
      api.get(`/projects/${id}`),
      api.get(`/projects/${id}/board`),
    ])
    setProject(projectRes.data.data)
    const cols = boardRes.data.columns as Record<string, { data: Task[] } | Task[]>
    const normalized: Record<string, Task[]> = {}
    for (const status of TASK_STATUSES) {
      const col = cols[status]
      normalized[status] = Array.isArray(col) ? col : (col?.data ?? [])
    }
    setColumns(normalized)
  }

  useEffect(() => {
    load().catch(() => setError('Could not load board.'))
  }, [id])

  async function createTask(e: FormEvent) {
    e.preventDefault()
    if (!id) return
    try {
      await api.post('/tasks', { project_id: Number(id), title, status: 'backlog' })
      setTitle('')
      await load()
    } catch {
      setError('Could not create task.')
    }
  }

  async function moveTask(taskId: number, status: string) {
    try {
      await api.post(`/tasks/${taskId}/move`, { status })
      await load()
    } catch {
      setError('Could not move task.')
    }
  }

  if (error && !project) return <p className="text-brass">{error}</p>
  if (!project) return <p className="text-muted">Loading board…</p>

  return (
    <div>
      <Link to="/app/projects" className="text-sm text-sea">
        ← Projects
      </Link>
      <h1 className="font-display mt-3 text-4xl">{project.name}</h1>
      <p className="mt-2 max-w-2xl text-muted">{project.description}</p>

      <form onSubmit={createTask} className="mt-6 flex flex-wrap gap-2">
        <input
          required
          value={title}
          onChange={(e) => setTitle(e.target.value)}
          placeholder="Add a task…"
          className="min-w-[16rem] flex-1 border border-line bg-transparent px-3 py-2 text-sm outline-none focus:border-sea dark:border-white/15"
        />
        <button type="submit" className="bg-sea px-4 py-2 text-sm font-medium text-mist hover:bg-sea-bright">
          Add task
        </button>
      </form>
      {error && <p className="mt-3 text-sm text-brass">{error}</p>}

      <div className="mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        {TASK_STATUSES.map((status) => (
          <section key={status} className="min-h-64 border border-line bg-white/60 p-3 dark:border-white/10 dark:bg-ink-soft/70">
            <h2 className="text-xs font-semibold tracking-[0.16em] text-muted uppercase">
              {STATUS_LABELS[status]} · {columns[status]?.length ?? 0}
            </h2>
            <ul className="mt-3 space-y-2">
              {(columns[status] ?? []).map((task) => (
                <li key={task.id} className="border border-line/80 bg-paper p-3 dark:border-white/10 dark:bg-ink">
                  <p className="text-sm font-medium">{task.title}</p>
                  <p className="mt-1 text-xs text-muted capitalize">{task.priority}</p>
                  {task.assignee && (
                    <p className="mt-1 text-xs text-muted">{task.assignee.name}</p>
                  )}
                  <div className="mt-3 flex flex-wrap gap-1">
                    {TASK_STATUSES.filter((s) => s !== status).map((next) => (
                      <button
                        key={next}
                        type="button"
                        onClick={() => void moveTask(task.id, next)}
                        className="border border-line px-2 py-0.5 text-[10px] tracking-wide uppercase dark:border-white/15"
                      >
                        {STATUS_LABELS[next]}
                      </button>
                    ))}
                  </div>
                </li>
              ))}
            </ul>
          </section>
        ))}
      </div>
    </div>
  )
}
