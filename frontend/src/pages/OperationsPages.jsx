import { useMemo, useState } from 'react'
import { ArrowDownToLine, ArrowRight, CalendarDays, Check, ChevronDown, Cloud, CloudOff, Download, Filter, MapPin, Plus, RefreshCw, Search, SlidersHorizontal, Smartphone, UsersRound,} from 'lucide-react'
import { Avatar, Button, EmptyState, PageTitle, Panel, PanelHeading, ProgressBar, StatCard, StatusPill } from '../components/ui.jsx'
import { formatDate, formatMoney } from '../utils/formatters.js'
import { downloadCsv } from '../utils/csv.js'

const campaignBeneficiaries = [
  { name: 'École publique de Mbankomo', area: 'Mbankomo · Centre', group: 'Jeunes', count: 48, women: 25, date: '2026-06-18', initials: 'MB' },
  { name: 'Coopérative agricole de Bafoussam', area: 'Bafoussam · Ouest', group: 'Femmes', count: 32, women: 29, date: '2026-06-16', initials: 'BF' },
  { name: 'Association des jeunes de Bonabéri', area: 'Douala · Littoral', group: 'Jeunes', count: 56, women: 31, date: '2026-06-14', initials: 'DB' },
  { name: 'GIC des producteurs de Soa', area: 'Soa · Centre', group: 'Producteurs', count: 24, women: 13, date: '2026-06-10', initials: 'SO' },
]

const tabs = [
  { id: 'all', label: 'Tous' },
  { id: 'En cours', label: 'En cours' },
  { id: 'Planifié', label: 'Planifiés' },
  { id: 'Terminé', label: 'Terminés' },
]

