import { useMemo, useState } from 'react'
import { ArrowDownToLine, ArrowRight, BadgeCheck, BellRing, ChevronDown, Download, FileBarChart, FileCheck2, FileSpreadsheet, Globe2, LockKeyhole, Mail, MoreHorizontal, Plus, Search, ShieldCheck, Users, UsersRound,} from 'lucide-react'
import { Avatar, Button, EmptyState, PageTitle, Panel, PanelHeading, StatCard, StatusPill } from '../components/ui.jsx'
import { formatMoney } from '../utils/formatters.js'
import { downloadCsv } from '../utils/csv.js'

const reportTemplates = [
  { id: 'activity', title: 'Rapport d’activités', detail: 'Activités réalisées, résultats et bénéficiaires.', period: 'Mensuel · Juin 2026', icon: FileBarChart, color: 'green', tag: 'ACTIVITÉS' },
  { id: 'finance', title: 'Rapport financier', detail: 'Budget prévisionnel, dépenses et écarts.', period: 'Trimestriel · T2 2026', icon: FileSpreadsheet, color: 'blue', tag: 'FINANCES' },
  { id: 'impact', title: 'Rapport d’impact', detail: 'Indicateurs environnementaux et sociaux.', period: 'Semestriel · S1 2026', icon: Globe2, color: 'orange', tag: 'IMPACT' },
  { id: 'donor', title: 'Rapport bailleur', detail: 'Synthèse validée par projet et partenaire.', period: 'Personnalisé', icon: BadgeCheck, color: 'purple', tag: 'PARTENAIRES' },
]

