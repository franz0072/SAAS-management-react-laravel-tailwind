export type Workspace = {
  id: number
  name: string
  slug: string
  owner_id: number
  role?: string
}

export type User = {
  id: number
  name: string
  email: string
  current_workspace_id: number | null
  role?: string
  current_workspace?: Workspace | null
  workspaces?: Workspace[]
}

export type Project = {
  id: number
  workspace_id: number
  name: string
  description: string | null
  status: string
  color: string
  tasks_count?: number
  creator?: User
  created_at?: string
}

export type Task = {
  id: number
  workspace_id: number
  project_id: number
  title: string
  description: string | null
  status: 'backlog' | 'todo' | 'in_progress' | 'done'
  priority: 'low' | 'medium' | 'high' | 'urgent'
  due_date: string | null
  position: number
  assignee_id: number | null
  assignee?: User | null
  creator?: User
  comments?: Comment[]
  attachments?: Attachment[]
}

export type Comment = {
  id: number
  body: string
  user?: User
  created_at: string
}

export type Attachment = {
  id: number
  original_name: string
  url: string
  size: number
}

export type Activity = {
  id: number
  action: string
  properties: Record<string, unknown> | null
  user?: User | null
  created_at: string
}

export type DashboardData = {
  stats: {
    projects: number
    tasks: number
    pending_tasks: number
    completed_tasks: number
    members: number
    tasks_by_status: Record<string, number>
  }
  activity: Activity[]
}

export const TASK_STATUSES = ['backlog', 'todo', 'in_progress', 'done'] as const

export const STATUS_LABELS: Record<string, string> = {
  backlog: 'Backlog',
  todo: 'To do',
  in_progress: 'In progress',
  done: 'Done',
}
