import { useEffect, useMemo, useRef, useState } from 'react'
import { ArrowLeft, Bell, BriefcaseBusiness, ChevronDown, Clock, ClipboardList, FileBarChart, HandCoins, History, LayoutDashboard, Leaf, LogOut, Menu, Search, Settings2, Sprout, TreePine, Users, WalletCards, X } from 'lucide-react'
import { canAccess, roleColors, roleLabels } from '../api/labels.js'
import { Avatar, IconButton } from './ui.jsx'

// Modules de l'espace de travail (barre latérale). La Vue d'ensemble n'y figure pas :
// c'est la page d'accueil, accessible par le bouton dédié en haut de la barre.
const navigation = [
  { section: 'Espace de travail', items: [
    { id: 'projects', label: 'Projets', icon: BriefcaseBusiness },
    { id: 'campaigns', label: 'Campagnes', icon: ClipboardList },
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
    { id: 'history', label: 'Historique', icon: History },
  ] },
]

const searchablePages = [
  { id: 'dashboard', label: 'Vue d’ensemble' },
  ...navigation.flatMap((group) => group.items),
  { id: 'settings', label: 'Paramètres' },
]

export function Brand({ onClick }) {
  const content = (
    <>
      <span className="brand-mark"><Leaf size={21} fill="currentColor" /></span>
      <span className="brand-copy">
        <strong>FGC <span>MANAGER</span></strong>
        <small>FAMILY GREEN CORPORATION</small>
      </span>
    </>
  )
  if (!onClick) return <div className="brand">{content}</div>
  return <button className="brand brand-button" onClick={onClick} title="Vue d’ensemble">{content}</button>
}