export function ProjectsPage({ projects, query, onOpenModal, onProjectSelect }) {
  const [status, setStatus] = useState('all')
  const [region, setRegion] = useState('Toutes les régions')
  const filtered = useMemo(() => projects.filter((project) => {
    const matchesStatus = status === 'all' || project.status === status
    const matchesRegion = region === 'Toutes les régions' || project.region === region
    const needle = query.trim().toLocaleLowerCase('fr')
    const matchesQuery = !needle || [project.name, project.id, project.donor, project.region].some((value) => String(value).toLocaleLowerCase('fr').includes(needle))
    return matchesStatus && matchesRegion && matchesQuery
  }), [projects, query, region, status])
  const regions = [...new Set(projects.map((project) => project.region))]

  return (
    <div className="page-content">
      <PageTitle
        eyebrow="PORTEFEUILLE FGC"
        title="Gestion des projets"
        description="Suivez les objectifs, budgets et réalisations de chaque projet."
        action={<Button icon={Plus} onClick={() => onOpenModal('project')}>Nouveau projet</Button>}
      />
      <div className="stats-grid compact-stats">
        <StatCard icon={SlidersHorizontal} label="Tous les projets" value={String(projects.length).padStart(2, '0')} note="dans le portefeuille FGC" tone="green" />
        <StatCard icon={CalendarDays} label="En cours" value={String(projects.filter((item) => item.status === 'En cours').length).padStart(2, '0')} note="activités actuellement suivies" tone="blue" />
        <StatCard icon={UsersRound} label="Bénéficiaires" value={new Intl.NumberFormat('fr-FR').format(projects.reduce((sum, item) => sum + Number(item.beneficiaries || 0), 0))} note="personnes accompagnées" tone="orange" />
        <StatCard icon={Check} label="Terminés" value={String(projects.filter((item) => item.status === 'Terminé').length).padStart(2, '0')} note="projets clôturés" tone="purple" />
      </div>
      <Panel className="table-panel">
        <div className="table-toolbar">
          <div className="filter-tabs" role="tablist" aria-label="Filtrer par statut">
            {tabs.map((tab) => <button key={tab.id} className={status === tab.id ? 'filter-tab active' : 'filter-tab'} onClick={() => setStatus(tab.id)}>{tab.label}<span>{tab.id === 'all' ? projects.length : projects.filter((item) => item.status === tab.id).length}</span></button>)}
          </div>
          <div className="table-tools">
            <label className="select-with-icon"><Filter size={15} /><select aria-label="Filtrer par région" value={region} onChange={(event) => setRegion(event.target.value)}><option>Toutes les régions</option>{regions.map((item) => <option key={item}>{item}</option>)}</select><ChevronDown size={14} /></label>
            <button className="quiet-button" onClick={() => { setRegion('Toutes les régions'); setStatus('all') }}><SlidersHorizontal size={15} /> Filtres</button>
            <Button icon={Download} variant="outline" onClick={() => downloadCsv('projets-fgc.csv', [['ID', 'Projet', 'Région', 'Bailleur', 'Statut', 'Budget (FCFA)', 'Dépenses (FCFA)'], ...filtered.map((item) => [item.id, item.name, item.region, item.donor, item.status, item.budget, item.spent])])}>Exporter</Button>
          </div>
        </div>
        <div className="table-scroll">
          <table>
            <thead><tr><th>Projet</th><th>Bailleur</th><th>Région</th><th>Budget exécuté</th><th>Avancement</th><th>Statut</th><th><span className="sr-only">Détails</span></th></tr></thead>
            <tbody>
              {filtered.map((project) => (
                <tr key={project.id} className="clickable-row" onClick={() => onProjectSelect(project)}>
                  <td><div className="table-project"><span className={`project-mark mark-${project.color}`}>{project.name.slice(0, 1)}</span><span><strong>{project.name}</strong><small>{project.id} · Fin le {formatDate(project.endDate)}</small></span></div></td>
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
        <div className="table-footer"><span>Affichage de <strong>{filtered.length}</strong> projets sur <strong>{projects.length}</strong></span><div><button disabled>Précédent</button><button className="pagination-active">1</button><button disabled>Suivant</button></div></div>
      </Panel>
      <div className="info-banner"><span className="info-banner-icon"><Cloud size={18} /></span><span><strong>Un projet vient d’être financé ?</strong><small>Les nouveaux projets peuvent être ajoutés ici, puis complétés avec leurs activités et indicateurs.</small></span><button onClick={() => onOpenModal('project')}>Ajouter un projet <ArrowRight size={15} /></button></div>
    </div>
  )
}

export function ProjectDetails({ project, onClose, onOpenFinance }) {
  if (!project) return null
  return (
    <div className="modal-backdrop" onMouseDown={(event) => event.target === event.currentTarget && onClose()}>
      <section className="modal detail-modal" role="dialog" aria-modal="true" aria-labelledby="project-detail-title">
        <div className="detail-project-cover">
          <div className={`project-mark project-mark-large mark-${project.color}`}>{project.name.slice(0, 1)}</div>
          <button className="detail-close" onClick={onClose}>Fermer <span>×</span></button>
          <span className="eyebrow">{project.id} · {project.region}</span>
          <h2 id="project-detail-title">{project.name}</h2>
          <StatusPill>{project.status}</StatusPill>
        </div>
        <div className="detail-project-body">
          <div className="detail-stats">
            <div><small>Budget total</small><strong>{formatMoney(project.budget)}</strong></div>
            <div><small>Dépensé à date</small><strong>{formatMoney(project.spent)}</strong></div>
            <div><small>Bénéficiaires</small><strong>{new Intl.NumberFormat('fr-FR').format(project.beneficiaries || 0)}</strong></div>
          </div>
          <div className="detail-progress"><div><strong>Avancement global</strong><span>{project.progress}%</span></div><ProgressBar value={project.progress} color={project.color} /></div>
          <div className="detail-list">
            <div><span>Bailleur principal</span><strong>{project.donor}</strong></div>
            <div><span>Date de fin prévue</span><strong>{formatDate(project.endDate)}</strong></div>
            <div><span>Prochain jalon</span><strong>Rapport d’activité trimestriel</strong></div>
          </div>
          <div className="detail-actions"><Button variant="outline" onClick={onClose}>Fermer</Button><Button onClick={onOpenFinance}>Enregistrer une dépense</Button></div>
        </div>
      </section>
    </div>
  )
}

export function CampaignsPage({ campaigns, query, onOpenModal }) {
  const [view, setView] = useState('campaigns')
  const [filter, setFilter] = useState('Toutes')
  const filteredCampaigns = campaigns.filter((campaign) => {
    const matchesFilter = filter === 'Toutes' || campaign.status === filter
    const needle = query.trim().toLocaleLowerCase('fr')
    return matchesFilter && (!needle || [campaign.name, campaign.region, campaign.type, campaign.id].some((item) => item.toLocaleLowerCase('fr').includes(needle)))
  })

  return (
    <div className="page-content">
      <PageTitle
        eyebrow="MOBILISATION COMMUNAUTAIRE"
        title="Campagnes & sensibilisation"
        description="Planifiez vos interventions et mesurez les personnes et zones touchées."
        action={<Button icon={Plus} onClick={() => onOpenModal('campaign')}>Planifier une campagne</Button>}
      />
      <div className="stats-grid compact-stats three-stats">
        <StatCard icon={ClipboardCampaignIcon} label="Campagnes cette année" value="16" note="+4 depuis janvier" trend="+33%" tone="green" />
        <StatCard icon={UsersRound} label="Personnes sensibilisées" value="4 806" note="toutes activités confondues" trend="+18,4%" tone="orange" />
        <StatCard icon={MapPin} label="Zones couvertes" value="12" note="dans 6 régions" tone="blue" />
      </div>
      <Panel className="table-panel">
        <div className="table-toolbar campaign-toolbar">
          <div className="filter-tabs">
            <button className={view === 'campaigns' ? 'filter-tab active' : 'filter-tab'} onClick={() => setView('campaigns')}>Campagnes <span>{campaigns.length}</span></button>
            <button className={view === 'beneficiaries' ? 'filter-tab active' : 'filter-tab'} onClick={() => setView('beneficiaries')}>Bénéficiaires <span>4 806</span></button>
          </div>
          {view === 'campaigns' && <div className="table-tools"><label className="select-with-icon"><Filter size={15} /><select value={filter} onChange={(event) => setFilter(event.target.value)} aria-label="Filtrer les campagnes"><option>Toutes</option><option>En cours</option><option>Planifiée</option><option>Terminée</option></select><ChevronDown size={14} /></label><Button icon={Download} variant="outline" onClick={() => downloadCsv('campagnes-fgc.csv', [['ID', 'Campagne', 'Région', 'Date', 'Bénéficiaires', 'Statut'], ...filteredCampaigns.map((item) => [item.id, item.name, item.region, item.date, item.beneficiaries, item.status])])}>Exporter</Button></div>}
        </div>
        {view === 'campaigns' ? (
          <div className="table-scroll"><table>
            <thead><tr><th>Campagne</th><th>Type</th><th>Lieu</th><th>Date</th><th>Personnes touchées</th><th>Sessions</th><th>Statut</th></tr></thead>
            <tbody>{filteredCampaigns.map((campaign, index) => (
              <tr key={campaign.id}>
                <td><div className="table-project"><span className={`campaign-symbol campaign-symbol-${index % 3}`}>{index === 0 ? '✳' : index === 1 ? '⌁' : '✿'}</span><span><strong>{campaign.name}</strong><small>{campaign.id}</small></span></div></td>
                <td><span className="type-chip">{campaign.type}</span></td><td><span className="region-cell"><MapPin size={13} />{campaign.region}</span></td>
                <td>{formatDate(campaign.date)}</td><td><strong>{campaign.beneficiaries}</strong> <span className="muted-cell">personnes</span></td><td>{campaign.sessions || 1}</td><td><StatusPill>{campaign.status}</StatusPill></td>
              </tr>
            ))}</tbody>
          </table>{filteredCampaigns.length === 0 && <EmptyState icon={Search} title="Aucune campagne trouvée" detail="Ajustez votre recherche pour afficher d’autres campagnes." />}</div>
        ) : (
          <div className="table-scroll"><table>
            <thead><tr><th>Groupe bénéficiaire</th><th>Profil suivi</th><th>Localisation</th><th>Personnes</th><th>Femmes</th><th>Date de collecte</th></tr></thead>
            <tbody>{campaignBeneficiaries.map((person, index) => <tr key={person.name}><td><div className="table-project"><Avatar initials={person.initials} color={['green', 'blue', 'orange', 'purple'][index]} /><span><strong>{person.name}</strong><small>Groupe communautaire</small></span></div></td><td><span className="type-chip">{person.group}</span></td><td><span className="region-cell"><MapPin size={13} />{person.area}</span></td><td><strong>{person.count}</strong></td><td>{person.women} <span className="muted-cell">({Math.round(person.women / person.count * 100)}%)</span></td><td>{formatDate(person.date)}</td></tr>)}</tbody>
          </table></div>
        )}
        <div className="table-footer"><span>Les chiffres sont issus des collectes de démonstration.</span><button onClick={() => onOpenModal('field')}>Ajouter une collecte <ArrowRight size={14} /></button></div>
      </Panel>
      <div className="campaign-insight-grid">
        <Panel className="insight-card"><span className="insight-icon insight-green"><UsersRound size={18} /></span><strong>62%</strong><span>des bénéficiaires suivis sont des femmes</span><ProgressBar value={62} /></Panel>
        <Panel className="insight-card"><span className="insight-icon insight-blue"><MapPin size={18} /></span><strong>12 zones</strong><span>couvertes sur 6 régions du Cameroun</span><button className="text-action">Voir la répartition <ArrowRight size={14} /></button></Panel>
        <Panel className="insight-card"><span className="insight-icon insight-orange"><CalendarDays size={18} /></span><strong>3 activités</strong><span>planifiées au cours des 14 prochains jours</span><button className="text-action" onClick={() => onOpenModal('campaign')}>Planifier <ArrowRight size={14} /></button></Panel>
      </div>
    </div>
  )
}

export function FieldCollectionPage({ entries, onEntriesChange, projects, onOpenModal, notify }) {
  const [online, setOnline] = useState(true)
  const pending = entries.filter((entry) => entry.status === 'À synchroniser').length
  const [syncing, setSyncing] = useState(false)

  function synchronize() {
    if (!online || pending === 0) return
    setSyncing(true)
    window.setTimeout(() => {
      onEntriesChange((current) => current.map((entry) => ({ ...entry, status: 'Synchronisée' })))
      setSyncing(false)
      notify(`${pending} collecte${pending > 1 ? 's' : ''} synchronisée${pending > 1 ? 's' : ''}.`)
    }, 650)
  }

  const pendingCount = entries.filter((entry) => entry.status === 'À synchroniser').length
  const projectName = (idOrName) => projects.find((project) => project.id === idOrName)?.name || idOrName

  return (
    <div className="page-content">
      <PageTitle
        eyebrow="ÉQUIPES DE TERRAIN"
        title="Collecte de données terrain"
        description="Suivez les activités déclarées par les équipes et leur synchronisation."
        action={<Button icon={Plus} onClick={() => onOpenModal('field')}>Nouvelle collecte</Button>}
      />
      <div className="field-sync-banner">
        <div className={`sync-status-icon ${online ? 'sync-online' : 'sync-offline'}`}>{online ? <Cloud size={20} /> : <CloudOff size={20} />}</div>
        <div className="sync-status-copy"><strong>{online ? 'Vous êtes en ligne' : 'Mode hors connexion activé'}</strong><span>{online ? 'Les collectes enregistrées peuvent être synchronisées.' : 'Les nouvelles collectes restent sur cet appareil jusqu’au retour du réseau.'}</span></div>
        <div className="sync-meta"><span><i className={online ? 'online-dot' : 'offline-dot'} />{online ? 'Connecté' : 'Hors ligne'}</span><small>{pendingCount} collecte{pendingCount === 1 ? '' : 's'} en attente</small></div>
        <Button icon={online ? RefreshCw : CloudOff} variant="outline" disabled={!online || pendingCount === 0 || syncing} onClick={synchronize}>{syncing ? 'Synchronisation…' : 'Synchroniser'}</Button>
        <button className="connection-toggle" onClick={() => { setOnline((current) => !current); notify(online ? 'Mode hors connexion activé pour la démonstration.' : 'Connexion rétablie.') }}><Smartphone size={15} /> Simuler {online ? 'hors ligne' : 'en ligne'}</button>
      </div>
      <div className="stats-grid compact-stats three-stats">
        <StatCard icon={ClipboardListIcon} label="Collectes enregistrées" value={String(entries.length).padStart(2, '0')} note="sur les 30 derniers jours" trend="+6 ce mois" tone="green" />
        <StatCard icon={UsersRound} label="Bénéficiaires déclarés" value={new Intl.NumberFormat('fr-FR').format(entries.reduce((sum, entry) => sum + Number(entry.beneficiaries), 0))} note="dans les dernières collectes" tone="blue" />
        <StatCard icon={Cloud} label="En attente de synchro" value={String(pendingCount).padStart(2, '0')} note={online ? 'prêtes à être envoyées' : 'stockées sur cet appareil'} tone={pendingCount ? 'orange' : 'green'} />
      </div>
      <Panel className="table-panel">
        <PanelHeading title="Journal des collectes" detail="Activités terrain et bénéficiaires enregistrés" action={<Button icon={Download} variant="outline" onClick={() => downloadCsv('collectes-terrain.csv', [['ID', 'Projet', 'Localité', 'Date', 'Bénéficiaires', 'Femmes', 'Synchronisation'], ...entries.map((item) => [item.id, projectName(item.project), item.location, item.date, item.beneficiaries, item.women, item.status])])}>Exporter</Button>} />
        <div className="table-scroll"><table>
          <thead><tr><th>Projet / activité</th><th>Lieu</th><th>Date</th><th>Bénéficiaires</th><th>Femmes</th><th>Pièces terrain</th><th>Synchronisation</th></tr></thead>
          <tbody>{entries.map((entry, index) => <tr key={entry.id}><td><div className="table-project"><span className={`project-mark mark-${['green', 'orange', 'blue', 'purple'][index % 4]}`}>{projectName(entry.project).slice(0, 1)}</span><span><strong>{projectName(entry.project)}</strong><small>{entry.id}</small></span></div></td><td><span className="region-cell"><MapPin size={13} />{entry.location}</span></td><td>{formatDate(entry.date)}</td><td><strong>{entry.beneficiaries}</strong></td><td>{entry.women}</td><td><span className="attachment-cell"><span className="attachment-photos">▧</span> {entry.photos || 2} photos · GPS</span></td><td><StatusPill>{entry.status}</StatusPill></td></tr>)}</tbody>
        </table>{entries.length === 0 && <EmptyState icon={Smartphone} title="Aucune collecte pour le moment" detail="Les données recueillies par les équipes apparaîtront ici." action={<Button icon={Plus} onClick={() => onOpenModal('field')}>Créer une collecte</Button>} />}</div>
        <div className="table-footer"><span>Les données de démonstration sont stockées dans la session du navigateur.</span><button onClick={() => notify('Le stockage hors ligne réel sera relié à la PWA mobile.')}>À propos du mode hors ligne <ArrowRight size={14} /></button></div>
      </Panel>
      <div className="field-help"><span className="field-help-icon"><Smartphone size={20} /></span><span><strong>Conçu pour les zones à faible connectivité</strong><small>Le mode hors connexion réel et la synchronisation automatique seront reliés à l’application mobile PWA lorsque son service local sera implémenté.</small></span><ArrowDownToLine size={17} /></div>
    </div>
  )
}

function ClipboardCampaignIcon() {
  return <CalendarDays size={19} />
}

function ClipboardListIcon() {
  return <Smartphone size={19} />
}

