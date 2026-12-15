import { useEffect, useMemo, useRef, useState } from 'react'
import { ArrowLeft, Bell, BriefcaseBusiness, CheckCheck, ChevronDown, ClipboardList, Clock3, FileBarChart, HandCoins, History, LayoutDashboard, Leaf, LogOut, Menu, RefreshCw, Search, Settings2, Sprout, TreePine, Users, WalletCards, X } from 'lucide-react'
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
          <Avatar initials={user.initials} src={user.avatar} color={roleColors[user.role]} />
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

// Cadran à aiguilles : angles calculés à partir de l'heure courante.
function ClockFace({ now, size, ticks = false }) {
  const seconds = now.getSeconds()
  const minutes = now.getMinutes() + seconds / 60
  const hours = (now.getHours() % 12) + minutes / 60
  const hand = (angle, length, className) => (
    <line className={className} x1="50" y1="50" x2="50" y2={50 - length} transform={`rotate(${angle} 50 50)`} />
  )
  return (
    <svg className="clock-face" width={size} height={size} viewBox="0 0 100 100" aria-hidden="true">
      <circle className="clock-face-dial" cx="50" cy="50" r="46" />
      {ticks && Array.from({ length: 60 }, (_, index) => (
        <line
          key={index}
          className={index % 5 === 0 ? 'clock-tick clock-tick-hour' : 'clock-tick'}
          x1="50" y1="8" x2="50" y2={index % 5 === 0 ? 15 : 11}
          transform={`rotate(${index * 6} 50 50)`}
        />
      ))}
      {hand(hours * 30, 22, 'clock-hand clock-hand-hour')}
      {hand(minutes * 6, 32, 'clock-hand clock-hand-minute')}
      {ticks && hand(seconds * 6, 36, 'clock-hand clock-hand-second')}
      <circle className="clock-face-center" cx="50" cy="50" r={ticks ? 3.2 : 4.5} />
    </svg>
  )
}

function isoWeek(date) {
  const day = new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()))
  const weekday = day.getUTCDay() || 7
  day.setUTCDate(day.getUTCDate() + 4 - weekday)
  const yearStart = new Date(Date.UTC(day.getUTCFullYear(), 0, 1))
  return Math.ceil(((day - yearStart) / 86400000 + 1) / 7)
}

function dayMoment(hour) {
  if (hour < 5) return 'Bonne nuit'
  if (hour < 12) return 'Bonjour'
  if (hour < 18) return 'Bon après-midi'
  return 'Bonsoir'
}

// Ferme une petite fenêtre (popover) au clic en dehors ou avec la touche Échap.
function useDismiss(ref, open, onClose) {
  useEffect(() => {
    if (!open) return undefined
    const handlePointer = (event) => {
      if (ref.current && !ref.current.contains(event.target)) onClose()
    }
    const handleKey = (event) => {
      if (event.key === 'Escape') onClose()
    }
    document.addEventListener('mousedown', handlePointer)
    document.addEventListener('touchstart', handlePointer)
    document.addEventListener('keydown', handleKey)
    return () => {
      document.removeEventListener('mousedown', handlePointer)
      document.removeEventListener('touchstart', handlePointer)
      document.removeEventListener('keydown', handleKey)
    }
  }, [ref, open, onClose])
}

// Apparence et destination de chaque type de notification.
const notificationKinds = {
  expense: { icon: WalletCards, tone: 'orange', page: 'finance' },
  stock_low: { icon: Sprout, tone: 'green', page: 'bioferna' },
  report_validated: { icon: FileBarChart, tone: 'blue', page: 'reports' },
  sync_conflict: { icon: RefreshCw, tone: 'red', page: 'field' },
}
const notificationKind = (type = '') => notificationKinds[type] || (type.startsWith('expense_') ? notificationKinds.expense : { icon: Bell, tone: 'green', page: null })

function NotificationList({ items, unread, role, onRead, onReadAll, onOpenPage }) {
  if (items.length === 0) {
    return (
      <div className="clock-empty">
        <span className="clock-empty-icon"><CheckCheck size={24} /></span>
        <strong>Vous êtes à jour</strong>
        <small>Aucune notification pour le moment.</small>
      </div>
    )
  }
  return (
    <>
      <div className="clock-notif-head">
        <span>{unread > 0 ? `${unread} non lue${unread > 1 ? 's' : ''}` : 'Tout est lu'}</span>
        {unread > 0 && <button type="button" onClick={onReadAll}><CheckCheck size={14} /> Tout marquer comme lu</button>}
      </div>
      <ul className="clock-notif-list">
        {items.map((item) => {
          const kind = notificationKind(item.type)
          const Icon = kind.icon
          const target = kind.page && canAccess(role, kind.page) ? kind.page : null
          return (
            <li key={item.id}>
              <button
                type="button"
                className={`clock-notif ${item.read ? '' : 'clock-notif-unread'}`}
                onClick={() => {
                  if (!item.read) onRead(item.id)
                  if (target) onOpenPage(target)
                }}
              >
                <span className={`clock-notif-icon tone-${kind.tone}`}><Icon size={16} /></span>
                <span className="clock-notif-copy">
                  <strong>{item.title}</strong>
                  <span>{item.message}</span>
                  <small>{timeAgo(item.createdAt)}{target && <> · <em>Ouvrir</em></>}</small>
                </span>
                {!item.read && <i className="clock-notif-dot" aria-label="Non lue" />}
              </button>
            </li>
          )
        })}
      </ul>
    </>
  )
}

