import { useCallback, useEffect, useState } from 'react'
import { api } from '../api/client.js'
import { canAccess } from '../api/labels.js'
import { pageResources } from '../api/resources.js'
import { ClockButton, Topbar } from '../components/Layout.jsx'
import { ActionModal } from '../components/ui.jsx'
import DashboardPage from '../pages/DashboardPage.jsx'
import { BiofernaPage, FinancePage } from '../pages/FinancePages.jsx'
import HistoryPage from '../pages/HistoryPage.jsx'
import { DonorsPage, ReportsPage, SettingsPage, TeamPage } from '../pages/OrganizationPages.jsx'
import { CampaignsPage, FieldCollectionPage, ProjectDetails, ProjectsPage } from '../pages/OperationsPages.jsx'
import { formatMoney } from '../utils/formatters.js'
import createActions from './createActions.js'
import saveRecord from './saveRecord.js'
import Toast from './Toast.jsx'
import useOfflineQueue from './useOfflineQueue.js'
import useResources from './useResources.js'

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

// Pages ouvertes après « Accéder à l'espace de travail » : la première autorisée pour le rôle.
const workspaceEntries = ['projects', 'campaigns', 'field', 'finance', 'reports']

// Options des listes déroulantes des formulaires, construites à partir des données chargées.
function buildSources(data, budgetLines) {
  return {
    projects: (data.projects || []).map((project) => ({ value: project.id, label: `${project.code} — ${project.name}` })),
    donors: (data.donors || []).map((donor) => ({ value: donor.id, label: donor.organization })),
    strategicAxes: (data.strategicAxes || []).map((axis) => ({ value: axis.id, label: axis.label })),
    activities: (data.activities || []).filter((activity) => activity.status !== 'cancelled').map((activity) => ({ value: activity.id, label: `${activity.title} — ${activity.project.code}` })),
    products: (data.products || []).filter((product) => product.active).map((product) => ({ value: product.id, label: `${product.name} (${product.stock.toLocaleString('fr-FR')} ${product.unit} en stock)` })),
    budgetLines: (values) => (budgetLines[values.projectId] || []).map((line) => ({ value: line.id, label: `${line.category} — reste ${formatMoney(line.variance)}` })),
  }
}

export default function Workspace({ user, initialPage = 'dashboard', onUserChange, onLogout }) {
  const [page, setPage] = useState(() => (initialPage === 'workspace'
    ? workspaceEntries.find((id) => canAccess(user.role, id)) || 'dashboard'
    : initialPage))
  const [query, setQuery] = useState('')
  const [modal, setModal] = useState(null)
  const [selectedProject, setSelectedProject] = useState(null)
  const [toast, setToast] = useState(null)
  const [budgetLines, setBudgetLines] = useState({})
  const [online, setOnline] = useState(true)
  const [offlineQueue, setOfflineQueue] = useOfflineQueue()

  const notify = useCallback((message, tone = 'success') => setToast({ message, tone }), [])
  const showError = useCallback((error) => notify(error.message, 'error'), [notify])
  const { data, pending, load, reload } = useResources(showError)

  useEffect(() => {
    if (!toast) return undefined
    const timer = window.setTimeout(() => setToast(null), 4500)
    return () => window.clearTimeout(timer)
  }, [toast])

  useEffect(() => {
    load([...pageResources[page], 'projects', 'notifications'])
  }, [page, load])

  // Les notifications sont rafraîchies chaque minute.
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

  function handleNavigate(id) {
    if (!canAccess(user.role, id)) return
    setPage(id)
    setQuery('')
    setSelectedProject(null)
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }

  const actions = createActions({ perform, reload, notify, openModal, onUserChange, offlineQueue, setOfflineQueue })
  const saveContext = {
    reload,
    notify,
    user,
    onUserChange,
    online,
    activities: data.activities || [],
    queueOffline: (entry) => setOfflineQueue((queue) => [entry, ...queue]),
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
      {modal && (
        <ActionModal
          key={modal.type}
          type={modal.type}
          initialValues={modal.initialValues}
          sources={buildSources(data, budgetLines)}
          onClose={() => setModal(null)}
          onSave={(values) => saveRecord(modal.type, values, saveContext, modal.initialValues)}
        />
      )}
      {selectedProject && <ProjectDetails project={selectedProject} user={user} onClose={() => setSelectedProject(null)} onOpenFinance={() => { const projectId = selectedProject.id; setSelectedProject(null); openModal('finance', { projectId }) }} />}
      <ClockButton
        notifications={data.notifications || { items: [], meta: { unreadCount: 0 } }}
        role={user.role}
        onReadNotification={actions.readNotification}
        onReadAll={actions.readAllNotifications}
        onNavigate={handleNavigate}
      />
      <Toast toast={toast} onClose={() => setToast(null)} />
    </div>
  )
}
