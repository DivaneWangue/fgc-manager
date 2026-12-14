import { useMemo, useState } from 'react'
import { ArrowDownToLine, ArrowRight, CalendarDays, Check, Cloud, CloudOff, Download, Filter, MapPin, Plus, RefreshCw, Search, SlidersHorizontal, Smartphone, UsersRound } from 'lucide-react'
import { ageRangeLabels, beneficiaryCategoryLabels, canAccess } from '../api/labels.js'
import { Avatar, Button, EmptyState, FilterSelect, PageTitle, Panel, PanelHeading, ProgressBar, StatCard, StatusPill } from '../components/ui.jsx'
import { formatDate, formatMoney } from '../utils/formatters.js'
import { downloadCsv } from '../utils/csv.js'

const number = (value) => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 }).format(Number(value) || 0)
const pad = (value) => String(value).padStart(2, '0')
const matches = (needle, values) => !needle || values.some((value) => String(value ?? '').toLocaleLowerCase('fr').includes(needle))

const tabs = [
  { id: 'all', label: 'Tous' },
  { id: 'En cours', label: 'En cours' },
  { id: 'Planifié', label: 'Planifiés' },
  { id: 'Terminé', label: 'Terminés' },
]

export function ProjectsPage({ projects, query, user, onOpenModal, onProjectSelect }) {
  const [status, setStatus] = useState('all')
  const [region, setRegion] = useState('Toutes les régions')
  const canCreate = ['admin', 'chef_projet'].includes(user.role)
  const filtered = useMemo(() => projects.filter((project) => {
    const matchesStatus = status === 'all' || project.status === status
    const matchesRegion = region === 'Toutes les régions' || project.region === region
    return matchesStatus && matchesRegion && matches(query.trim().toLocaleLowerCase('fr'), [project.name, project.code, project.donor, project.region])
  }), [projects, query, region, status])
  const regions = [...new Set(projects.map((project) => project.region))]

  return (
    <div className="page-content">
      <PageTitle
        eyebrow="PORTEFEUILLE FGC"
        title="Gestion des projets"
        description="Suivez les objectifs, budgets et réalisations de chaque projet."
        action={canCreate && <Button icon={Plus} onClick={() => onOpenModal('project')}>Nouveau projet</Button>}
      />
      <div className="stats-grid compact-stats">
        <StatCard icon={SlidersHorizontal} label="Tous les projets" value={pad(projects.length)} note="dans le portefeuille FGC" tone="green" />
        <StatCard icon={CalendarDays} label="En cours" value={pad(projects.filter((item) => item.statusCode === 'in_progress').length)} note="projets actuellement suivis" tone="blue" />
        <StatCard icon={UsersRound} label="Bénéficiaires" value={number(projects.reduce((sum, item) => sum + item.beneficiaries, 0))} note="personnes accompagnées" tone="orange" />
        <StatCard icon={Check} label="Terminés" value={pad(projects.filter((item) => item.statusCode === 'completed').length)} note="projets clôturés" tone="purple" />
      </div>
      <Panel className="table-panel">
        <div className="table-toolbar">
          <div className="filter-tabs" role="tablist" aria-label="Filtrer par statut">
            {tabs.map((tab) => <button key={tab.id} className={status === tab.id ? 'filter-tab active' : 'filter-tab'} onClick={() => setStatus(tab.id)}>{tab.label}<span>{tab.id === 'all' ? projects.length : projects.filter((item) => item.status === tab.id).length}</span></button>)}
          </div>
          <div className="table-tools">
            <FilterSelect icon={Filter} label="Filtrer par région" value={region} onChange={setRegion} options={[{ value: 'Toutes les régions', label: 'Toutes les régions', count: projects.length }, ...regions.map((item) => ({ value: item, label: item, count: projects.filter((project) => project.region === item).length }))]} />
            <button className="quiet-button" onClick={() => { setRegion('Toutes les régions'); setStatus('all') }}><SlidersHorizontal size={15} /> Réinitialiser</button>
            <Button icon={Download} variant="outline" onClick={() => downloadCsv('projets-fgc.csv', [['Code', 'Projet', 'Région', 'Bailleur', 'Statut', 'Budget (FCFA)', 'Dépenses validées (FCFA)', 'Avancement (%)'], ...filtered.map((item) => [item.code, item.name, item.region, item.donor, item.status, item.budget, item.spent, item.progress])])}>Exporter</Button>
          </div>
        </div>
        <div className="table-scroll">
          <table>
            <thead><tr><th>Projet</th><th>Bailleur</th><th>Région</th><th>Budget exécuté</th><th>Avancement</th><th>Statut</th><th><span className="sr-only">Détails</span></th></tr></thead>
            <tbody>
              {filtered.map((project) => (
                <tr key={project.id} className="clickable-row" onClick={() => onProjectSelect(project)}>
                  <td><div className="table-project"><span className={`project-mark mark-${project.color}`}>{project.name.slice(0, 1)}</span><span><strong>{project.name}</strong><small>{project.code} · Fin le {formatDate(project.endDate)}</small></span></div></td>
                  <td><span className="muted-cell">{project.donor}</span></td>
                  <td><span className="region-cell"><MapPin size={13} />{project.region}</span></td>
                  <td><div className="budget-cell"><strong>{formatMoney(project.spent)}</strong><small>sur {formatMoney(project.budget)}</small></div></td>
                  <td><div className="progress-cell"><ProgressBar value={project.progress} color={project.color} /><span>{project.progress}%</span></div></td>
                  <td><StatusPill>{project.status}</StatusPill></td>
                  <td><button className="row-arrow" aria-label={`Détails ${project.name}`}><ArrowRight size={16} /></button></td>
                </tr>
              ))}
            </tbody>
          </table>
          {filtered.length === 0 && <EmptyState icon={Search} title="Aucun projet trouvé" detail="Essayez d’ajuster votre recherche ou vos filtres." />}
        </div>
        <div className="table-footer"><span>Affichage de <strong>{filtered.length}</strong> projets sur <strong>{projects.length}</strong></span></div>
      </Panel>
      {canCreate && <div className="info-banner"><span className="info-banner-icon"><Cloud size={18} /></span><span><strong>Un projet vient d’être financé ?</strong><small>Ajoutez-le ici : son code est attribué automatiquement, puis complétez ses activités et son budget.</small></span><button onClick={() => onOpenModal('project')}>Ajouter un projet <ArrowRight size={15} /></button></div>}
    </div>
  )
}

