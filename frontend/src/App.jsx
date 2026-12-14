import { useEffect, useState } from 'react'
import { Check, X } from 'lucide-react'
import { ClockButton, Topbar } from './components/Layout.jsx'
import { ActionModal } from './components/ui.jsx'
import { initialCampaigns, initialDonors, initialFieldEntries, initialProducts, initialProjects, initialTeam, initialTransactions} from './data/mockData.js'
import DashboardPage from './pages/DashboardPage.jsx'
import { BiofernaPage, FinancePage } from './pages/FinancePages.jsx'
import { DonorsPage, ReportsPage, SettingsPage, TeamPage } from './pages/OrganizationPages.jsx'
import { CampaignsPage, FieldCollectionPage, ProjectDetails, ProjectsPage } from './pages/OperationsPages.jsx'

const initialState = {
  projects: initialProjects,
  campaigns: initialCampaigns,
  transactions: initialTransactions,
  products: initialProducts,
  donors: initialDonors,
  team: initialTeam,
  fieldEntries: initialFieldEntries,
}

function nextId(prefix, rows) {
  const max = rows.reduce((value, row) => {
    const number = Number(row.id.split('-').pop())
    return Number.isFinite(number) ? Math.max(value, number) : value
  }, 0)
  return `${prefix}-${String(max + 1).padStart(3, '0')}`
}

function initials(name) {
  return name.trim().split(/\s+/).slice(0, 2).map((part) => part[0]?.toLocaleUpperCase('fr') || '').join('')
}

