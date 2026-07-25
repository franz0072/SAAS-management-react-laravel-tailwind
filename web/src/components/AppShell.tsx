import { NavLink, Outlet } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { useTheme } from '../context/ThemeContext'

const links = [
  { to: '/app', label: 'Dashboard', end: true },
  { to: '/app/projects', label: 'Projects' },
  { to: '/app/team', label: 'Team' },
  { to: '/app/settings', label: 'Settings' },
]

export function AppShell() {
  const { user, logout } = useAuth()
  const { theme, toggle } = useTheme()

  return (
    <div className="min-h-svh bg-paper text-ink dark:bg-[#071018] dark:text-mist">
      <div className="mx-auto flex min-h-svh max-w-7xl">
        <aside className="hidden w-56 shrink-0 border-r border-line/70 px-4 py-6 dark:border-white/10 md:block">
          <NavLink to="/" className="font-display text-2xl text-ink dark:text-mist">
            FlowBoard
          </NavLink>
          <p className="mt-1 text-xs tracking-wide text-muted uppercase">
            {user?.current_workspace?.name ?? 'Workspace'}
          </p>
          <nav className="mt-10 space-y-1">
            {links.map((link) => (
              <NavLink
                key={link.to}
                to={link.to}
                end={link.end}
                className={({ isActive }) =>
                  `block px-3 py-2 text-sm font-medium transition ${
                    isActive
                      ? 'bg-sea text-mist'
                      : 'text-ink/80 hover:bg-ink/5 dark:text-mist/80 dark:hover:bg-white/5'
                  }`
                }
              >
                {link.label}
              </NavLink>
            ))}
          </nav>
        </aside>

        <div className="flex min-w-0 flex-1 flex-col">
          <header className="flex items-center justify-between gap-4 border-b border-line/70 px-4 py-4 dark:border-white/10 sm:px-6">
            <div className="md:hidden">
              <NavLink to="/" className="font-display text-xl">
                FlowBoard
              </NavLink>
            </div>
            <div className="ml-auto flex items-center gap-3">
              <button
                type="button"
                onClick={toggle}
                className="border border-line px-3 py-1.5 text-xs tracking-wide uppercase dark:border-white/15"
              >
                {theme === 'light' ? 'Dark' : 'Light'}
              </button>
              <span className="hidden text-sm text-muted sm:inline">{user?.name}</span>
              <button
                type="button"
                onClick={() => void logout()}
                className="bg-ink px-3 py-1.5 text-xs tracking-wide text-mist uppercase dark:bg-sea"
              >
                Log out
              </button>
            </div>
          </header>

          <nav className="flex gap-2 overflow-x-auto border-b border-line/70 px-4 py-2 dark:border-white/10 md:hidden">
            {links.map((link) => (
              <NavLink
                key={link.to}
                to={link.to}
                end={link.end}
                className={({ isActive }) =>
                  `whitespace-nowrap px-3 py-1.5 text-xs font-medium uppercase tracking-wide ${
                    isActive ? 'bg-sea text-mist' : 'text-muted'
                  }`
                }
              >
                {link.label}
              </NavLink>
            ))}
          </nav>

          <main className="flex-1 px-4 py-6 sm:px-6 sm:py-8">
            <Outlet />
          </main>
        </div>
      </div>
    </div>
  )
}