export function ProjectDetails({ project, user, onClose, onOpenFinance }) {
  if (!project) return null
  return (
    <div className="modal-backdrop" onMouseDown={(event) => event.target === event.currentTarget && onClose()}>
      <section className="modal detail-modal" role="dialog" aria-modal="true" aria-labelledby="project-detail-title">
        <div className="detail-project-cover">
          <div className={`project-mark project-mark-large mark-${project.color}`}>{project.name.slice(0, 1)}</div>
          <button className="detail-close" onClick={onClose}>Fermer <span>×</span></button>
          <span className="eyebrow">{project.code} · {project.region}</span>
          <h2 id="project-detail-title">{project.name}</h2>
          <StatusPill>{project.status}</StatusPill>
        </div>
        <div className="detail-project-body">
          <div className="detail-stats">
            <div><small>Budget total</small><strong>{formatMoney(project.budget)}</strong></div>
            <div><small>Dépenses validées</small><strong>{formatMoney(project.spent)}</strong></div>
            <div><small>Bénéficiaires</small><strong>{number(project.beneficiaries)}</strong></div>
          </div>
          <div className="detail-progress"><div><strong>Avancement des activités</strong><span>{project.progress}%</span></div><ProgressBar value={project.progress} color={project.color} /></div>
          <div className="detail-list">
            <div><span>Bailleur principal</span><strong>{project.donor}</strong></div>
            <div><span>Période</span><strong>{formatDate(project.startDate)} → {formatDate(project.endDate)}</strong></div>
            <div><span>Chef de projet</span><strong>{project.manager || '—'}</strong></div>
            {project.axis && <div><span>Axe stratégique</span><strong>{project.axis}</strong></div>}
            <div><span>Activités</span><strong>{project.activities}</strong></div>
          </div>
          {project.description && <p className="muted-note">{project.description}</p>}
          <div className="detail-actions"><Button variant="outline" onClick={onClose}>Fermer</Button>{canAccess(user.role, 'finance') && user.role !== 'financier' && <Button onClick={onOpenFinance}>Enregistrer une dépense</Button>}</div>
        </div>
      </section>
    </div>
  )
}

