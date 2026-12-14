import { useEffect, useMemo, useRef, useState } from 'react'
import { BarChart3, Bell, BriefcaseBusiness, ChevronDown, Clock, ClipboardList, FileBarChart, HandCoins, Leaf, Menu, Search, Settings2, Sprout, TreePine, Users, WalletCards, X,} from 'lucide-react'
import { Avatar, IconButton } from './ui.jsx'

const navigation = [
  { section: 'Espace de travail', items: [
    { id: 'dashboard', label: 'Vue d’ensemble', icon: BarChart3 },
    { id: 'projects', label: 'Projets', icon: BriefcaseBusiness },
    { id: 'campaigns', label: 'Campagnes', icon: ClipboardList, badge: '3' },
    { id: 'field', label: 'Collecte terrain', icon: TreePine },
  ] },
  { section: 'Gestion', items: [
    { id: 'finance', label: 'Finances', icon: WalletCards },
    { id: 'bioferna', label: 'BioFerNa · AGR', icon: Sprout },
    { id: 'reports', label: 'Rapports', icon: FileBarChart },
  ] },
  { section: 'Organisation', items: [
    { id: 'donors', label: 'Bailleurs', icon: HandCoins },
    { id: 'team', label: 'Équipe', icon: Users },
  ] },
]

const pageDescriptions = {
  dashboard: ['Vue d’ensemble', 'Voici ce qui se passe au sein de la FGC.'],
  projects: ['Projets', 'Planifiez et suivez les projets et leurs résultats.'],
  campaigns: ['Campagnes & sensibilisation', 'Organisez les campagnes et suivez les personnes touchées.'],
  field: ['Collecte de données terrain', 'Les activités et bénéficiaires remontés par les équipes.'],
  finance: ['Suivi financier', 'Budgets, dépenses et recettes de votre portefeuille.'],
  bioferna: ['BioFerNa · AGR', 'Production, stock et commercialisation des biofertilisants.'],
  reports: ['Rapports & indicateurs', 'Préparez vos rapports d’activités et financiers.'],
  donors: ['Espace bailleurs', 'Partagez les résultats avec vos partenaires financiers.'],
  team: ['Équipe & utilisateurs', 'Gérez les profils et les accès de la plateforme.'],
  settings: ['Paramètres', 'Personnalisez votre espace de travail.'],
}

// Pages qui affichent déjà leur propre titre (PageTitle) : la barre du haut ne le répète pas.
const pagesWithOwnTitle = new Set(['projects', 'campaigns', 'field', 'finance', 'bioferna', 'reports', 'donors', 'team', 'settings'])

function getPageDescription(id) {
  return pageDescriptions[id] || pageDescriptions.dashboard
}

function Brand() {
  return (
    <div className="brand">
      <div className="brand-mark"><Leaf size={21} fill="currentColor" /></div>
      <div className="brand-copy">
        <strong>FGC <span>MANAGER</span></strong>
        <small>FAMILY GREEN CORPORATION</small>
      </div>
    </div>
  )
}