export function ReportsPage({ projects, transactions, notify, query }) {
  const [period, setPeriod] = useState('Cette année')
  const reports = reportTemplates.filter((item) => !query.trim() || [item.title, item.detail, item.tag].some((value) => value.toLocaleLowerCase('fr').includes(query.trim().toLocaleLowerCase('fr'))))

  function downloadCsv() {
    const rows = [
      ['Projet', 'Statut', 'Budget (FCFA)', 'Dépenses (FCFA)', 'Avancement', 'Bénéficiaires'],
      ...projects.map((project) => [project.name, project.status, project.budget, project.spent, `${project.progress}%`, project.beneficiaries]),
      [],
      ['Opération', 'Type', 'Montant (FCFA)', 'Date', 'Statut'],
      ...transactions.map((item) => [item.label, item.type, item.amount, item.date, item.status]),
    ]
    downloadCsv('rapport-fgc-synthese.csv', rows)
    notify('Le fichier de synthèse a été téléchargé.')
  }

  return (
    <div className="page-content">
      <PageTitle
        eyebrow="REDEVABILITÉ & TRANSPARENCE"
        title="Rapports & indicateurs"
        description="Générez des rapports consolidés pour l’équipe et les bailleurs."
        action={<Button icon={ArrowDownToLine} onClick={downloadCsv}>Exporter la synthèse</Button>}
      />
      <div className="report-period-banner">
        <span className="report-period-icon"><FileCheck2 size={19} /></span>
        <div><strong>Vos résultats, prêts à être partagés</strong><small>Les rapports sont générés à partir des données saisies et doivent être validés avant leur partage.</small></div>
        <label><span>Période</span><select value={period} onChange={(event) => setPeriod(event.target.value)}><option>Cette année</option><option>Ce trimestre</option><option>Ce mois</option><option>Année précédente</option></select><ChevronDown size={14} /></label>
      </div>
      <div className="report-card-grid">
        {reports.map((report) => {
          const Icon = report.icon
          return <article className="report-card" key={report.id}>
            <div className="report-card-top"><span className={`report-icon report-${report.color}`}><Icon size={20} /></span><span className="report-tag">{report.tag}</span></div>
            <h2>{report.title}</h2><p>{report.detail}</p>
            <div className="report-card-period"><span><span className="report-period-dot" />{report.period}</span><button aria-label={`Options ${report.title}`}><MoreHorizontal size={18} /></button></div>
            <div className="report-card-actions"><Button icon={Download} variant="outline" onClick={() => { window.print(); notify('Choisissez « Enregistrer au format PDF » dans la fenêtre d’impression.') }}>Exporter PDF</Button><button className="report-view-button" onClick={() => notify(`Aperçu de démonstration : ${report.title}. Les données seront consolidées par l’API.`)}>Aperçu <ArrowRight size={14} /></button></div>
          </article>
        })}
        {reports.length === 0 && <EmptyState icon={FileBarChart} title="Aucun modèle trouvé" detail="Essayez avec un autre terme de recherche." />}
      </div>
      <div className="report-content-grid">
        <Panel className="report-indicators-panel">
          <PanelHeading title="Indicateurs clés" detail={`Résultats consolidés · ${period.toLocaleLowerCase('fr')}`} action={<button className="text-action" onClick={() => notify('Les indicateurs détaillés seront chargés depuis le backend.')}>Voir tout <ArrowRight size={14} /></button>} />
          <div className="indicator-list">
            <div className="indicator-row"><span className="indicator-icon indicator-green"><Globe2 size={17} /></span><span><strong>Hectares reboisés</strong><small>Objectif annuel : 180 ha</small></span><b>128,6 ha</b><div className="indicator-progress"><span style={{ width: '71%' }} /></div></div>
            <div className="indicator-row"><span className="indicator-icon indicator-blue"><UsersRound size={17} /></span><span><strong>Personnes accompagnées</strong><small>Femmes : 62% · Jeunes : 48%</small></span><b>4 806</b><div className="indicator-progress"><span style={{ width: '78%' }} /></div></div>
            <div className="indicator-row"><span className="indicator-icon indicator-orange"><Globe2 size={17} /></span><span><strong>Carbone séquestré</strong><small>Estimation des projets suivis</small></span><b>36,2 t</b><div className="indicator-progress"><span style={{ width: '58%' }} /></div></div>
            <div className="indicator-row"><span className="indicator-icon indicator-purple"><FileSpreadsheet size={17} /></span><span><strong>Budget exécuté</strong><small>Taux d’exécution consolidé</small></span><b>{formatMoney(projects.reduce((sum, item) => sum + Number(item.spent), 0))}</b><div className="indicator-progress"><span style={{ width: `${projects.reduce((sum, item) => sum + Number(item.spent), 0) / Math.max(projects.reduce((sum, item) => sum + Number(item.budget), 0), 1) * 100}%` }} /></div></div>
          </div>
          <div className="report-data-note"><span>i</span> Les indicateurs d’impact sont des exemples et doivent être confirmés par la FGC.</div>
        </Panel>
        <Panel className="recent-reports-panel">
          <PanelHeading title="Rapports récents" detail="Documents préparés pour validation" action={<button className="more-button"><MoreHorizontal size={18} /></button>} />
          <div className="recent-report-list">
            <div className="recent-report"><span className="recent-report-icon recent-green"><FileBarChart size={17} /></span><span><strong>Rapport d’activités — Juin</strong><small>Projet FGC-024 · 17 juin 2026</small></span><StatusPill>Brouillon</StatusPill></div>
            <div className="recent-report"><span className="recent-report-icon recent-blue"><FileSpreadsheet size={17} /></span><span><strong>Suivi financier — T2</strong><small>Consolidé FGC · 15 juin 2026</small></span><StatusPill>Validée</StatusPill></div>
            <div className="recent-report"><span className="recent-report-icon recent-orange"><Globe2 size={17} /></span><span><strong>Indicateurs d’impact — S1</strong><small>Consolidé FGC · 12 juin 2026</small></span><StatusPill>À vérifier</StatusPill></div>
          </div>
          <button className="feed-footer" onClick={() => notify('La liste complète des rapports sera connectée à l’API.')}>Tous les rapports <ArrowRight size={14} /></button>
        </Panel>
      </div>
      <div className="report-export-banner"><span className="export-banner-icon"><Download size={19} /></span><span><strong>Exporter vos données</strong><small>Téléchargez une synthèse CSV consultable dans Excel ou tout tableur.</small></span><Button icon={FileSpreadsheet} variant="outline" onClick={downloadCsv}>Télécharger le CSV</Button></div>
    </div>
  )
}