export function Sidebar({ user, badges = {}, activePage, onNavigate, open, onClose }) {
  const go = (id) => { onNavigate(id); onClose() }
  const groups = navigation
    .map((group) => ({ ...group, items: group.items.filter((item) => canAccess(user.role, item.id)) }))
    .filter((group) => group.items.length > 0)
  return (
    <>
      {open && <button className="sidebar-backdrop" aria-label="Fermer le menu" onClick={onClose} />}
      <aside className={`sidebar ${open ? 'sidebar-open' : ''}`}>
        <div className="sidebar-brand">
          <Brand />
          <IconButton icon={X} label="Fermer le menu" className="sidebar-close" onClick={onClose} />
        </div>
        <button className="overview-link" onClick={() => go('dashboard')}>
          <ArrowLeft size={16} />
          <LayoutDashboard size={18} strokeWidth={1.8} />
          <span>Vue d’ensemble</span>
        </button>
        <nav className="side-nav" aria-label="Navigation principale">
          {groups.map((group) => (
            <div className="nav-group" key={group.section}>
              <span className="nav-section-label">{group.section}</span>
              {group.items.map(({ id, label, icon: Icon }) => (
                <button
                  className={`nav-link ${activePage === id ? 'nav-link-active' : ''}`}
                  key={id}
                  aria-current={activePage === id ? 'page' : undefined}
                  onClick={() => go(id)}
                >
                  <Icon size={18} strokeWidth={1.8} />
                  <span>{label}</span>
                  {badges[id] && <small className="nav-badge">{badges[id]}</small>}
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
        <button className={`nav-link settings-link ${activePage === 'settings' ? 'nav-link-active' : ''}`} onClick={() => go('settings')}>
          <Settings2 size={18} strokeWidth={1.8} />
          <span>Paramètres</span>
        </button>
        <div className="sidebar-user">
          <Avatar initials={user.initials} color={roleColors[user.role]} />
          <span><strong>{user.firstName} {user.lastName.slice(0, 1)}.</strong><small>{roleLabels[user.role]}</small></span>
        </div>
        <div className="sidebar-version">FGC Manager <span>v0.1 · Local</span></div>
      </aside>
    </>
  )
}

function SearchBox({ user, projects, onNavigate, query, setQuery }) {
  const [focused, setFocused] = useState(false)
  const results = useMemo(() => {
    const needle = query.trim().toLocaleLowerCase('fr')
    if (!needle) return []
    const pages = searchablePages
      .filter((item) => canAccess(user.role, item.id))
      .filter((item) => item.label.toLocaleLowerCase('fr').includes(needle))
      .map((item) => ({ id: item.id, label: item.label, type: 'Module' }))
    const projectResults = projects
      .filter((project) => project.name.toLocaleLowerCase('fr').includes(needle) || project.code.toLocaleLowerCase('fr').includes(needle))
      .slice(0, 3)
      .map((project) => ({ id: 'projects', label: project.name, type: 'Projet' }))
    return [...projectResults, ...pages].slice(0, 6)
  }, [projects, query, user.role])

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

function timeAgo(value) {
  const minutes = Math.round((Date.now() - new Date(value).getTime()) / 60000)
  if (minutes < 1) return 'À l’instant'
  if (minutes < 60) return `Il y a ${minutes} min`
  if (minutes < 1440) return `Il y a ${Math.round(minutes / 60)} h`
  return new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short' }).format(new Date(value))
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

export function Topbar({ user, activePage, projects, notifications, badges, query, setQuery, onNavigate, onReadNotification, onReadAll, onLogout }) {
  const [notificationsOpen, setNotificationsOpen] = useState(false)
  const [profileOpen, setProfileOpen] = useState(false)
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false)
  const isHome = activePage === 'dashboard'
  const notificationItems = notifications?.items || []
  const unread = notifications?.meta?.unreadCount || 0

  return (
    <>
      {!isHome && (
        <>
          <div className="mobile-topbar">
            <IconButton icon={Menu} label="Ouvrir le menu" onClick={() => setMobileMenuOpen(true)} />
            <Brand onClick={() => onNavigate('dashboard')} />
          </div>
          <Sidebar user={user} badges={badges} activePage={activePage} onNavigate={onNavigate} open={mobileMenuOpen} onClose={() => setMobileMenuOpen(false)} />
        </>
      )}
      <header className="topbar">
        <div className="topbar-page">
          {isHome && <Brand />}
        </div>
        <div className="topbar-actions">
          <SearchBox user={user} projects={projects} onNavigate={onNavigate} query={query} setQuery={setQuery} />
          <div className="topbar-divider" />
          <div className="popover-wrap">
            <IconButton icon={Bell} label="Notifications" className="notification-button" onClick={() => { setNotificationsOpen((open) => !open); setProfileOpen(false) }} />
            {unread > 0 && <span className="notification-dot" />}
            {notificationsOpen && (
              <div className="popover notification-popover">
                <div className="popover-header"><strong>Notifications{unread > 0 ? ` (${unread})` : ''}</strong>{unread > 0 && <button onClick={onReadAll}>Tout marquer comme lu</button>}</div>
                {notificationItems.length === 0 && <div className="notification-item"><span className="notification-mark mark-green" /><div><strong>Aucune notification</strong><p>Vous êtes à jour.</p></div></div>}
                {notificationItems.map((item) => (
                  <button key={item.id} className={`notification-item ${item.read ? 'notification-read' : ''}`} onClick={() => !item.read && onReadNotification(item.id)}>
                    <span className={`notification-mark ${item.read ? 'mark-green' : 'mark-orange'}`} />
                    <div><strong>{item.title}</strong><p>{item.message}</p><small>{timeAgo(item.createdAt)}</small></div>
                  </button>
                ))}
              </div>
            )}
          </div>
          <div className="topbar-divider" />
          <div className="popover-wrap">
            <button className="profile-button" onClick={() => { setProfileOpen((open) => !open); setNotificationsOpen(false) }}>
              <Avatar initials={user.initials} color={roleColors[user.role]} size="small" />
              <span><strong>{user.firstName}</strong><small>{roleLabels[user.role]}</small></span>
              <ChevronDown size={15} />
            </button>
            {profileOpen && (
              <div className="popover profile-popover">
                <div className="profile-popover-title"><Avatar initials={user.initials} color={roleColors[user.role]} /><span><strong>{user.fullName}</strong><small>{user.email}</small></span></div>
                <button onClick={() => { onNavigate('settings'); setProfileOpen(false) }}><Settings2 size={16} /> Paramètres du compte</button>
                <button onClick={() => { setProfileOpen(false); onLogout() }}><LogOut size={16} /> Se déconnecter</button>
              </div>
            )}
          </div>
        </div>
      </header>
      <span className="sr-only" aria-live="polite">{searchablePages.find((item) => item.id === activePage)?.label}</span>
    </>
  )
}