export function Sidebar({ activePage, onNavigate, open, onClose }) {
  return (
    <>
      {open && <button className="sidebar-backdrop" aria-label="Fermer le menu" onClick={onClose} />}
      <aside className={`sidebar ${open ? 'sidebar-open' : ''}`}>
        <div className="sidebar-brand">
          <Brand />
          <IconButton icon={X} label="Fermer le menu" className="sidebar-close" onClick={onClose} />
        </div>
        <button className="workspace-switcher">
          <span className="workspace-avatar"><Sprout size={17} /></span>
          <span><strong>Family Green Corp.</strong><small>Organisation</small></span>
          <ChevronDown size={15} />
        </button>
        <nav className="side-nav" aria-label="Navigation principale">
          {navigation.map((group) => (
            <div className="nav-group" key={group.section}>
              <span className="nav-section-label">{group.section}</span>
              {group.items.map(({ id, label, icon: Icon, badge }) => (
                <button
                  className={`nav-link ${activePage === id ? 'nav-link-active' : ''}`}
                  key={id}
                  onClick={() => { onNavigate(id); onClose() }}
                >
                  <Icon size={18} strokeWidth={1.8} />
                  <span>{label}</span>
                  {badge && <small className="nav-badge">{badge}</small>}
                </button>
              ))}
            </div>
          ))}
        </nav>
        <div className="sidebar-spacer" />
        <div className="sidebar-tip">
          <div className="tip-icon"><Leaf size={16} /></div>
          <strong>Chaque action compte</strong>
          <p>Ensemble, nous faisons grandir un avenir plus vert.</p>
        </div>
        <button className={`nav-link settings-link ${activePage === 'settings' ? 'nav-link-active' : ''}`} onClick={() => { onNavigate('settings'); onClose() }}>
          <Settings2 size={18} strokeWidth={1.8} />
          <span>Paramètres</span>
        </button>
        <div className="sidebar-user">
          <Avatar initials="MT" color="green" />
          <span><strong>Marie-Claire T.</strong><small>Administratrice</small></span>
          <ChevronDown size={15} />
        </div>
        <div className="sidebar-version">FGC Manager <span>v0.1 · Démo</span></div>
      </aside>
    </>
  )
}

function SearchBox({ projects, onNavigate, query, setQuery }) {
  const [focused, setFocused] = useState(false)
  const results = useMemo(() => {
    const needle = query.trim().toLocaleLowerCase('fr')
    if (!needle) return []
    const pages = navigation.flatMap((group) => group.items)
      .filter((item) => item.label.toLocaleLowerCase('fr').includes(needle))
      .map((item) => ({ id: item.id, label: item.label, type: 'Module' }))
    const projectResults = projects
      .filter((project) => project.name.toLocaleLowerCase('fr').includes(needle) || project.id.toLocaleLowerCase('fr').includes(needle))
      .slice(0, 3)
      .map((project) => ({ id: 'projects', label: project.name, type: 'Projet' }))
    return [...projectResults, ...pages].slice(0, 6)
  }, [projects, query])

  return (
    <div className={`search-box ${focused ? 'search-focused' : ''}`}>
      <Search size={17} />
      <input
        aria-label="Rechercher dans FGC Manager"
        placeholder="Rechercher un projet, un rapport…"
        value={query}
        onChange={(event) => setQuery(event.target.value)}
        onFocus={() => setFocused(true)}
        onBlur={() => window.setTimeout(() => setFocused(false), 150)}
        onKeyDown={(event) => {
          if (event.key === 'Enter' && results[0]) onNavigate(results[0].id)
          if (event.key === 'Escape') setQuery('')
        }}
      />
      {query && <button className="search-clear" aria-label="Effacer la recherche" onMouseDown={(event) => event.preventDefault()} onClick={() => setQuery('')}><X size={14} /></button>}
      {focused && results.length > 0 && (
        <div className="search-results">
          {results.map((result, index) => (
            <button key={`${result.id}-${index}`} onMouseDown={(event) => event.preventDefault()} onClick={() => { onNavigate(result.id); setFocused(false) }}>
              <Search size={15} /><span>{result.label}</span><small>{result.type}</small>
            </button>
          ))}
        </div>
      )}
    </div>
  )
}