// Bouton flottant (bas droite) : l'heure, et les notifications quand on est connecté.
export function ClockButton({ notifications, role, onReadNotification, onReadAll, onNavigate }) {
  const [open, setOpen] = useState(false)
  const [tab, setTab] = useState('clock')
  const [now, setNow] = useState(() => new Date())
  const wrapRef = useRef(null)
  const withNotifications = Boolean(notifications)
  const items = notifications?.items || []
  const unread = notifications?.meta?.unreadCount || 0

  // Le cadran du bouton reste à l'heure ; la carte ouverte affiche les secondes.
  useEffect(() => {
    const timer = window.setInterval(() => setNow(new Date()), open ? 1000 : 15000)
    return () => window.clearInterval(timer)
  }, [open])

  useDismiss(wrapRef, open, () => setOpen(false))

  const pad = (value) => String(value).padStart(2, '0')
  const date = new Intl.DateTimeFormat('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(now)
  const startOfDay = new Date(now.getFullYear(), now.getMonth(), now.getDate())
  const dayProgress = Math.round(((now - startOfDay) / 86400000) * 100)
  const offset = -now.getTimezoneOffset() / 60
  const zone = `UTC${offset >= 0 ? '+' : '−'}${Math.abs(offset)}`
  const activeTab = withNotifications ? tab : 'clock'
  const label = unread > 0 ? `Date, heure et ${unread} notification${unread > 1 ? 's' : ''} non lue${unread > 1 ? 's' : ''}` : 'Date et heure'

  return (
    <div className="clock-widget" ref={wrapRef}>
      {open && (
        <div className={`clock-panel ${activeTab === 'notifications' ? 'clock-panel-notifications' : ''}`} role="dialog" aria-label={label}>
          {withNotifications && (
            <div className="clock-tabs" role="tablist">
              <span className={`clock-tabs-glider ${activeTab === 'notifications' ? 'clock-tabs-glider-right' : ''}`} aria-hidden="true" />
              <button type="button" role="tab" aria-selected={activeTab === 'clock'} className={activeTab === 'clock' ? 'active' : ''} onClick={() => setTab('clock')}>
                <Clock3 size={15} /> Aujourd’hui
              </button>
              <button type="button" role="tab" aria-selected={activeTab === 'notifications'} className={activeTab === 'notifications' ? 'active' : ''} onClick={() => setTab('notifications')}>
                <Bell size={15} /> Notifications{unread > 0 && <b>{unread > 9 ? '9+' : unread}</b>}
              </button>
            </div>
          )}

          {activeTab === 'clock' ? (
            <div className="clock-tab-body" key="clock">
              <div className="clock-panel-top">
                <ClockFace now={now} size={92} ticks />
                <div className="clock-panel-reading">
                  <span className="clock-greeting">{dayMoment(now.getHours())}</span>
                  <span className="clock-time">{pad(now.getHours())}:{pad(now.getMinutes())}<small>{pad(now.getSeconds())}</small></span>
                  <span className="clock-date">{date}</span>
                </div>
              </div>
              <div className="clock-progress">
                <div className="clock-progress-label"><span>Journée écoulée</span><strong>{dayProgress} %</strong></div>
                <div className="clock-progress-track"><span style={{ width: `${dayProgress}%` }} /></div>
              </div>
              <div className="clock-chips">
                <span>Semaine {isoWeek(now)}</span>
                <span>{zone}</span>
                {unread > 0 && <button type="button" className="clock-chip-alert" onClick={() => setTab('notifications')}><Bell size={12} /> {unread} à lire</button>}
              </div>
            </div>
          ) : (
            <div className="clock-tab-body" key="notifications">
              <NotificationList
                items={items}
                unread={unread}
                role={role}
                onRead={onReadNotification}
                onReadAll={onReadAll}
                onOpenPage={(page) => { setOpen(false); onNavigate(page) }}
              />
            </div>
          )}
        </div>
      )}
      <button
        className={`clock-button ${open ? 'clock-button-active' : ''} ${unread > 0 ? 'clock-button-alert' : ''}`}
        aria-label={open ? 'Fermer' : label}
        aria-expanded={open}
        title={label}
        onClick={() => {
          setNow(new Date())
          if (!open) setTab(unread > 0 ? 'notifications' : 'clock')
          setOpen((value) => !value)
        }}
      >
        <ClockFace now={now} size={30} />
        {unread > 0 && <span className="clock-badge" key={unread}>{unread > 9 ? '9+' : unread}</span>}
      </button>
    </div>
  )
}

export function Topbar({ user, activePage, projects, badges, query, setQuery, onNavigate, onLogout }) {
  const [profileOpen, setProfileOpen] = useState(false)
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false)
  const profileRef = useRef(null)
  useDismiss(profileRef, profileOpen, () => setProfileOpen(false))
  const isHome = activePage === 'dashboard'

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
          <div className="popover-wrap" ref={profileRef}>
            <button className="profile-button" onClick={() => setProfileOpen((open) => !open)}>
              <Avatar initials={user.initials} src={user.avatar} color={roleColors[user.role]} size="small" />
              <span><strong>{user.firstName}</strong><small>{roleLabels[user.role]}</small></span>
              <ChevronDown size={15} />
            </button>
            {profileOpen && (
              <div className="popover profile-popover">
                <div className="profile-popover-title"><Avatar initials={user.initials} src={user.avatar} color={roleColors[user.role]} /><span><strong>{user.fullName}</strong><small>{user.email}</small></span></div>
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
