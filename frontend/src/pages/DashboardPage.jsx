import { ArrowRight, ArrowUpRight, CalendarDays, Download, FolderKanban, Leaf, LogIn, MapPin, Plus, UsersRound, Wallet } from 'lucide-react'
import { auditLabels, canAccess } from '../api/labels.js'
import { Panel, PanelHeading, ProgressBar, StatCard, StatusPill } from '../components/ui.jsx'
import { formatMoney } from '../utils/formatters.js'

const monthNames = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc']
const compact = (value) => new Intl.NumberFormat('fr-FR', { notation: 'compact', maximumFractionDigits: 1 }).format(Number(value) || 0)
const number = (value) => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 }).format(Number(value) || 0)


function MonthlyChart({ months }) {
  const width = 660
  const values = months.map((item) => item.participants)
  const max = Math.max(...values, 1)
  const step = 600 / Math.max(months.length - 1, 1)
  const x = (index) => 38 + (index * step)
  const y = (value) => 180 - ((value / max) * 145)
  const points = months.map((item, index) => `${x(index)},${y(item.participants)}`).join(' ')
  const areaPath = months.length ? `M ${x(0)} ${y(values[0])} L ${months.map((item, index) => `${x(index)} ${y(item.participants)}`).join(' L ')} L ${x(months.length - 1)} 188 L ${x(0)} 188 Z` : ''
  const totalSessions = months.reduce((sum, item) => sum + item.sessions, 0)
  const totalParticipants = values.reduce((sum, value) => sum + value, 0)

  return (
    <div className="chart-wrap">
      <div className="chart-summary"><strong>{number(totalParticipants)}</strong><span>participants sur {totalSessions} session{totalSessions > 1 ? 's' : ''} terrain</span><em><ArrowUpRight size={14} /> 12 derniers mois</em></div>
      <svg className="activity-chart" viewBox={`0 0 ${width} 220`} role="img" aria-label="Participants aux sessions terrain par mois">
        <defs>
          <linearGradient id="activity-fill" x1="0" x2="0" y1="0" y2="1">
            <stop offset="0%" stopColor="#629d58" stopOpacity=".22" />
            <stop offset="100%" stopColor="#629d58" stopOpacity="0" />
          </linearGradient>
        </defs>
        {[35, 83, 131, 179].map((line) => <line key={line} x1="30" x2="640" y1={line} y2={line} className="chart-grid" />)}
        {areaPath && <path d={areaPath} fill="url(#activity-fill)" />}
        <polyline points={points} fill="none" className="chart-main-line" />
        {months.map((item, index) => (
          <g key={item.month}>
            <circle cx={x(index)} cy={y(item.participants)} r="4" className="chart-point"><title>{`${item.participants} participants · ${item.sessions} session(s)`}</title></circle>
            <text x={x(index)} y="207" textAnchor="middle" className="chart-label">{monthNames[Number(item.month.slice(5, 7)) - 1]}</text>
          </g>
        ))}
      </svg>
      <div className="chart-legend"><span><i className="legend-dot legend-main" />Participants aux sessions terrain</span></div>
    </div>
  )
}

function ProjectProgress({ project, onClick }) {
  return (
    <button className="project-progress-row" onClick={onClick}>
      <span className={`project-mark mark-${project.color}`}>{project.name.slice(0, 1)}</span>
      <span className="project-progress-name"><strong>{project.name}</strong><small>{project.code} <i /> {project.region}</small></span>
      <span className="project-progress-bar"><ProgressBar value={project.progress} color={project.color} /><small>{project.progress}%</small></span>
      <span className="project-progress-budget"><strong>{formatMoney(project.spent)}</strong><small>sur {formatMoney(project.budget)}</small></span>
      <StatusPill>{project.status}</StatusPill>
    </button>
  )
}