export function ClockButton() {
  const [open, setOpen] = useState(false)
  const [now, setNow] = useState(() => new Date())
  const wrapRef = useRef(null)

  useEffect(() => {
    if (!open) return undefined
    const timer = window.setInterval(() => setNow(new Date()), 1000)
    const handlePointer = (event) => {
      if (wrapRef.current && !wrapRef.current.contains(event.target)) setOpen(false)
    }
    const handleKey = (event) => {
      if (event.key === 'Escape') setOpen(false)
    }
    document.addEventListener('mousedown', handlePointer)
    document.addEventListener('keydown', handleKey)
    return () => {
      window.clearInterval(timer)
      document.removeEventListener('mousedown', handlePointer)
      document.removeEventListener('keydown', handleKey)
    }
  }, [open])

  const date = new Intl.DateTimeFormat('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(now)
  const time = new Intl.DateTimeFormat('fr-FR', { hour: '2-digit', minute: '2-digit', second: '2-digit' }).format(now)

  return (
    <div className="clock-widget" ref={wrapRef}>
      {open && (
        <div className="clock-panel" role="status">
          <span className="clock-time">{time}</span>
          <span className="clock-date">{date}</span>
        </div>
      )}
      <button
        className={`clock-button ${open ? 'clock-button-active' : ''}`}
        aria-label={open ? 'Masquer la date et l’heure' : 'Afficher la date et l’heure'}
        aria-expanded={open}
        title="Date et heure"
        onClick={() => {
          setNow(new Date())
          setOpen((value) => !value)
        }}
      >
        <Clock size={20} strokeWidth={1.8} />
      </button>
    </div>
  )
}

export function Topbar({ activePage, projects, query, setQuery, onNavigate, onNotify }) {
  const [notificationsOpen, setNotificationsOpen] = useState(false)
  const [profileOpen, setProfileOpen] = useState(false)
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false)
  const [title, description] = getPageDescription(activePage)

  return (
    <>
      <div className="mobile-topbar">
        <IconButton icon={Menu} label="Ouvrir le menu" onClick={() => setMobileMenuOpen(true)} />
        <Brand />
        <span className="mobile-topbar-spacer" />
        <IconButton icon={Bell} label="Notifications" onClick={() => setNotificationsOpen((open) => !open)} />
      </div>
      <Sidebar activePage={activePage} onNavigate={onNavigate} open={mobileMenuOpen} onClose={() => setMobileMenuOpen(false)} />
      <header className="topbar">
        <div className="topbar-page">
          {!pagesWithOwnTitle.has(activePage) && (
            <>
              <h1>{title}</h1>
              <p>{description}</p>
            </>
          )}
        </div>
        <div className="topbar-actions">
          <SearchBox projects={projects} onNavigate={onNavigate} query={query} setQuery={setQuery} />
          <div className="topbar-divider" />
          <div className="popover-wrap">
            <IconButton icon={Bell} label="Notifications" className="notification-button" onClick={() => { setNotificationsOpen((open) => !open); setProfileOpen(false) }} />
            <span className="notification-dot" />
            {notificationsOpen && (
              <div className="popover notification-popover">
                <div className="popover-header"><strong>Notifications</strong><button onClick={() => onNotify('Toutes les notifications sont marquées comme lues.')}>Tout marquer comme lu</button></div>
                <div className="notification-item"><span className="notification-mark mark-orange" /><div><strong>Une dépense attend votre validation</strong><p>Transport équipe terrain · 380 000 FCFA</p><small>Il y a 1 h</small></div></div>
                <div className="notification-item"><span className="notification-mark mark-green" /><div><strong>Rapport mensuel prêt à consulter</strong><p>Projet Restauration des forêts communautaires</p><small>Il y a 3 h</small></div></div>
                <button className="popover-footer" onClick={() => { onNavigate('reports'); setNotificationsOpen(false) }}>Voir les rapports <span>→</span></button>
              </div>
            )}
          </div>
          <div className="topbar-divider" />
          <div className="popover-wrap">
            <button className="profile-button" onClick={() => { setProfileOpen((open) => !open); setNotificationsOpen(false) }}>
              <Avatar initials="MT" color="green" size="small" />
              <span><strong>Marie-Claire</strong><small>Administratrice</small></span>
              <ChevronDown size={15} />
            </button>
            {profileOpen && (
              <div className="popover profile-popover">
                <div className="profile-popover-title"><Avatar initials="MT" color="green" /><span><strong>Marie-Claire Tchoumi</strong><small>Administratrice FGC</small></span></div>
                <button onClick={() => { onNavigate('settings'); setProfileOpen(false) }}><Settings2 size={16} /> Paramètres du compte</button>
                <button onClick={() => { onNotify('La déconnexion sera activée avec le service d’authentification.'); setProfileOpen(false) }}><X size={16} /> Se déconnecter</button>
              </div>
            )}
          </div>
        </div>
      </header>
      <span className="sr-only" aria-live="polite">{title}</span>
    </>
  )
}