export default function App() {
  const [page, setPage] = useState('dashboard')
  const [query, setQuery] = useState('')
  const [modal, setModal] = useState(null)
  const [selectedProject, setSelectedProject] = useState(null)
  const [toast, setToast] = useState('')
  const [data, setData] = useState(initialState)

  useEffect(() => {
    if (!toast) return undefined
    const timer = window.setTimeout(() => setToast(''), 3500)
    return () => window.clearTimeout(timer)
  }, [toast])

  function notify(message) {
    setToast(message)
  }

  function saveRecord(type, values) {
    const today = new Date().toISOString().slice(0, 10)
    if (type === 'project') {
      const project = {
        id: nextId('FGC', data.projects),
        name: values.name.trim(),
        donor: values.donor.trim(),
        region: values.region,
        budget: Number(values.budget),
        spent: 0,
        progress: 0,
        status: values.status,
        endDate: values.endDate,
        beneficiaries: 0,
        icon: 'tree',
        color: ['green', 'blue', 'orange', 'purple'][data.projects.length % 4],
      }
      setData((current) => ({ ...current, projects: [project, ...current.projects] }))
      notify(`Le projet « ${project.name} » a été ajouté.`)
    } else if (type === 'campaign') {
      const campaign = {
        id: nextId('CAM', data.campaigns),
        name: values.name.trim(),
        type: values.type,
        region: values.region,
        date: values.date || today,
        beneficiaries: Number(values.beneficiaries),
        sessions: 1,
        status: 'Planifiée',
      }
      setData((current) => ({ ...current, campaigns: [campaign, ...current.campaigns] }))
      notify(`La campagne « ${campaign.name} » a été planifiée.`)
    } else if (type === 'finance') {
      const transaction = {
        id: nextId('TR', data.transactions),
        label: values.label.trim(),
        type: values.type,
        project: values.project,
        category: values.category,
        amount: Number(values.amount),
        date: values.date || today,
        status: 'À vérifier',
      }
      setData((current) => ({
        ...current,
        transactions: [transaction, ...current.transactions],
        projects: transaction.type === 'Dépense'
          ? current.projects.map((project) => project.id === transaction.project ? { ...project, spent: Number(project.spent) + transaction.amount } : project)
          : current.projects,
      }))
      notify('L’opération a été enregistrée et attend sa validation.')
    } else if (type === 'field') {
      const entry = {
        id: nextId('COL', data.fieldEntries),
        project: values.project,
        location: values.location.trim(),
        date: values.date || today,
        beneficiaries: Number(values.beneficiaries),
        women: Number(values.women || 0),
        photos: 0,
        status: 'À synchroniser',
      }
      setData((current) => ({ ...current, fieldEntries: [entry, ...current.fieldEntries] }))
      notify('La collecte est enregistrée en attente de synchronisation.')
    } else if (type === 'production') {
      const amount = Number(values.quantity)
      setData((current) => ({
        ...current,
        products: current.products.map((product) => product.id === values.productId ? { ...product, stock: Number(product.stock) + amount } : product),
      }))
      notify('La production a été ajoutée au stock.')
    } else if (type === 'sale') {
      const product = data.products.find((item) => item.id === values.productId)
      const amount = Number(values.quantity)
      if (!product || amount > product.stock) {
        notify('Le stock disponible est insuffisant pour enregistrer cette vente.')
        return false
      }
      const transaction = {
        id: nextId('TR', data.transactions),
        label: `Vente BioFerNa — ${values.buyer.trim()}`,
        project: 'AGR-BFN',
        category: 'Vente',
        type: 'Recette',
        amount: Number(product.price) * amount,
        date: values.date || today,
        status: 'Validée',
      }
      setData((current) => ({
        ...current,
        products: current.products.map((item) => item.id === product.id ? { ...item, stock: Number(item.stock) - amount } : item),
        transactions: [transaction, ...current.transactions],
      }))
      notify('La vente a été enregistrée et le stock mis à jour.')
    } else if (type === 'donor') {
      const donor = {
        id: nextId('BAI', data.donors),
        organization: values.organization.trim(),
        contact: values.contact.trim(),
        email: values.email.trim(),
        projects: 1,
        project: values.project,
        access: 'À inviter',
        reports: 0,
        color: ['green', 'blue', 'orange', 'purple'][data.donors.length % 4],
      }
      setData((current) => ({ ...current, donors: [donor, ...current.donors] }))
      notify(`${donor.organization} a été ajouté aux partenaires.`)
    } else if (type === 'team') {
      const member = {
        id: nextId('USR', data.team),
        name: values.name.trim(),
        email: values.email.trim(),
        role: values.role,
        region: values.region,
        initials: initials(values.name),
        color: ['blue', 'orange', 'purple', 'pink'][data.team.length % 4],
        status: 'Actif',
      }
      setData((current) => ({ ...current, team: [member, ...current.team] }))
      notify(`${member.name} a été ajouté à l’équipe.`)
    }
    return true
  }

  function openModal(type) {
    setModal(type)
  }

  function handleNavigate(id) {
    setPage(id)
    setQuery('')
    setSelectedProject(null)
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }

  function renderPage() {
    const shared = { query, onOpenModal: openModal }
    switch (page) {
      case 'projects':
        return <ProjectsPage {...shared} projects={data.projects} onProjectSelect={setSelectedProject} />
      case 'campaigns':
        return <CampaignsPage {...shared} campaigns={data.campaigns} />
      case 'field':
        return <FieldCollectionPage {...shared} entries={data.fieldEntries} onEntriesChange={(update) => setData((current) => ({ ...current, fieldEntries: update(current.fieldEntries) }))} projects={data.projects} notify={notify} />
      case 'finance':
        return <FinancePage {...shared} projects={data.projects} transactions={data.transactions} />
      case 'bioferna':
        return <BiofernaPage {...shared} products={data.products} transactions={data.transactions} />
      case 'reports':
        return <ReportsPage {...shared} projects={data.projects} transactions={data.transactions} notify={notify} />
      case 'donors':
        return <DonorsPage {...shared} donors={data.donors} projects={data.projects} onDonorsChange={(update) => setData((current) => ({ ...current, donors: update(current.donors) }))} notify={notify} />
      case 'team':
        return <TeamPage {...shared} team={data.team} notify={notify} />
      case 'settings':
        return <SettingsPage notify={notify} />
      default:
        return <DashboardPage projects={data.projects} transactions={data.transactions} onNavigate={handleNavigate} onOpenModal={openModal} />
    }
  }

  return (
    <div className="app-shell">
      <Topbar activePage={page} projects={data.projects} query={query} setQuery={setQuery} onNavigate={handleNavigate} onNotify={notify} />
      <main className="main-content">
        <div className="main-content-inner">{renderPage()}</div>
        <footer className="app-footer"><span>© 2026 Family Green Corporation</span><span>FGC Manager <i /> Interface de démonstration</span></footer>
      </main>
      {modal && <ActionModal key={modal} type={modal} projects={data.projects} products={data.products} onClose={() => setModal(null)} onSave={(values) => saveRecord(modal, values)} />}
      {selectedProject && <ProjectDetails project={selectedProject} onClose={() => setSelectedProject(null)} onOpenFinance={() => { setSelectedProject(null); setModal('finance') }} />}
      <ClockButton />
      {toast && <div className="toast-message" role="status"><span><Check size={17} /></span>{toast}<button aria-label="Fermer la notification" onClick={() => setToast('')}><X size={15} /></button></div>}
    </div>
  )
}