export function DonorsPage({ donors, projects, onDonorsChange, onOpenModal, query, notify }) {
  const [filter, setFilter] = useState('Tous')
  const filtered = useMemo(() => donors.filter((donor) => {
    const needle = query.trim().toLocaleLowerCase('fr')
    return (filter === 'Tous' || donor.access === filter)
      && (!needle || [donor.organization, donor.contact, donor.email].some((item) => item.toLocaleLowerCase('fr').includes(needle)))
  }), [donors, filter, query])
  const totalFinancing = projects.reduce((sum, project) => sum + Number(project.budget), 0)

  function toggleAccess(donor) {
    onDonorsChange((current) => current.map((item) => item.id === donor.id ? { ...item, access: item.access === 'Actif' ? 'À inviter' : 'Actif' } : item))
    notify(donor.access === 'Actif' ? `Accès suspendu pour ${donor.organization}.` : `Accès de démonstration activé pour ${donor.organization}.`)
  }

  return (
    <div className="page-content">
      <PageTitle
        eyebrow="PARTENAIRES & REDEVABILITÉ"
        title="Espace bailleurs"
        description="Gérez les partenaires et les accès sécurisés aux rapports de leurs projets."
        action={<Button icon={Plus} onClick={() => onOpenModal('donor')}>Inviter un bailleur</Button>}
      />
      <div className="donor-welcome">
        <div className="donor-welcome-mark"><ShieldCheck size={24} /></div>
        <div><strong>La transparence renforce la confiance</strong><p>Vos partenaires accèdent uniquement aux projets qui leur sont attribués et aux rapports confirmés.</p></div>
        <div className="donor-welcome-stat"><strong>{donors.filter((item) => item.access === 'Actif').length}<small>/{donors.length}</small></strong><span>accès actifs</span></div>
        <div className="donor-welcome-stat"><strong>{donors.reduce((sum, item) => sum + item.reports, 0)}</strong><span>rapports publiés</span></div>
      </div>
      <div className="stats-grid compact-stats three-stats">
        <StatCard icon={Users} label="Partenaires enregistrés" value={String(donors.length).padStart(2, '0')} note="bailleurs et partenaires" tone="green" />
        <StatCard icon={FileCheck2} label="Rapports consultables" value={String(donors.reduce((sum, item) => sum + item.reports, 0)).padStart(2, '0')} note="documents validés" tone="blue" />
        <StatCard icon={Globe2} label="Financements suivis" value={formatMoney(totalFinancing)} note="budgets prévisionnels" tone="orange" />
      </div>
      <Panel className="table-panel">
        <div className="table-toolbar">
          <div className="filter-tabs">
            {['Tous', 'Actif', 'À inviter'].map((item) => <button key={item} className={filter === item ? 'filter-tab active' : 'filter-tab'} onClick={() => setFilter(item)}>{item}<span>{item === 'Tous' ? donors.length : donors.filter((donor) => donor.access === item).length}</span></button>)}
          </div>
          <div className="table-tools"><span className="donor-security-note"><LockKeyhole size={14} /> Accès en lecture seule</span><Button icon={Download} variant="outline" onClick={() => downloadCsv('bailleurs-fgc.csv', [['Organisation', 'Contact', 'E-mail', 'Projets', 'Accès'], ...donors.map((item) => [item.organization, item.contact, item.email, item.projects, item.access])])}>Exporter</Button></div>
        </div>
        <div className="table-scroll"><table>
          <thead><tr><th>Organisation</th><th>Contact principal</th><th>Projets financés</th><th>Rapports</th><th>Accès portail</th><th>Dernière activité</th><th></th></tr></thead>
          <tbody>{filtered.map((donor) => <tr key={donor.id}>
            <td><div className="table-project"><span className={`donor-logo donor-${donor.color}`}>{donor.organization.split(' ').map((word) => word[0]).slice(0, 2).join('')}</span><span><strong>{donor.organization}</strong><small>{donor.id}</small></span></div></td>
            <td><div className="contact-cell"><strong>{donor.contact}</strong><small>{donor.email}</small></div></td><td><span className="donor-project-count">{donor.projects} {donor.projects > 1 ? 'projets' : 'projet'}</span></td><td><button className="reports-count" onClick={() => notify(`${donor.reports} rapports associés à ${donor.organization}.`)}><FileCheck2 size={14} />{donor.reports} rapports</button></td><td><StatusPill>{donor.access}</StatusPill></td><td><span className="muted-cell">Aujourd’hui, 09:42</span></td><td><button className="donor-action" onClick={() => toggleAccess(donor)}>{donor.access === 'Actif' ? 'Gérer l’accès' : 'Inviter'} <ArrowRight size={14} /></button></td>
          </tr>)}</tbody>
        </table>{filtered.length === 0 && <EmptyState icon={Search} title="Aucun partenaire trouvé" detail="Essayez une autre recherche ou invitez un bailleur." action={<Button icon={Plus} onClick={() => onOpenModal('donor')}>Inviter un bailleur</Button>} />}</div>
        <div className="table-footer"><span>Les accès bailleurs de cette interface sont des exemples de démonstration.</span><button onClick={() => notify('La connexion sécurisée et les règles d’accès seront assurées par le backend.')}>En savoir plus <ArrowRight size={14} /></button></div>
      </Panel>
      <div className="donor-access-banner"><span><LockKeyhole size={18} /></span><div><strong>Validation avant publication</strong><small>Seuls les rapports confirmés par un administrateur seront visibles par les partenaires.</small></div><button onClick={() => notify('La validation des rapports sera implémentée avec les rôles backend.')}>Paramètres de validation <ArrowRight size={14} /></button></div>
    </div>
  )
}

