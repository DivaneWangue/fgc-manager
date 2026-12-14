import { ArrowRight, ArrowUpRight, CalendarDays, Download, FolderKanban, Leaf, Plus, UsersRound, Wallet } from 'lucide-react'
import { monthlyActivity, recentActivity } from '../data/mockData.js'
import { Panel, PanelHeading, ProgressBar, StatCard, StatusPill } from '../components/ui.jsx'
import { formatMoney } from '../utils/formatters.js'

function MonthlyChart() {
  const width = 660
  const height = 220
  const x = (index) => 38 + (index * 84)
  const y = (value) => 180 - (value * 1.48)
  const actualPoints = monthlyActivity.map((item, index) => `${x(index)},${y(item.actual)}`).join(' ')
  const targetPoints = monthlyActivity.map((item, index) => `${x(index)},${y(item.target)}`).join(' ')
  const areaPath = `M ${x(0)} ${y(monthlyActivity[0].actual)} L ${monthlyActivity.map((item, index) => `${x(index)} ${y(item.actual)}`).join(' L ')} L ${x(monthlyActivity.length - 1)} 188 L ${x(0)} 188 Z`

  return (
    <div className="chart-wrap">
      <div className="chart-summary"><strong>68%</strong><span>des objectifs annuels réalisés</span><em><ArrowUpRight size={14} /> +12,8%</em></div>
      <svg className="activity-chart" viewBox={`0 0 ${width} ${height}`} role="img" aria-label="Progression mensuelle des activités">
        <defs>
          <linearGradient id="activity-fill" x1="0" x2="0" y1="0" y2="1">
            <stop offset="0%" stopColor="#629d58" stopOpacity=".22" />
            <stop offset="100%" stopColor="#629d58" stopOpacity="0" />
          </linearGradient>
        </defs>
        {[35, 83, 131, 179].map((line) => <line key={line} x1="30" x2="640" y1={line} y2={line} className="chart-grid" />)}
        <path d={areaPath} fill="url(#activity-fill)" />
        <polyline points={targetPoints} fill="none" className="chart-target-line" />
        <polyline points={actualPoints} fill="none" className="chart-main-line" />
        {monthlyActivity.map((item, index) => (
          <g key={item.month}>
            <circle cx={x(index)} cy={y(item.actual)} r="4" className="chart-point" />
            <text x={x(index)} y="207" textAnchor="middle" className="chart-label">{item.month}</text>
          </g>
        ))}
      </svg>
      <div className="chart-legend"><span><i className="legend-dot legend-main" />Activités réalisées</span><span><i className="legend-dot legend-target" />Objectif mensuel</span></div>
    </div>
  )
}

function ProjectProgress({ project, onClick }) {
  return (
    <button className="project-progress-row" onClick={onClick}>
      <span className={`project-mark mark-${project.color}`}>{project.name.slice(0, 1)}</span>
      <span className="project-progress-name"><strong>{project.name}</strong><small>{project.id} <i /> {project.region}</small></span>
      <span className="project-progress-bar"><ProgressBar value={project.progress} color={project.color} /><small>{project.progress}%</small></span>
      <span className="project-progress-budget"><strong>{formatMoney(project.spent)}</strong><small>sur {formatMoney(project.budget)}</small></span>
      <StatusPill>{project.status}</StatusPill>
    </button>
  )
}

