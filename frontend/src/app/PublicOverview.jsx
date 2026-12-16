import { useEffect, useState } from 'react'
import { LogIn } from 'lucide-react'
import { api } from '../api/client.js'
import { mapProject } from '../api/resources.js'
import { Brand, ClockButton } from '../components/Layout.jsx'
import DashboardPage from '../pages/DashboardPage.jsx'

// Vue d'ensemble consultable sans connexion (lecture seule)
export default function PublicOverview({ onEnter }) {
  const [overview, setOverview] = useState(null)
  const [error, setError] = useState('')

  useEffect(() => {
    api('/public/overview').then(setOverview).catch((exception) => setError(exception.message))
  }, [])

  const projects = (overview?.projects || []).map((project, index) => mapProject(project, index))

  return (
    <div className="app-shell app-shell-home">
      {!overview && !error && <div className="loading-bar" role="progressbar" aria-label="Chargement des données" />}
      <header className="topbar">
        <div className="topbar-page"><Brand /></div>
        <div className="topbar-actions"><button className="button button-primary" onClick={onEnter}><LogIn size={16} /> Se connecter</button></div>
      </header>
      <main className="main-content">
        <div className="main-content-inner">
          {error && <p className="form-error" role="alert">{error}</p>}
          <DashboardPage user={null} dashboard={overview?.dashboard} projects={projects} onNavigate={onEnter} />
        </div>
        <footer className="app-footer"><span>© 2026 Family Green Corporation</span><span>FGC Manager <i /> Vue publique</span></footer>
      </main>
      <ClockButton />
    </div>
  )
}