export function TeamPage({ team, onOpenModal, query, notify }) {
  const [role, setRole] = useState('Tous les rôles')
  const roles = [...new Set(team.map((member) => member.role))]
  const filtered = team.filter((member) => {
    const needle = query.trim().toLocaleLowerCase('fr')
    return (role === 'Tous les rôles' || member.role === role)
      && (!needle || [member.name, member.email, member.role, member.region].some((item) => item.toLocaleLowerCase('fr').includes(needle)))
  })

  return (
    <div className="page-content">
      <PageTitle
        eyebrow="COLLABORATION & ACCÈS"
        title="Équipe & utilisateurs"
        description="Attribuez les responsabilités et gérez les rôles de chaque membre."
        action={<Button icon={Plus} onClick={() => onOpenModal('team')}>Ajouter un membre</Button>}
      />
      <div className="team-summary">
        <div className="team-summary-avatars">{team.slice(0, 4).map((member) => <Avatar key={member.id} initials={member.initials} color={member.color} />)}<span className="team-extra">+{Math.max(team.length - 4, 0)}</span></div>
        <div><strong>{team.length} membres dans l’équipe</strong><small>Répartis sur {new Set(team.map((item) => item.region)).size} bases opérationnelles</small></div>
        <div className="team-role-summary"><span><i className="role-dot role-admin" />Administration</span><strong>{team.filter((item) => item.role === 'Administratrice').length}</strong><span><i className="role-dot role-field" />Terrain & projets</span><strong>{team.filter((item) => item.role.includes('Animateur') || item.role.includes('projet')).length}</strong><span><i className="role-dot role-finance" />Finances</span><strong>{team.filter((item) => item.role.includes('Financier')).length}</strong></div>
      </div>
      <div className="team-content-grid">
        <Panel className="table-panel team-table-panel">
          <div className="table-toolbar">
            <div><h2 className="table-heading">Membres</h2><p className="table-subheading">Utilisateurs autorisés sur FGC Manager</p></div>
            <div className="table-tools"><label className="select-with-icon"><UsersRound size={15} /><select value={role} onChange={(event) => setRole(event.target.value)} aria-label="Filtrer par rôle"><option>Tous les rôles</option>{roles.map((item) => <option key={item}>{item}</option>)}</select><ChevronDown size={14} /></label></div>
          </div>
          <div className="table-scroll"><table>
            <thead><tr><th>Membre</th><th>Rôle</th><th>Base</th><th>Statut</th><th><span className="sr-only">Actions</span></th></tr></thead>
            <tbody>{filtered.map((member) => <tr key={member.id}><td><div className="table-project"><Avatar initials={member.initials} color={member.color} /><span><strong>{member.name}</strong><small>{member.email}</small></span></div></td><td><span className={`role-chip role-chip-${member.color}`}>{member.role}</span></td><td>{member.region}</td><td><StatusPill>{member.status}</StatusPill></td><td><button className="row-arrow" aria-label={`Options ${member.name}`} onClick={() => notify(`Gestion du profil de ${member.name} à connecter au backend.`)}><MoreHorizontal size={17} /></button></td></tr>)}</tbody>
          </table>{filtered.length === 0 && <EmptyState icon={UsersRound} title="Aucun membre trouvé" detail="Modifiez le filtre ou ajoutez un nouveau profil." />}</div>
          <div className="table-footer"><span>Les comptes sont des données de démonstration.</span><button onClick={() => onOpenModal('team')}>Inviter un membre <ArrowRight size={14} /></button></div>
        </Panel>
        <Panel className="roles-panel">
          <PanelHeading title="Rôles & permissions" detail="Niveaux d’accès prévus" action={<button className="more-button"><MoreHorizontal size={18} /></button>} />
          <div className="role-list">
            <div className="role-item"><span className="role-icon role-admin-bg"><ShieldCheck size={17} /></span><span><strong>Administrateur</strong><small>Accès complet · validation des rapports</small></span><span className="role-count">{team.filter((item) => item.role === 'Administratrice').length}</span></div>
            <div className="role-item"><span className="role-icon role-project-bg"><FileCheck2 size={17} /></span><span><strong>Chef de projet</strong><small>Projets et activités assignés</small></span><span className="role-count">{team.filter((item) => item.role === 'Chef de projet').length}</span></div>
            <div className="role-item"><span className="role-icon role-field-bg"><UsersRound size={17} /></span><span><strong>Animateur terrain</strong><small>Collecte et suivi des bénéficiaires</small></span><span className="role-count">{team.filter((item) => item.role.toLowerCase().includes('animateur')).length}</span></div>
            <div className="role-item"><span className="role-icon role-finance-bg"><FileSpreadsheet size={17} /></span><span><strong>Financier / Comptable</strong><small>Budgets et justificatifs financiers</small></span><span className="role-count">{team.filter((item) => item.role.includes('Financier')).length}</span></div>
            <div className="role-item"><span className="role-icon role-donor-bg"><LockKeyhole size={17} /></span><span><strong>Partenaire / bailleur</strong><small>Lecture des rapports validés</small></span><span className="role-count">—</span></div>
          </div>
          <div className="role-security-note"><LockKeyhole size={15} /> Les permissions réelles seront appliquées côté API.</div>
        </Panel>
      </div>
      <div className="team-invite-banner"><span className="team-invite-icon"><Mail size={18} /></span><span><strong>Besoin d’élargir l’équipe ?</strong><small>Ajoutez les collaborateurs impliqués dans vos programmes et activités.</small></span><Button icon={Plus} variant="outline" onClick={() => onOpenModal('team')}>Ajouter un membre</Button></div>
    </div>
  )
}

