import { useCallback, useEffect, useRef, useState } from 'react'
import { AlertCircle, Check, LogIn, X } from 'lucide-react'
import { api, downloadFile, getToken, onUnauthorized, setToken } from './api/client.js'
import { canAccess } from './api/labels.js'
import { emptyValue, loaders, mapProject, pageResources } from './api/resources.js'
import { Brand, ClockButton, Topbar } from './components/Layout.jsx'
import { ActionModal } from './components/ui.jsx'
import DashboardPage from './pages/DashboardPage.jsx'
import { BiofernaPage, FinancePage } from './pages/FinancePages.jsx'
import HistoryPage from './pages/HistoryPage.jsx'
import LoginPage from './pages/LoginPage.jsx'
import { DonorsPage, ReportsPage, SettingsPage, TeamPage } from './pages/OrganizationPages.jsx'
import { CampaignsPage, FieldCollectionPage, ProjectDetails, ProjectsPage } from './pages/OperationsPages.jsx'
import { formatMoney } from './utils/formatters.js'

const OFFLINE_KEY = 'fgc.offlineSessions'

// Collections à charger avant d'ouvrir un formulaire (listes déroulantes).
const modalResources = {
  project: ['donors', 'strategicAxes'],
  campaign: ['projects'],
  field: ['activities'],
  finance: ['projects'],
  production: ['products'],
  sale: ['products'],
  report: ['projects'],
}

const toNumber = (value) => (value === '' || value === undefined || value === null ? null : Number(value))
const orNull = (value) => (typeof value === 'string' ? (value.trim() === '' ? null : value.trim()) : value ?? null)

export default function App() {
  const [user, setUser] = useState(null)
  const [booting, setBooting] = useState(() => Boolean(getToken()))
  const [loginNotice, setLoginNotice] = useState('')
  // Sans session : vue d'ensemble publique, puis formulaire de connexion à la demande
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
    return <LoginPage key={loginNotice} notice={loginNotice} onBack={() => { setLoginNotice(''); setScreen('overview') }} onLogin={(me) => { setLoginNotice(''); setEntry('workspace'); setUser(me) }} />
  }
  return <Workspace key={user.id} user={user} initialPage={entry} onUserChange={setUser} onLogout={logout} />
}

// Vue d'ensemble consultable sans connexion (lecture seule)
function PublicOverview({ onEnter }) {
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
          <DashboardPage user={null} dashboard={overview?.dashboard} projects={projects} onNavigate={onEnter} onOpenModal={onEnter} />
        </div>
        <footer className="app-footer"><span>© 2026 Family Green Corporation</span><span>FGC Manager <i /> Vue publique</span></footer>
      </main>
      <ClockButton />
    </div>
  )
}