export function CampaignsPage({ activities, sessions, beneficiaries, stats, query, user, onOpenModal }) {
  const [view, setView] = useState('campaigns')
  const [filter, setFilter] = useState('Toutes')
  const needle = query.trim().toLocaleLowerCase('fr')
  const canPlan = ['admin', 'chef_projet'].includes(user.role)
  const sessionsByActivity = useMemo(() => {
    const totals = {}
    for (const session of sessions) {
      const entry = totals[session.activity.id] || { sessions: 0, participants: 0 }
      entry.sessions += 1
      entry.participants += session.participantsCount || 0
      totals[session.activity.id] = entry
    }
    return totals
  }, [sessions])
  const filteredActivities = activities.filter((activity) => (filter === 'Toutes' || activity.statusLabel === filter) && matches(needle, [activity.title, activity.project.title, activity.project.code, activity.responsible?.fullName]))
  const people = beneficiaries?.items || []
  const filteredPeople = people.filter((person) => matches(needle, [person.fullName, person.village, person.region]))
  const soon = new Date()
  soon.setDate(soon.getDate() + 14)
  const upcoming = activities.filter((activity) => activity.status === 'planned' && activity.plannedStartDate && new Date(activity.plannedStartDate) <= soon).length

  return (
    <div className="page-content">
      <PageTitle
        eyebrow="MOBILISATION COMMUNAUTAIRE"
        title="Activités & sensibilisation"
        description="Planifiez les activités de chaque projet et mesurez les personnes et zones touchées."
        action={canPlan && <Button icon={Plus} onClick={() => onOpenModal('campaign')}>Planifier une activité</Button>}
      />
      <div className="stats-grid compact-stats three-stats">
        <StatCard icon={CalendarDays} label="Activités" value={pad(activities.length)} note={`${activities.filter((item) => item.status === 'in_progress').length} en cours`} tone="green" />
        <StatCard icon={UsersRound} label="Participants déclarés" value={number(stats?.declaredParticipants)} note={`${number(stats?.peopleReached)} bénéficiaires identifiés`} tone="orange" />
        <StatCard icon={MapPin} label="Régions couvertes" value={pad(stats?.regionsCovered ?? 0)} note={`${stats?.sessions ?? 0} session(s) terrain`} tone="blue" />
      </div>
      <Panel className="table-panel">
        <div className="table-toolbar campaign-toolbar">
          <div className="filter-tabs">
            <button className={view === 'campaigns' ? 'filter-tab active' : 'filter-tab'} onClick={() => setView('campaigns')}>Activités <span>{activities.length}</span></button>
            {beneficiaries && <button className={view === 'beneficiaries' ? 'filter-tab active' : 'filter-tab'} onClick={() => setView('beneficiaries')}>Bénéficiaires <span>{beneficiaries.meta.total}</span></button>}
          </div>
          {view === 'campaigns' && <div className="table-tools"><FilterSelect icon={Filter} label="Filtrer les activités" value={filter} onChange={setFilter} options={['Toutes', 'En cours', 'Planifiée', 'Terminée', 'Annulée'].map((item) => ({ value: item, label: item, count: item === 'Toutes' ? activities.length : activities.filter((activity) => activity.statusLabel === item).length }))} /><Button icon={Download} variant="outline" onClick={() => downloadCsv('activites-fgc.csv', [['Activité', 'Projet', 'Responsable', 'Début prévu', 'Sessions', 'Participants', 'Avancement (%)', 'Statut'], ...filteredActivities.map((item) => [item.title, item.project.title, item.responsible?.fullName || '', item.plannedStartDate || '', sessionsByActivity[item.id]?.sessions || 0, sessionsByActivity[item.id]?.participants || 0, item.progress, item.statusLabel])])}>Exporter</Button></div>}
        </div>
        {view === 'campaigns' ? (
          <div className="table-scroll"><table>
            <thead><tr><th>Activité</th><th>Projet</th><th>Responsable</th><th>Début prévu</th><th>Participants</th><th>Sessions</th><th>Statut</th></tr></thead>
            <tbody>{filteredActivities.map((activity, index) => (
              <tr key={activity.id}>
                <td><div className="table-project"><span className={`campaign-symbol campaign-symbol-${index % 3}`}>{['✳', '⌁', '✿'][index % 3]}</span><span><strong>{activity.title}</strong><small>Avancement : {activity.progress}%</small></span></div></td>
                <td><span className="type-chip">{activity.project.code}</span></td>
                <td>{activity.responsible?.fullName || <span className="muted-cell">—</span>}</td>
                <td>{formatDate(activity.plannedStartDate)}</td>
                <td><strong>{number(sessionsByActivity[activity.id]?.participants || 0)}</strong> <span className="muted-cell">personnes</span></td>
                <td>{sessionsByActivity[activity.id]?.sessions || 0}</td>
                <td><StatusPill>{activity.statusLabel}</StatusPill></td>
              </tr>
            ))}</tbody>
          </table>{filteredActivities.length === 0 && <EmptyState icon={Search} title="Aucune activité trouvée" detail="Ajustez votre recherche ou planifiez une nouvelle activité." />}</div>
        ) : (
          <div className="table-scroll"><table>
            <thead><tr><th>Bénéficiaire</th><th>Catégorie</th><th>Localisation</th><th>Sexe</th><th>Tranche d’âge</th><th>Enregistré le</th></tr></thead>
            <tbody>{filteredPeople.map((person, index) => <tr key={person.id}><td><div className="table-project"><Avatar initials={`${person.lastName[0] || ''}${person.firstName?.[0] || ''}`} color={['green', 'blue', 'orange', 'purple'][index % 4]} /><span><strong>{person.fullName}</strong><small>{person.phone || 'Pas de téléphone'}</small></span></div></td><td><span className="type-chip">{beneficiaryCategoryLabels[person.category] || '—'}</span></td><td><span className="region-cell"><MapPin size={13} />{[person.village, person.region].filter(Boolean).join(', ') || '—'}</span></td><td>{person.gender === 'F' ? 'Femme' : person.gender === 'M' ? 'Homme' : '—'}</td><td>{ageRangeLabels[person.ageRange] || '—'}</td><td>{formatDate(person.createdAt.slice(0, 10))}</td></tr>)}</tbody>
          </table>{filteredPeople.length === 0 && <EmptyState icon={UsersRound} title="Aucun bénéficiaire" detail="Les bénéficiaires sont enregistrés lors des sessions terrain." />}</div>
        )}
        <div className="table-footer"><span>Les participants sont déclarés lors des sessions de collecte terrain.</span>{canAccess(user.role, 'field') && <button onClick={() => onOpenModal('field')}>Ajouter une collecte <ArrowRight size={14} /></button>}</div>
      </Panel>
      <div className="campaign-insight-grid">
        <Panel className="insight-card"><span className="insight-icon insight-green"><UsersRound size={18} /></span><strong>{number(stats?.womenShare)}%</strong><span>des bénéficiaires identifiés sont des femmes</span><ProgressBar value={Number(stats?.womenShare) || 0} /></Panel>
        <Panel className="insight-card"><span className="insight-icon insight-blue"><MapPin size={18} /></span><strong>{stats?.regionsCovered ?? 0} région(s)</strong><span>{(stats?.byRegion || []).map((item) => `${item.region} (${item.people})`).join(', ') || 'Aucune région couverte pour le moment'}</span></Panel>
        <Panel className="insight-card"><span className="insight-icon insight-orange"><CalendarDays size={18} /></span><strong>{upcoming} activité{upcoming > 1 ? 's' : ''}</strong><span>planifiée{upcoming > 1 ? 's' : ''} pour les 14 prochains jours</span>{canPlan && <button className="text-action" onClick={() => onOpenModal('campaign')}>Planifier <ArrowRight size={14} /></button>}</Panel>
      </div>
    </div>
  )
}