export default function DashboardPage({ projects, transactions, onNavigate, onOpenModal }) {
  const totalBudget = projects.reduce((sum, project) => sum + Number(project.budget), 0)
  const spent = projects.reduce((sum, project) => sum + Number(project.spent), 0)
  const beneficiaries = projects.reduce((sum, project) => sum + Number(project.beneficiaries || 0), 0)
  const activeProjects = projects.filter((project) => project.status !== 'Terminé').length

  return (
    <div className="page-content dashboard-page">
      <div className="welcome-strip">
        <div className="welcome-icon"><Leaf size={24} /></div>
        <div><strong>Bonjour Marie-Claire <span>☀</span></strong><p>Votre impact grandit chaque jour. Voici le résumé de vos activités.</p></div>
        <div className="welcome-date"><CalendarDays size={15} /> Période : janvier — juin 2026</div>
      </div>

      <div className="stats-grid">
        <StatCard icon={FolderKanban} label="Projets actifs" value={String(activeProjects).padStart(2, '0')} note={`sur ${projects.length} projets au total`} trend="+2 ce mois" tone="green" />
        <StatCard icon={UsersRound} label="Bénéficiaires touchés" value={new Intl.NumberFormat('fr-FR').format(beneficiaries)} note="dans toutes les régions" trend="+18,4%" tone="orange" />
        <StatCard icon={Wallet} label="Budget exécuté" value={formatMoney(spent)} note={`sur ${formatMoney(totalBudget)}`} trend={`${Math.round((spent / Math.max(totalBudget, 1)) * 100)}% du budget`} tone="blue" />
        <StatCard icon={Leaf} label="Hectares reboisés" value="128,6 ha" note="objectif annuel : 180 ha" trend="+24,2 ha" tone="purple" />
      </div>

      <div className="dashboard-main-grid">
        <Panel className="activity-panel">
          <PanelHeading
            title="Avancement des activités"
            detail="Suivi de la réalisation des objectifs sur l’année"
            action={<button className="period-select"><CalendarDays size={15} /> 2026 <span>⌄</span></button>}
          />
          <MonthlyChart />
        </Panel>
        <Panel className="impact-panel">
          <PanelHeading title="Impact environnemental" detail="Résultats cumulés de vos projets" action={<button className="more-button" aria-label="Options">•••</button>} />
          <div className="impact-orbit">
            <div className="orbit-ring orbit-ring-outer" />
            <div className="orbit-ring orbit-ring-inner" />
            <div className="orbit-center"><Leaf size={22} /><strong>FGC</strong><small>IMPACT</small></div>
            <span className="orbit-bubble bubble-one"><TreePineIcon /> <strong>8 420</strong><small>arbres plantés</small></span>
            <span className="orbit-bubble bubble-two"><UsersRound size={16} /><strong>4 806</strong><small>bénéficiaires</small></span>
            <span className="orbit-bubble bubble-three"><span className="carbon-symbol">CO₂</span><strong>36,2 t</strong><small>carbone séquestré</small></span>
          </div>
          <div className="impact-foot"><span><i className="impact-indicator" /> Indicateurs mis à jour le 17 juin</span><button onClick={() => onNavigate('reports')}>Voir les indicateurs <ArrowRight size={14} /></button></div>
        </Panel>
      </div>

      <div className="dashboard-lower-grid">
        <Panel className="projects-panel">
          <PanelHeading
            title="Projets en cours"
            detail="Vue rapide de votre portefeuille"
            action={<button className="text-action" onClick={() => onNavigate('projects')}>Tous les projets <ArrowRight size={15} /></button>}
          />
          <div className="project-progress-list">
            {projects.slice(0, 4).map((project) => (
              <ProjectProgress key={project.id} project={project} onClick={() => onNavigate('projects')} />
            ))}
          </div>
          <button className="add-project-row" onClick={() => onOpenModal('project')}><Plus size={16} /> Ajouter un projet</button>
        </Panel>
        <Panel className="activity-feed-panel">
          <PanelHeading
            title="Activité récente"
            detail="Les dernières actions de votre équipe"
            action={<button className="more-button" aria-label="Plus d’activités">•••</button>}
          />
          <div className="activity-feed">
            {recentActivity.map((item) => (
              <div className="feed-item" key={item.id}>
                <span className={`feed-avatar feed-${item.color}`}>{item.initials}</span>
                <span className="feed-copy"><strong>{item.title}</strong><small>{item.detail}</small><em>{item.time}</em></span>
                <span className="feed-status-dot" />
              </div>
            ))}
          </div>
          <button className="feed-footer" onClick={() => onNavigate('field')}>Ouvrir le journal d’activités <ArrowRight size={14} /></button>
        </Panel>
      </div>

      <div className="dashboard-footer-note">
        <span><span className="live-dot" /> Données de démonstration</span>
        <button onClick={() => onOpenModal('finance')}><Download size={15} /> Saisir une opération financière</button>
      </div>
      <span className="sr-only">{transactions.length} opérations financières enregistrées</span>
    </div>
  )
}

function TreePineIcon() {
  return <span className="mini-tree">♧</span>
}