export function SettingsPage({ notify }) {
  const [preferences, setPreferences] = useState({ email: true, reports: true, weekly: false })
  const [activeSection, setActiveSection] = useState('profile-settings')
  const [organization, setOrganization] = useState({
    name: 'Family Green Corporation',
    email: 'family.green.co@gmail.com',
    website: 'www.family-green.org',
    country: 'Cameroon',
  })
  const updatePreference = (key) => setPreferences((current) => ({ ...current, [key]: !current[key] }))
  const navigateSettings = (id) => {
    setActiveSection(id)
    document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'center' })
  }

  return (
    <div className="page-content">
      <PageTitle eyebrow="ESPACE DE TRAVAIL" title="Paramètres" description="Préférences de votre compte et de votre organisation." />
      <div className="settings-layout">
        <nav className="settings-nav" aria-label="Sections des paramètres">
          <button className={activeSection === 'profile-settings' ? 'settings-nav-active' : ''} onClick={() => navigateSettings('profile-settings')}><UsersRound size={16} /> Profil et organisation</button>
          <button className={activeSection === 'notification-settings' ? 'settings-nav-active' : ''} onClick={() => navigateSettings('notification-settings')}><BellRing size={16} /> Notifications</button>
          <button className={activeSection === 'access-settings' ? 'settings-nav-active' : ''} onClick={() => navigateSettings('access-settings')}><ShieldCheck size={16} /> Sécurité et accès</button>
          <button className={activeSection === 'language-settings' ? 'settings-nav-active' : ''} onClick={() => navigateSettings('language-settings')}><Globe2 size={16} /> Langue et région</button>
        </nav>
        <div className="settings-content">
          <Panel className="settings-panel" id="profile-settings">
            <PanelHeading title="Profil de l’organisation" detail="Informations visibles dans les rapports FGC" />
            <div className="org-profile"><span className="org-logo"><span>FGC</span><small>FAMILY GREEN</small></span><div><strong>Family Green Corporation</strong><small>Organisation socio-environnementale · Cameroun</small><button onClick={() => notify('Le logo organisation sera modifiable depuis le backend.')}>Modifier le logo</button></div></div>
            <div className="settings-form-grid">
              <label>Nom de l’organisation<input value={organization.name} onChange={(event) => setOrganization((current) => ({ ...current, name: event.target.value }))} /></label>
              <label>Adresse e-mail de contact<input value={organization.email} type="email" onChange={(event) => setOrganization((current) => ({ ...current, email: event.target.value }))} /></label>
              <label>Site web<input value={organization.website} onChange={(event) => setOrganization((current) => ({ ...current, website: event.target.value }))} /></label>
              <label>Pays / fuseau horaire<select value={organization.country} onChange={(event) => setOrganization((current) => ({ ...current, country: event.target.value }))}><option value="Cameroon">Cameroun (GMT+1)</option><option value="France">France (GMT+1)</option></select></label>
            </div>
            <div className="settings-actions"><span>Les changements sont locaux à cette démonstration.</span><Button onClick={() => notify('Modifications enregistrées pour cette session de démonstration.')}>Enregistrer</Button></div>
          </Panel>
          <Panel className="settings-panel" id="notification-settings">
            <PanelHeading title="Préférences de notification" detail="Choisissez les informations à recevoir" />
            <div className="preference-list">
              <Preference label="Notifications par e-mail" detail="Alertes sur les projets et activités qui vous concernent." checked={preferences.email} onChange={() => updatePreference('email')} />
              <Preference label="Validation des rapports" detail="Être informé lorsqu’un rapport attend votre validation." checked={preferences.reports} onChange={() => updatePreference('reports')} />
              <Preference label="Résumé hebdomadaire" detail="Recevoir chaque lundi un résumé de l’activité FGC." checked={preferences.weekly} onChange={() => updatePreference('weekly')} />
            </div>
          </Panel>
          <Panel className="settings-panel access-settings-panel" id="access-settings">
            <PanelHeading title="Sécurité et accès" detail="Contrôle des accès à l’espace de travail" />
            <div className="access-settings-row"><span className="language-symbol"><LockKeyhole size={18} /></span><span><strong>Authentification sécurisée</strong><small>La connexion, les sessions et les permissions seront gérées par le backend.</small></span><StatusPill>À configurer</StatusPill></div>
            <div className="access-settings-row"><span className="language-symbol"><ShieldCheck size={18} /></span><span><strong>Rôles de l’équipe</strong><small>Les rôles visibles sont des exemples et ne protègent pas encore l’accès aux données.</small></span><button className="text-action" onClick={() => notify('La gestion des permissions nécessite le backend.')}>En savoir plus <ArrowRight size={14} /></button></div>
          </Panel>
          <Panel className="settings-panel language-panel" id="language-settings">
            <div className="language-symbol"><Globe2 size={19} /></div><div><strong>Langue de l’interface</strong><small>La version de démonstration est actuellement en français. La version anglaise sera ajoutée avec les textes traduits.</small></div><span className="language-chip">Français <ChevronDown size={13} /></span>
          </Panel>
        </div>
      </div>
    </div>
  )
}

function Preference({ label, detail, checked, onChange }) {
  return <div className="preference-row"><span><strong>{label}</strong><small>{detail}</small></span><button className={`switch ${checked ? 'switch-on' : ''}`} role="switch" aria-checked={checked} aria-label={label} onClick={onChange}><span /></button></div>
}