export function FieldCollectionPage({ sessions, queue, online, onToggleOnline, onSynchronize, onOpenModal }) {
  const [syncing, setSyncing] = useState(false)
  const rows = [
    ...queue.map((item) => ({ key: item.clientId, project: item.projectTitle, activity: item.activityTitle, location: [item.location, item.region].filter(Boolean).join(', '), date: item.date, participants: item.participantsCount || 0, attendees: 0, status: 'À synchroniser' })),
    ...sessions.map((session) => ({ key: session.id, project: session.project.title, activity: session.activity.title, location: [session.location, session.region].filter(Boolean).join(', '), date: session.date, participants: session.participantsCount || 0, attendees: session.attendeesCount, status: 'Synchronisée' })),
  ]

  async function synchronize() {
    setSyncing(true)
    await onSynchronize()
    setSyncing(false)
  }

  return (
    <div className="page-content">
      <PageTitle
        eyebrow="ÉQUIPES DE TERRAIN"
        title="Collecte de données terrain"
        description="Suivez les sessions déclarées par les équipes et leur synchronisation."
        action={<Button icon={Plus} onClick={() => onOpenModal('field')}>Nouvelle collecte</Button>}
      />
      <div className="field-sync-banner">
        <div className={`sync-status-icon ${online ? 'sync-online' : 'sync-offline'}`}>{online ? <Cloud size={20} /> : <CloudOff size={20} />}</div>
        <div className="sync-status-copy"><strong>{online ? 'Vous êtes en ligne' : 'Mode hors connexion activé'}</strong><span>{online ? 'Les collectes gardées sur cet appareil peuvent être envoyées au serveur.' : 'Les nouvelles collectes restent sur cet appareil jusqu’au retour du réseau.'}</span></div>
        <div className="sync-meta"><span><i className={online ? 'online-dot' : 'offline-dot'} />{online ? 'Connecté' : 'Hors ligne'}</span><small>{queue.length} collecte{queue.length === 1 ? '' : 's'} en attente</small></div>
        <Button icon={online ? RefreshCw : CloudOff} variant="outline" disabled={!online || queue.length === 0 || syncing} onClick={synchronize}>{syncing ? 'Synchronisation…' : 'Synchroniser'}</Button>
        <button className="connection-toggle" onClick={onToggleOnline}><Smartphone size={15} /> Simuler {online ? 'hors ligne' : 'en ligne'}</button>
      </div>
      <div className="stats-grid compact-stats three-stats">
        <StatCard icon={Smartphone} label="Sessions enregistrées" value={pad(sessions.length)} note="synchronisées sur le serveur" tone="green" />
        <StatCard icon={UsersRound} label="Participants déclarés" value={number(rows.reduce((sum, row) => sum + row.participants, 0))} note="toutes sessions confondues" tone="blue" />
        <StatCard icon={Cloud} label="En attente de synchro" value={pad(queue.length)} note={online ? 'prêtes à être envoyées' : 'stockées sur cet appareil'} tone={queue.length ? 'orange' : 'green'} />
      </div>
      <Panel className="table-panel">
        <PanelHeading title="Journal des collectes" detail="Sessions terrain et participants enregistrés" action={<Button icon={Download} variant="outline" onClick={() => downloadCsv('collectes-terrain.csv', [['Projet', 'Activité', 'Lieu', 'Date', 'Participants', 'Présences nominatives', 'Synchronisation'], ...rows.map((row) => [row.project, row.activity, row.location, row.date, row.participants, row.attendees, row.status])])}>Exporter</Button>} />
        <div className="table-scroll table-scroll-clean"><table>
          <thead><tr><th>Projet / activité</th><th>Lieu</th><th>Date</th><th>Participants</th><th>Présences nominatives</th><th>Synchronisation</th></tr></thead>
          <tbody>{rows.map((row, index) => <tr key={row.key}><td><div className="table-project"><span className={`project-mark mark-${['green', 'orange', 'blue', 'purple'][index % 4]}`}>{(row.project || '?').slice(0, 1)}</span><span><strong>{row.activity}</strong><small>{row.project}</small></span></div></td><td><span className="region-cell"><MapPin size={13} />{row.location || '—'}</span></td><td>{formatDate(row.date)}</td><td><strong>{row.participants}</strong></td><td>{row.attendees}</td><td><StatusPill>{row.status}</StatusPill></td></tr>)}</tbody>
        </table>{rows.length === 0 && <EmptyState icon={Smartphone} title="Aucune collecte pour le moment" detail="Les sessions enregistrées par les équipes apparaîtront ici." action={<Button icon={Plus} onClick={() => onOpenModal('field')}>Créer une collecte</Button>} />}</div>
        <div className="table-footer"><span>Les collectes faites hors connexion sont gardées dans ce navigateur jusqu’à leur synchronisation.</span></div>
      </Panel>
      <div className="field-help"><span className="field-help-icon"><Smartphone size={20} /></span><span><strong>Conçu pour les zones à faible connectivité</strong><small>Sur le terrain, l’application mobile PWA enregistre les sessions sans réseau puis les envoie au serveur, comme le bouton « Synchroniser » ci-dessus.</small></span><ArrowDownToLine size={17} /></div>
    </div>
  )
}
