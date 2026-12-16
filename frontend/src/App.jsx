import { useEffect, useState } from 'react'
import { api, getToken, onUnauthorized, setToken } from './api/client.js'
import PublicOverview from './app/PublicOverview.jsx'
import Workspace from './app/Workspace.jsx'
import LoginPage from './pages/LoginPage.jsx'

// Point d'entrée : gère la session et choisit l'écran à afficher.
// Sans session : vue d'ensemble publique, puis formulaire de connexion à la demande.
export default function App() {
  const [user, setUser] = useState(null)
  const [booting, setBooting] = useState(() => Boolean(getToken()))
  const [loginNotice, setLoginNotice] = useState('')
  const [screen, setScreen] = useState('overview')
  const [entry, setEntry] = useState('dashboard')

  useEffect(() => {
    onUnauthorized(() => {
      setToken(null)
      setUser(null)
      setLoginNotice('Votre session a expiré. Reconnectez-vous.')
      setScreen('login')
    })
    if (!getToken()) return
    api('/auth/me')
      .then((me) => {
        if (me.mustChangePassword) setToken(null)
        else setUser(me)
      })
      .catch(() => setToken(null))
      .finally(() => setBooting(false))
  }, [])

  async function logout() {
    try {
      await api('/auth/logout', { method: 'POST' })
    } catch {
      // La session est fermée côté navigateur dans tous les cas.
    }
    setToken(null)
    setLoginNotice('')
    setScreen('overview')
    setUser(null)
  }

  if (booting) return <div className="boot-screen">Chargement de votre espace…</div>
  if (!user && screen === 'overview') return <PublicOverview onEnter={() => setScreen('login')} />
  if (!user) {
    return (
      <LoginPage
        key={loginNotice}
        notice={loginNotice}
        onBack={() => { setLoginNotice(''); setScreen('overview') }}
        onLogin={(me) => { setLoginNotice(''); setEntry('workspace'); setUser(me) }}
      />
    )
  }
  return <Workspace key={user.id} user={user} initialPage={entry} onUserChange={setUser} onLogout={logout} />
}