function Workspace({ user, initialPage = 'dashboard', onUserChange, onLogout }) {
  // Après connexion par « Accéder à l'espace de travail » : première page autorisée pour le rôle
  const [page, setPage] = useState(() => (initialPage === 'workspace'
    ? ['projects', 'campaigns', 'field', 'finance', 'reports'].find((id) => canAccess(user.role, id)) || 'dashboard'
    : initialPage))
  const [query, setQuery] = useState('')
  const [modal, setModal] = useState(null)
  const [selectedProject, setSelectedProject] = useState(null)
  const [toast, setToast] = useState(null)
  const [data, setData] = useState({})
  const [pending, setPending] = useState(0)
  const [budgetLines, setBudgetLines] = useState({})
  const [online, setOnline] = useState(true)
  const [offlineQueue, setOfflineQueue] = useState(() => {
    try {
      return JSON.parse(window.localStorage.getItem(OFFLINE_KEY) || '[]')
    } catch {
      return []
    }
  })
  const cache = useRef({})
  const loaded = useRef(new Set())

  const notify = useCallback((message, tone = 'success') => setToast({ message, tone }), [])

  useEffect(() => {
    if (!toast) return undefined
    const timer = window.setTimeout(() => setToast(null), 4500)
    return () => window.clearTimeout(timer)
  }, [toast])

  useEffect(() => {
    window.localStorage.setItem(OFFLINE_KEY, JSON.stringify(offlineQueue))
  }, [offlineQueue])

  // Charge les collections demandées (une seule fois, sauf si force) et renvoie le cache à jour.
  const load = useCallback(async (keys, force = false) => {
    const wanted = keys.filter((key) => force || !loaded.current.has(key))
    if (wanted.length === 0) return cache.current
    wanted.forEach((key) => loaded.current.add(key))
    setPending((count) => count + 1)
    const results = await Promise.allSettled(wanted.map((key) => loaders[key]()))
    setPending((count) => count - 1)
    let failure = null
    wanted.forEach((key, index) => {
      const result = results[index]
      if (result.status === 'fulfilled') {
        cache.current = { ...cache.current, [key]: result.value }
      } else {
        if (!(key in cache.current)) cache.current = { ...cache.current, [key]: emptyValue(key) }
        // 403 : le rôle n'a pas accès à cette collection, ce n'est pas une erreur à afficher.
        if (![401, 403].includes(result.reason?.status)) failure = result.reason
        if (result.reason?.status !== 403) loaded.current.delete(key)
      }
    })
    setData(cache.current)
    if (failure) setToast({ message: failure.message, tone: 'error' })
    return cache.current
  }, [])

  const reload = useCallback((...keys) => load(keys, true), [load])

  useEffect(() => {
    load([...pageResources[page], 'projects', 'notifications'])
  }, [page, load])

  useEffect(() => {
    const timer = window.setInterval(() => reload('notifications'), 60000)
    return () => window.clearInterval(timer)
  }, [reload])

  // Exécute une action sur l'API, recharge les données touchées et affiche le résultat.
  const perform = useCallback(async (action, message, keys = []) => {
    try {
      await action()
      if (keys.length) await reload(...keys)
      if (message) notify(message)
      return true
    } catch (exception) {
      notify(exception.message, 'error')
      return false
    }
  }, [notify, reload])

  async function openModal(type, initialValues = {}) {
    setModal({ type, initialValues })
    const current = await load(modalResources[type] || [])
    if (type === 'finance') {
      const projects = current.projects || []
      const budgets = await Promise.allSettled(projects.map((project) => api(`/projects/${project.id}/budget`)))
      setBudgetLines(Object.fromEntries(projects.map((project, index) => [project.id, budgets[index].status === 'fulfilled' ? budgets[index].value.lines : []])))
    }
  }

  async function saveRecord(type, values, context = {}) {
    if (type === 'project') {
      const project = await api('/projects', {
        method: 'POST',
        body: {
          title: values.title.trim(),
          totalBudget: values.totalBudget,
          startDate: values.startDate,
          endDate: values.endDate,
          region: values.region,
          donorId: toNumber(values.donorId),
          strategicAxisId: toNumber(values.strategicAxisId),
          description: orNull(values.description),
        },
      })
      if (values.status === 'in_progress') await api(`/projects/${project.id}/status`, { method: 'POST', body: { status: 'in_progress' } })
      await reload('projects', 'dashboard', 'donors')
      notify(`Le projet « ${project.title} » a été créé sous le code ${project.code}.`)
    } else if (type === 'campaign') {
      const activity = await api(`/projects/${values.projectId}/activities`, {
        method: 'POST',
        body: { title: values.title.trim(), plannedStartDate: values.plannedStartDate, plannedEndDate: orNull(values.plannedEndDate), description: orNull(values.description) },
      })
      await reload('activities', 'projects')
      notify(`L’activité « ${activity.title} » a été planifiée.`)
    } else if (type === 'field') {
      const session = {
        date: values.date,
        location: values.location.trim(),
        theme: orNull(values.theme),
        participantsCount: toNumber(values.participantsCount),
        region: values.region,
      }
      if (!online) {
        const activity = (data.activities || []).find((item) => String(item.id) === String(values.activityId))
        setOfflineQueue((queue) => [{ clientId: window.crypto.randomUUID(), activityId: Number(values.activityId), activityTitle: activity?.title || '', projectTitle: activity?.project.title || '', ...session }, ...queue])
        notify('Pas de réseau : la collecte est gardée sur cet appareil jusqu’à la synchronisation.')
        return
      }
      await api(`/activities/${values.activityId}/sessions`, { method: 'POST', body: session })
      await reload('sessions', 'activities', 'beneficiaryStats', 'dashboard')
      notify('La collecte terrain a été enregistrée.')
    } else if (type === 'finance') {
      if (values.type === 'revenue') {
        await api('/revenues', {
          method: 'POST',
          body: { projectId: Number(values.projectId), amount: values.amount, source: values.label.trim(), date: values.date, type: values.revenueType },
        })
        await reload('revenues', 'projects', 'dashboard')
        notify('La recette a été enregistrée.')
        return
      }
      const expense = await api('/expenses', {
        method: 'POST',
        body: { projectId: Number(values.projectId), budgetLineId: toNumber(values.budgetLineId), label: values.label.trim(), amount: values.amount, date: values.date },
      })
      let message = 'La dépense est enregistrée en brouillon. Ajoutez son justificatif pour la soumettre.'
      let tone = 'success'
      if (values.receipt) {
        try {
          await uploadReceiptAndSubmit(expense.id, values.receipt)
          message = 'La dépense a été soumise au Financier pour validation.'
        } catch (exception) {
          message = `La dépense est enregistrée en brouillon, mais le justificatif n’a pas pu être envoyé : ${exception.message}`
          tone = 'error'
        }
      }
      await reload('expenses', 'projects', 'dashboard')
      notify(message, tone)
    } else if (type === 'production') {
      await api('/agr/productions', {
        method: 'POST',
        body: { productId: Number(values.productId), quantity: values.quantity, date: values.date, zone: orNull(values.zone), productionCost: orNull(values.productionCost) },
      })
      await reload('products', 'agrStats', 'sales')
      notify('La production a été ajoutée au stock.')
    } else if (type === 'sale') {
      await api('/agr/sales', {
        method: 'POST',
        body: { productId: Number(values.productId), quantity: values.quantity, date: values.date, customer: orNull(values.customer), zone: orNull(values.zone) },
      })
      await reload('products', 'agrStats', 'sales')
      notify('La vente a été enregistrée et le stock mis à jour.')
    } else if (type === 'donor') {
      const donor = await api('/donors', {
        method: 'POST',
        body: { name: values.name.trim(), type: values.type, contactName: orNull(values.contactName), email: orNull(values.email), phone: orNull(values.phone), country: orNull(values.country) },
      })
      await reload('donors')
      notify(`${donor.name} a été ajouté aux partenaires.`)
    } else if (type === 'team') {
      const member = await api('/users', {
        method: 'POST',
        body: { firstName: values.firstName.trim(), lastName: values.lastName.trim(), email: values.email.trim(), role: values.role, region: values.region, phone: orNull(values.phone), avatar: values.avatar || null },
      })
      await reload('users')
      notify(`Le compte de ${member.fullName} a été créé. Son mot de passe temporaire lui a été envoyé par e-mail.`)
    } else if (type === 'memberEdit') {
      const member = await api(`/users/${context.id}`, {
        method: 'PATCH',
        body: { role: values.role, region: values.region, avatar: values.avatar || '' },
      })
      await reload('users')
      if (member.id === user.id) onUserChange(member)
      notify(`Le profil de ${member.fullName} a été mis à jour.`)
    } else if (type === 'report') {
      const report = await api('/reports', {
        method: 'POST',
        body: { type: values.type, projectId: toNumber(values.projectId), periodStart: values.periodStart, periodEnd: values.periodEnd, title: orNull(values.title) },
      })
      await reload('reports')
      notify(report.status === 'failed' ? 'La génération du rapport a échoué.' : `Le rapport « ${report.title} » a été lancé.`, report.status === 'failed' ? 'error' : 'success')
    }
  }

  async function uploadReceiptAndSubmit(expenseId, file) {
    const form = new FormData()
    form.append('file', file)
    await api(`/expenses/${expenseId}/receipt`, { method: 'POST', body: form })
    await api(`/expenses/${expenseId}/submit`, { method: 'POST' })
  }

  // Actions déclenchées depuis les pages
  const actions = {
    expense: (expense, action, payload) => {
      const keys = ['expenses', 'projects', 'dashboard']
      if (action === 'receipt') return perform(() => uploadReceiptAndSubmit(expense.id, payload), 'Justificatif ajouté : la dépense est soumise pour validation.', keys)
      if (action === 'submit') return perform(() => api(`/expenses/${expense.id}/submit`, { method: 'POST' }), 'La dépense est soumise pour validation.', keys)
      if (action === 'validate') return perform(() => api(`/expenses/${expense.id}/validate`, { method: 'POST' }), `Dépense validée : ${formatMoney(expense.amount)} imputés au budget.`, keys)
      if (action === 'reject') return perform(() => api(`/expenses/${expense.id}/reject`, { method: 'POST', body: { reason: payload } }), 'La dépense a été rejetée.', keys)
      if (action === 'download') return perform(() => downloadFile(`/attachments/${expense.receipt.id}/download`, expense.receipt.fileName))
      return Promise.resolve(false)
    },
    report: (report, action) => {
      if (action === 'download') return perform(() => downloadFile(`/reports/${report.id}/download`, `${report.title}.pdf`))
      if (action === 'export') return perform(() => downloadFile(`/reports/${report.id}/export`, `${report.title}.csv`))
      if (action === 'validate') return perform(() => api(`/reports/${report.id}/validate`, { method: 'POST' }), 'Le rapport est validé : il est maintenant visible par le bailleur.', ['reports'])
      if (action === 'regenerate') return perform(() => api(`/reports/${report.id}/regenerate`, { method: 'POST' }), 'Le rapport est en cours de régénération.', ['reports'])
      if (action === 'delete') return perform(() => api(`/reports/${report.id}`, { method: 'DELETE' }), 'Le rapport a été supprimé.', ['reports'])
      return Promise.resolve(false)
    },
    accountingExport: () => perform(() => downloadFile('/exports/accounting', 'export-comptable.csv'), 'L’export comptable a été téléchargé.'),
    donorAccess: (donor, grant) => perform(
      () => api(`/donors/${donor.id}/access`, { method: grant ? 'POST' : 'DELETE' }),
      grant ? `Accès ouvert pour ${donor.organization} : les identifiants ont été envoyés à ${donor.email}.` : `Accès suspendu pour ${donor.organization}.`,
      ['donors'],
    ),
    user: (member, action) => {
      if (action === 'toggle') return perform(() => api(`/users/${member.id}`, { method: 'PATCH', body: { active: !member.active } }), member.active ? `Le compte de ${member.name} est désactivé.` : `Le compte de ${member.name} est réactivé.`, ['users'])
      if (action === 'edit') return openModal('memberEdit', { id: member.id, avatar: member.avatar || '', role: member.roleCode, region: member.rawRegion || 'Yaoundé' })
      if (action === 'reset') return perform(() => api(`/users/${member.id}/reset-password`, { method: 'POST' }), `Un nouveau mot de passe temporaire a été envoyé à ${member.email}.`)
      return Promise.resolve(false)
    },
    profile: (values) => perform(async () => onUserChange(await api('/auth/me', { method: 'PATCH', body: values })), 'Votre profil a été mis à jour.'),
    password: (currentPassword, newPassword) => perform(() => api('/auth/password', { method: 'POST', body: { currentPassword, newPassword } }), 'Votre mot de passe a été modifié.'),
    readNotification: (id) => perform(() => api(`/notifications/${id}/read`, { method: 'POST' }), null, ['notifications']),
    readAllNotifications: () => perform(() => api('/notifications/read-all', { method: 'POST' }), 'Toutes les notifications sont marquées comme lues.', ['notifications']),
    synchronize: async () => {
      if (offlineQueue.length === 0) return
      try {
        const sessions = offlineQueue.map((item) => {
          const { activityTitle, projectTitle, ...payload } = item
          void activityTitle
          void projectTitle
          return payload
        })
        const result = await api('/sync', { method: 'POST', body: { sessions } })
        const failed = result.sessions.filter((item) => item.status === 'error')
        setOfflineQueue((queue) => queue.filter((item) => failed.some((error) => error.clientId === item.clientId)))
        await reload('sessions', 'activities', 'beneficiaryStats', 'dashboard')
        const done = result.sessions.length - failed.length
        if (failed.length) notify(`${done} collecte(s) synchronisée(s), ${failed.length} refusée(s) : ${failed[0].message}`, 'error')
        else notify(`${done} collecte${done > 1 ? 's' : ''} synchronisée${done > 1 ? 's' : ''}.`)
      } catch (exception) {
        notify(exception.message, 'error')
      }
    },
  }

  function handleNavigate(id) {
    if (!canAccess(user.role, id)) return
    setPage(id)
    setQuery('')
    setSelectedProject(null)
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }

  const sources = {
    projects: (data.projects || []).map((project) => ({ value: project.id, label: `${project.code} — ${project.name}` })),
    donors: (data.donors || []).map((donor) => ({ value: donor.id, label: donor.organization })),
    strategicAxes: (data.strategicAxes || []).map((axis) => ({ value: axis.id, label: axis.label })),
    activities: (data.activities || []).filter((activity) => activity.status !== 'cancelled').map((activity) => ({ value: activity.id, label: `${activity.title} — ${activity.project.code}` })),
    products: (data.products || []).filter((product) => product.active).map((product) => ({ value: product.id, label: `${product.name} (${product.stock.toLocaleString('fr-FR')} ${product.unit} en stock)` })),
    budgetLines: (values) => (budgetLines[values.projectId] || []).map((line) => ({ value: line.id, label: `${line.category} — reste ${formatMoney(line.variance)}` })),
  }

  function renderPage() {
    const shared = { query, onOpenModal: openModal, user, notify }
    const list = (key) => data[key] || []
    switch (page) {
      case 'projects':
        return <ProjectsPage {...shared} projects={list('projects')} onProjectSelect={setSelectedProject} />
      case 'campaigns':
        return <CampaignsPage {...shared} activities={list('activities')} sessions={list('sessions')} beneficiaries={data.beneficiaries} stats={data.beneficiaryStats} />
      case 'field':
        return <FieldCollectionPage {...shared} sessions={list('sessions')} queue={offlineQueue} online={online} onToggleOnline={() => { setOnline((value) => !value); notify(online ? 'Mode hors connexion activé : les collectes restent sur cet appareil.' : 'Connexion rétablie.') }} onSynchronize={actions.synchronize} />
      case 'finance':
        return <FinancePage {...shared} projects={list('projects')} expenses={list('expenses')} revenues={list('revenues')} onExpenseAction={actions.expense} onAccountingExport={actions.accountingExport} />
      case 'bioferna':
        return <BiofernaPage {...shared} products={list('products')} sales={list('sales')} stats={data.agrStats} />
      case 'reports':
        return <ReportsPage {...shared} reports={list('reports')} dashboard={data.dashboard} projects={list('projects')} onReportAction={actions.report} />
      case 'donors':
        return <DonorsPage {...shared} donors={list('donors')} projects={list('projects')} reports={list('reports')} onAccess={actions.donorAccess} />
      case 'team':
        return <TeamPage {...shared} team={list('users')} onUserAction={actions.user} />
      case 'history':
        return <HistoryPage {...shared} team={list('users')} />
      case 'settings':
        return <SettingsPage {...shared} onSaveProfile={actions.profile} onChangePassword={actions.password} />
      default:
        return <DashboardPage user={user} dashboard={data.dashboard} projects={list('projects')} onNavigate={handleNavigate} />
    }
  }

  const activeActivities = (data.activities || []).filter((activity) => activity.status === 'in_progress').length

  return (
    <div className={`app-shell ${page === 'dashboard' ? 'app-shell-home' : 'app-shell-workspace'}`}>
      {pending > 0 && <div className="loading-bar" role="progressbar" aria-label="Chargement des données" />}
      <Topbar
        user={user}
        activePage={page}
        projects={data.projects || []}
        badges={{ campaigns: activeActivities || null }}
        query={query}
        setQuery={setQuery}
        onNavigate={handleNavigate}
        onLogout={onLogout}
      />
      <main className="main-content">
        <div className="main-content-inner">{renderPage()}</div>
        <footer className="app-footer"><span>© 2026 Family Green Corporation</span><span>FGC Manager</span></footer>
      </main>
      {modal && <ActionModal key={modal.type} type={modal.type} initialValues={modal.initialValues} sources={sources} onClose={() => setModal(null)} onSave={(values) => saveRecord(modal.type, values, modal.initialValues)} />}
      {selectedProject && <ProjectDetails project={selectedProject} user={user} onClose={() => setSelectedProject(null)} onOpenFinance={() => { const projectId = selectedProject.id; setSelectedProject(null); openModal('finance', { projectId }) }} />}
      <ClockButton
        notifications={data.notifications || { items: [], meta: { unreadCount: 0 } }}
        role={user.role}
        onReadNotification={actions.readNotification}
        onReadAll={actions.readAllNotifications}
        onNavigate={handleNavigate}
      />
      {toast && (
        <div className={`toast-message ${toast.tone === 'error' ? 'toast-error' : ''}`} role={toast.tone === 'error' ? 'alert' : 'status'}>
          <span>{toast.tone === 'error' ? <AlertCircle size={17} /> : <Check size={17} />}</span>
          {toast.message}
          <button aria-label="Fermer la notification" onClick={() => setToast(null)}><X size={15} /></button>
        </div>
      )}
    </div>
  )
}