export default function DashboardPage({ user, dashboard, projects, auditLogs = [], onNavigate, onOpenModal }) {
  const stats = dashboard || {}
  const people = stats.beneficiaries || {}
  const budget = stats.budget || {}
  const hectares = (stats.environmentalIndicators || []).find((item) => item.unit === 'ha')
  // Sans utilisateur : vue d'ensemble publique, en lecture seule
  const role = user?.role
  const canCreateProject = ['admin', 'chef_projet'].includes(role)
  const canRecordFinance = canAccess(role, 'finance')
  const firstPage = ['projects', 'campaigns', 'field', 'finance', 'reports'].find((page) => canAccess(role, page)) || 'projects'

  return (
    <div className="page-content dashboard-page">
      <div className="welcome-strip">
        <div className="welcome-icon"><Leaf size={24} /></div>
        {user
          ? <div><strong>Bonjour {user.firstName} <span>☀</span></strong><p>Votre impact grandit chaque jour. Voici le résumé de vos activités.</p></div>
          : <div><strong>Bienvenue sur FGC Manager</strong><p>Les résultats de la Family Green Corporation, mis à jour en temps réel.</p></div>}
        <div className="welcome-date"><CalendarDays size={15} /> Données consolidées en temps réel</div>
        <button className="button button-primary workspace-enter" onClick={() => onNavigate(firstPage)}>
          Accéder à l’espace de travail {user ? <ArrowRight size={17} /> : <LogIn size={17} />}
        </button>
      </div>

      <div className="stats-grid">
        <StatCard icon={FolderKanban} label="Projets actifs" value={String(stats.projects?.active ?? 0).padStart(2, '0')} note={`sur ${stats.projects?.total ?? 0} projets au total`} tone="green" />
        <StatCard icon={UsersRound} label="Bénéficiaires touchés" value={number(people.peopleReached)} note={`dont ${number(people.womenShare)}% de femmes`} trend={`${people.regionsCovered ?? 0} région(s)`} tone="orange" />
        <StatCard icon={Wallet} label="Budget exécuté" value={formatMoney(budget.spent)} note={`sur ${formatMoney(budget.total)}`} trend={`${number(budget.consumptionRate)}% du budget`} tone="blue" />
        <StatCard icon={Leaf} label="Hectares reboisés" value={`${number(stats.hectaresReforested)} ha`} note={hectares ? `objectif : ${number(hectares.target)} ha` : 'indicateur à définir'} trend={hectares ? `${number(hectares.rate)}% atteint` : undefined} tone="purple" />
      </div>

      <div className="dashboard-main-grid">
        <Panel className="activity-panel">
          <PanelHeading title="Activités terrain" detail="Participants aux sessions enregistrées, mois par mois" />
          <MonthlyChart months={stats.monthlySessions || []} />
        </Panel>
        <Panel className="impact-panel">
          <PanelHeading title="Impact environnemental" detail="Résultats cumulés de vos projets" />
          <div className="impact-orbit">
            <div className="orbit-ring orbit-ring-outer" />
            <div className="orbit-ring orbit-ring-inner" />
            <div className="orbit-center"><Leaf size={22} /><strong>FGC</strong><small>IMPACT</small></div>
            <span className="orbit-bubble bubble-one"><span className="mini-tree">♧</span> <strong>{number(stats.hectaresReforested)}</strong><small>ha reboisés</small></span>
            <span className="orbit-bubble bubble-two"><UsersRound size={16} /><strong>{number(people.peopleReached)}</strong><small>bénéficiaires</small></span>
            <span className="orbit-bubble bubble-three"><span className="carbon-symbol">AGR</span><strong>{compact(stats.agr?.revenue)}</strong><small>FCFA de ventes</small></span>
          </div>
          <div className="impact-foot"><span><i className="impact-indicator" /> {(stats.environmentalIndicators || []).length} indicateur(s) environnemental(aux) suivi(s)</span>{canAccess(role, 'reports') && <button onClick={() => onNavigate('reports')}>Voir les indicateurs <ArrowRight size={14} /></button>}</div>
        </Panel>
      </div>

      <div className="dashboard-lower-grid">
        <Panel className="projects-panel">
          <PanelHeading
            title="Projets"
            detail="Vue rapide de votre portefeuille"
            action={user && <button className="text-action" onClick={() => onNavigate('projects')}>Tous les projets <ArrowRight size={15} /></button>}
          />
          <div className="project-progress-list">
            {projects.slice(0, 4).map((project) => (
              <ProjectProgress key={project.id} project={project} onClick={user ? () => onNavigate('projects') : undefined} />
            ))}
            {projects.length === 0 && <p className="muted-note">Aucun projet pour le moment.</p>}
          </div>
          {canCreateProject && <button className="add-project-row" onClick={() => onOpenModal('project')}><Plus size={16} /> Ajouter un projet</button>}
        </Panel>
        {!user && (
          <Panel className="activity-feed-panel">
            <PanelHeading title="Présence régionale" detail="Projets et budgets par région" />
            <div className="activity-feed">
              {(stats.regions || []).map((item) => (
                <div className="feed-item" key={item.region || 'none'}>
                  <span className="feed-avatar feed-green"><MapPin size={16} /></span>
                  <span className="feed-copy"><strong>{item.region || 'Région non précisée'}</strong><small>{item.projects} projet{item.projects > 1 ? 's' : ''}</small><em>{formatMoney(item.budget)}</em></span>
                </div>
              ))}
            </div>
            <button className="feed-footer" onClick={() => onNavigate(firstPage)}>Se connecter pour voir le détail <ArrowRight size={14} /></button>
          </Panel>
        )}
        {user && <Panel className="activity-feed-panel">
          <PanelHeading title="Activité récente" detail={role === 'admin' ? 'Le journal des dernières actions' : 'Les points qui demandent votre attention'} />
          <div className="activity-feed">
            {auditLogs.map((item) => (
              <div className="feed-item" key={item.id}>
                <span className="feed-avatar feed-green">{item.user?.initials || 'FGC'}</span>
                <span className="feed-copy"><strong>{auditLabels[item.action] || item.action}</strong><small>{item.user?.fullName || 'Système'}</small><em>{new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(item.createdAt))}</em></span>
                <span className="feed-status-dot" />
              </div>
            ))}
            {auditLogs.length === 0 && stats.pendingExpenses && (
              <div className="feed-item">
                <span className="feed-avatar feed-orange">€</span>
                <span className="feed-copy"><strong>{stats.pendingExpenses.submitted} dépense(s) en attente de validation</strong><small>{formatMoney(stats.pendingExpenses.amount)} au total</small></span>
                <span className="feed-status-dot" />
              </div>
            )}
          </div>
          {canAccess(role, 'history')
            ? <button className="feed-footer" onClick={() => onNavigate('history')}>Voir l’historique des connexions <ArrowRight size={14} /></button>
            : canAccess(role, 'field') && <button className="feed-footer" onClick={() => onNavigate('field')}>Ouvrir la collecte terrain <ArrowRight size={14} /></button>}
        </Panel>}
      </div>

      {canRecordFinance && (
        <div className="dashboard-footer-note">
          <button onClick={() => onOpenModal('finance')}><Download size={15} /> Saisir une opération financière</button>
        </div>
      )}
    </div>
  )
}
