import { useEffect, useMemo, useRef, useState } from 'react'
import { ArrowDownToLine, ArrowRight, BadgeCheck, BellRing, Check, Download, FileBarChart, FileCheck2, FileSpreadsheet, Globe2, KeyRound, LockKeyhole, Mail, MoreHorizontal, Plus, RefreshCw, Search, ShieldCheck, Trash2, Users, UsersRound } from 'lucide-react'
import { roleLabels } from '../api/labels.js'
import { Avatar, Button, EmptyState, FilterSelect, PageTitle, Panel, PanelHeading, StatCard, StatusPill } from '../components/ui.jsx'
import { formatDate, formatMoney } from '../utils/formatters.js'
import { downloadCsv } from '../utils/csv.js'

const number = (value) => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 }).format(Number(value) || 0)
const reportTypeNames = { activity: 'Activités', financial: 'Financier', consolidated: 'Consolidé' }

const reportTemplates = [
  { type: 'activity', title: 'Rapport d’activités', detail: 'Activités réalisées, sessions terrain et bénéficiaires d’un projet.', period: 'Un projet · période au choix', icon: FileBarChart, color: 'green', tag: 'ACTIVITÉS' },
  { type: 'financial', title: 'Rapport financier', detail: 'Budget prévisionnel, dépenses validées et écarts par ligne budgétaire.', period: 'Un projet · exportable en CSV', icon: FileSpreadsheet, color: 'blue', tag: 'FINANCES' },
  { type: 'consolidated', title: 'Rapport consolidé', detail: 'Synthèse de tous les projets : budgets, bénéficiaires et indicateurs.', period: 'Tous les projets', icon: Globe2, color: 'orange', tag: 'CONSOLIDÉ' },
]

const formatDateTime = (value) => (value ? new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value)) : 'Jamais')

export function ReportsPage({ reports, dashboard, projects, query, user, onOpenModal, onReportAction }) {
  const [busy, setBusy] = useState(null)
  const canGenerate = ['admin', 'chef_projet', 'financier'].includes(user.role)
  const needle = query.trim().toLocaleLowerCase('fr')
  const templates = reportTemplates.filter((item) => !needle || [item.title, item.detail, item.tag].some((value) => value.toLocaleLowerCase('fr').includes(needle)))
  const filteredReports = reports.filter((report) => !needle || [report.title, report.project?.title, report.project?.code].some((value) => String(value ?? '').toLocaleLowerCase('fr').includes(needle)))
  const stats = dashboard || {}
  const hectares = (stats.environmentalIndicators || []).find((item) => item.unit === 'ha')

  async function run(report, action) {
    setBusy(`${report.id}-${action}`)
    await onReportAction(report, action)
    setBusy(null)
  }

  function exportSummary() {
    downloadCsv('synthese-fgc.csv', [
      ['Code', 'Projet', 'Statut', 'Budget (FCFA)', 'Dépenses validées (FCFA)', 'Avancement (%)', 'Bénéficiaires'],
      ...projects.map((project) => [project.code, project.name, project.status, project.budget, project.spent, project.progress, project.beneficiaries]),
    ])
  }

  return (
    <div className="page-content">
      <PageTitle
        eyebrow="REDEVABILITÉ & TRANSPARENCE"
        title="Rapports & indicateurs"
        description={user.role === 'bailleur' ? 'Consultez les rapports validés des projets que vous financez.' : 'Générez des rapports PDF pour l’équipe et les bailleurs.'}
        action={canGenerate && <Button icon={Plus} onClick={() => onOpenModal('report')}>Générer un rapport</Button>}
      />
      <div className="report-period-banner">
        <span className="report-period-icon"><FileCheck2 size={19} /></span>
        <div><strong>Vos résultats, prêts à être partagés</strong><small>Les rapports sont produits à partir des données saisies. Un bailleur ne voit un rapport qu’après sa validation par un administrateur.</small></div>
      </div>
      {canGenerate && <div className="report-card-grid">
        {templates.map((template) => {
          const Icon = template.icon
          return <article className="report-card" key={template.type}>
            <div className="report-card-top"><span className={`report-icon report-${template.color}`}><Icon size={20} /></span><span className="report-tag">{template.tag}</span></div>
            <h2>{template.title}</h2><p>{template.detail}</p>
            <div className="report-card-period"><span><span className="report-period-dot" />{template.period}</span></div>
            <div className="report-card-actions"><Button icon={Plus} variant="outline" onClick={() => onOpenModal('report', { type: template.type })}>Générer</Button></div>
          </article>
        })}
      </div>}
      <Panel className="table-panel">
        <PanelHeading title={user.role === 'bailleur' ? 'Rapports disponibles' : 'Rapports générés'} detail={`${reports.length} rapport(s)`} />
        <div className="table-scroll"><table>
          <thead><tr><th>Rapport</th><th>Type</th><th>Projet</th><th>Période</th><th>Statut</th><th><span className="sr-only">Actions</span></th></tr></thead>
          <tbody>{filteredReports.map((report) => (
            <tr key={report.id}>
              <td><div className="table-project"><span className="recent-report-icon recent-green"><FileBarChart size={16} /></span><span><strong>{report.title}</strong><small>Par {report.generatedBy?.fullName || '—'} · {formatDateTime(report.createdAt)}</small></span></div></td>
              <td><span className="type-chip">{reportTypeNames[report.type]}</span></td>
              <td>{report.project ? report.project.code : <span className="muted-cell">Tous</span>}</td>
              <td>{formatDate(report.periodStart)} → {formatDate(report.periodEnd)}</td>
              <td><StatusPill>{report.statusLabel}</StatusPill></td>
              <td>
                <div className="row-actions">
                  {report.hasFile && <button className="row-action" disabled={busy === `${report.id}-download`} onClick={() => run(report, 'download')}><Download size={13} /> PDF</button>}
                  {report.type === 'financial' && report.status !== 'generating' && <button className="row-action" onClick={() => run(report, 'export')}><FileSpreadsheet size={13} /> CSV</button>}
                  {user.role === 'admin' && report.status === 'draft' && <button className="row-action row-action-primary" disabled={busy === `${report.id}-validate`} onClick={() => run(report, 'validate')}><Check size={13} /> Valider</button>}
                  {canGenerate && ['failed', 'draft'].includes(report.status) && <button className="row-action" onClick={() => run(report, 'regenerate')}><RefreshCw size={13} /> Régénérer</button>}
                  {user.role === 'admin' && report.status !== 'validated' && <button className="row-action row-action-danger" onClick={() => window.confirm(`Supprimer le rapport « ${report.title} » ?`) && run(report, 'delete')}><Trash2 size={13} /></button>}
                </div>
              </td>
            </tr>
          ))}</tbody>
        </table>{filteredReports.length === 0 && <EmptyState icon={FileBarChart} title="Aucun rapport" detail={canGenerate ? 'Générez un premier rapport à partir des modèles ci-dessus.' : 'Les rapports validés de vos projets apparaîtront ici.'} />}</div>
      </Panel>
      <div className="report-content-grid">
        <Panel className="report-indicators-panel">
          <PanelHeading title="Indicateurs clés" detail="Résultats consolidés de vos projets" />
          <div className="indicator-list">
            <div className="indicator-row"><span className="indicator-icon indicator-green"><Globe2 size={17} /></span><span><strong>Hectares reboisés</strong><small>{hectares ? `Objectif : ${number(hectares.target)} ha` : 'Indicateur à définir sur un projet'}</small></span><b>{number(stats.hectaresReforested)} ha</b><div className="indicator-progress"><span style={{ width: `${Math.min(hectares?.rate || 0, 100)}%` }} /></div></div>
            <div className="indicator-row"><span className="indicator-icon indicator-blue"><UsersRound size={17} /></span><span><strong>Personnes accompagnées</strong><small>Femmes : {number(stats.beneficiaries?.womenShare)}% · Jeunes : {number(stats.beneficiaries?.youthShare)}%</small></span><b>{number(stats.beneficiaries?.peopleReached)}</b><div className="indicator-progress"><span style={{ width: `${Math.min(stats.beneficiaries?.womenShare || 0, 100)}%` }} /></div></div>
            <div className="indicator-row"><span className="indicator-icon indicator-orange"><FileSpreadsheet size={17} /></span><span><strong>Ventes BioFerNa</strong><small>Marge : {number(stats.agr?.marginRate)}%</small></span><b>{formatMoney(stats.agr?.revenue)}</b><div className="indicator-progress"><span style={{ width: `${Math.min(stats.agr?.marginRate || 0, 100)}%` }} /></div></div>
            <div className="indicator-row"><span className="indicator-icon indicator-purple"><FileSpreadsheet size={17} /></span><span><strong>Budget exécuté</strong><small>Taux d’exécution : {number(stats.budget?.consumptionRate)}%</small></span><b>{formatMoney(stats.budget?.spent)}</b><div className="indicator-progress"><span style={{ width: `${Math.min(stats.budget?.consumptionRate || 0, 100)}%` }} /></div></div>
          </div>
        </Panel>
        <Panel className="recent-reports-panel">
          <PanelHeading title="Indicateurs environnementaux" detail="Cibles et réalisations déclarées sur les projets" />
          <div className="recent-report-list">
            {(stats.environmentalIndicators || []).map((indicator) => <div className="recent-report" key={indicator.name}><span className="recent-report-icon recent-green"><Globe2 size={17} /></span><span><strong>{indicator.name}</strong><small>{number(indicator.achieved)} / {number(indicator.target)} {indicator.unit}</small></span><StatusPill>{`${number(indicator.rate)}%`}</StatusPill></div>)}
            {(stats.environmentalIndicators || []).length === 0 && <p className="muted-note">Aucun indicateur environnemental défini.</p>}
          </div>
        </Panel>
      </div>
      {user.role !== 'bailleur' && <div className="report-export-banner"><span className="export-banner-icon"><Download size={19} /></span><span><strong>Exporter vos données</strong><small>Téléchargez la synthèse des projets au format CSV, lisible dans Excel.</small></span><Button icon={ArrowDownToLine} variant="outline" onClick={exportSummary}>Télécharger le CSV</Button></div>}
    </div>
  )
}

const accessFilters = ['Tous', 'Actif', 'Invité', 'Sans accès', 'Suspendu']

export function DonorsPage({ donors, projects, reports, query, user, onOpenModal, onAccess }) {
  const [filter, setFilter] = useState('Tous')
  const [busy, setBusy] = useState(null)
  const isAdmin = user.role === 'admin'
  const reportCount = useMemo(() => {
    const counts = {}
    for (const donor of donors) {
      const ids = projects.filter((project) => project.donorId === donor.id).map((project) => project.id)
      counts[donor.id] = reports.filter((report) => report.status === 'validated' && ids.includes(report.project?.id)).length
    }
    return counts
  }, [donors, projects, reports])
  const filtered = useMemo(() => donors.filter((donor) => {
    const needle = query.trim().toLocaleLowerCase('fr')
    return (filter === 'Tous' || donor.access === filter)
      && (!needle || [donor.organization, donor.contact, donor.email].some((item) => item.toLocaleLowerCase('fr').includes(needle)))
  }), [donors, filter, query])
  const funded = projects.filter((project) => project.donorId).reduce((sum, project) => sum + project.budget, 0)
  const published = Object.values(reportCount).reduce((sum, value) => sum + value, 0)

  async function toggle(donor) {
    const grant = ['none', 'disabled'].includes(donor.accessCode)
    if (grant && !donor.email) return
    setBusy(donor.id)
    await onAccess(donor, grant)
    setBusy(null)
  }

  return (
    <div className="page-content">
      <PageTitle
        eyebrow="PARTENAIRES & REDEVABILITÉ"
        title="Espace bailleurs"
        description="Gérez les partenaires et les accès sécurisés aux rapports de leurs projets."
        action={isAdmin && <Button icon={Plus} onClick={() => onOpenModal('donor')}>Ajouter un bailleur</Button>}
      />
      <div className="donor-welcome">
        <div className="donor-welcome-mark"><ShieldCheck size={24} /></div>
        <div><strong>La transparence renforce la confiance</strong><p>Vos partenaires accèdent uniquement aux projets qu’ils financent et aux rapports validés.</p></div>
        <div className="donor-welcome-stat"><strong>{donors.filter((item) => item.accessCode === 'active').length}<small>/{donors.length}</small></strong><span>accès actifs</span></div>
        <div className="donor-welcome-stat"><strong>{published}</strong><span>rapports publiés</span></div>
      </div>
      <div className="stats-grid compact-stats three-stats">
        <StatCard icon={Users} label="Partenaires enregistrés" value={String(donors.length).padStart(2, '0')} note="bailleurs et partenaires" tone="green" />
        <StatCard icon={FileCheck2} label="Rapports consultables" value={String(published).padStart(2, '0')} note="rapports validés" tone="blue" />
        <StatCard icon={Globe2} label="Financements suivis" value={formatMoney(funded)} note="budgets des projets financés" tone="orange" />
      </div>
      <Panel className="table-panel">
        <div className="table-toolbar">
          <div className="filter-tabs">
            {accessFilters.map((item) => <button key={item} className={filter === item ? 'filter-tab active' : 'filter-tab'} onClick={() => setFilter(item)}>{item}<span>{item === 'Tous' ? donors.length : donors.filter((donor) => donor.access === item).length}</span></button>)}
          </div>
          <div className="table-tools"><span className="donor-security-note"><LockKeyhole size={14} /> Accès en lecture seule</span><Button icon={Download} variant="outline" onClick={() => downloadCsv('bailleurs-fgc.csv', [['Organisation', 'Contact', 'E-mail', 'Projets', 'Accès'], ...donors.map((item) => [item.organization, item.contact, item.email, item.projects, item.access])])}>Exporter</Button></div>
        </div>
        <div className="table-scroll"><table>
          <thead><tr><th>Organisation</th><th>Contact principal</th><th>Projets financés</th><th>Rapports</th><th>Accès portail</th><th>Dernière connexion</th><th></th></tr></thead>
          <tbody>{filtered.map((donor) => {
            const grant = ['none', 'disabled'].includes(donor.accessCode)
            return <tr key={donor.id}>
              <td><div className="table-project"><span className={`donor-logo donor-${donor.color}`}>{donor.organization.split(' ').map((word) => word[0]).slice(0, 2).join('')}</span><span><strong>{donor.organization}</strong><small>{donor.country || '—'}</small></span></div></td>
              <td><div className="contact-cell"><strong>{donor.contact}</strong><small>{donor.email || 'Pas d’e-mail'}</small></div></td>
              <td><span className="donor-project-count">{donor.projects} {donor.projects > 1 ? 'projets' : 'projet'}</span></td>
              <td><span className="reports-count"><FileCheck2 size={14} />{reportCount[donor.id] || 0} rapport(s)</span></td>
              <td><StatusPill>{donor.access}</StatusPill></td>
              <td><span className="muted-cell">{formatDateTime(donor.lastLoginAt)}</span></td>
              <td>{isAdmin && <button className="donor-action" disabled={busy === donor.id || (grant && !donor.email)} title={grant && !donor.email ? 'Ajoutez d’abord une adresse e-mail' : undefined} onClick={() => toggle(donor)}>{grant ? 'Ouvrir l’accès' : 'Suspendre'} <ArrowRight size={14} /></button>}</td>
            </tr>
          })}</tbody>
        </table>{filtered.length === 0 && <EmptyState icon={Search} title="Aucun partenaire trouvé" detail="Essayez une autre recherche ou ajoutez un bailleur." action={isAdmin && <Button icon={Plus} onClick={() => onOpenModal('donor')}>Ajouter un bailleur</Button>} />}</div>
        <div className="table-footer"><span>À l’ouverture de l’accès, le bailleur reçoit par e-mail un mot de passe temporaire.</span></div>
      </Panel>
      <div className="donor-access-banner"><span><LockKeyhole size={18} /></span><div><strong>Validation avant publication</strong><small>Seuls les rapports validés par un administrateur sont visibles par les partenaires.</small></div></div>
    </div>
  )
}

function MemberMenu({ member, onAction }) {
  const [open, setOpen] = useState(false)
  const ref = useRef(null)

  useEffect(() => {
    if (!open) return undefined
    const close = (event) => {
      if (ref.current && !ref.current.contains(event.target)) setOpen(false)
    }
    document.addEventListener('mousedown', close)
    return () => document.removeEventListener('mousedown', close)
  }, [open])

  return (
    <div className="row-menu-wrap" ref={ref}>
      <button className="row-arrow" aria-label={`Options ${member.name}`} aria-expanded={open} onClick={() => setOpen((value) => !value)}><MoreHorizontal size={17} /></button>
      {open && (
        <div className="row-menu">
          <button onClick={() => { setOpen(false); onAction(member, 'reset') }}>Envoyer un nouveau mot de passe</button>
          <button onClick={() => { setOpen(false); onAction(member, 'toggle') }}>{member.active ? 'Désactiver le compte' : 'Réactiver le compte'}</button>
        </div>
      )}
    </div>
  )
}

export function TeamPage({ team, query, user, onOpenModal, onUserAction }) {
  const [role, setRole] = useState('Tous les rôles')
  const roles = [...new Set(team.map((member) => member.role))]
  const count = (code) => team.filter((member) => member.roleCode === code).length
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
        <div className="team-summary-avatars">{team.slice(0, 4).map((member) => <Avatar key={member.id} initials={member.initials} color={member.color} />)}{team.length > 4 && <span className="team-extra">+{team.length - 4}</span>}</div>
        <div><strong>{team.length} comptes sur FGC Manager</strong><small>{team.filter((member) => member.active).length} actifs · répartis sur {new Set(team.map((item) => item.region)).size} bases</small></div>
        <div className="team-role-summary"><span><i className="role-dot role-admin" />Administration</span><strong>{count('admin')}</strong><span><i className="role-dot role-field" />Terrain & projets</span><strong>{count('animateur') + count('chef_projet')}</strong><span><i className="role-dot role-finance" />Finances</span><strong>{count('financier')}</strong></div>
      </div>
      <div className="team-content-grid">
        <Panel className="table-panel team-table-panel">
          <div className="table-toolbar">
            <div><h2 className="table-heading">Membres</h2><p className="table-subheading">Utilisateurs autorisés sur FGC Manager</p></div>
            <div className="table-tools"><FilterSelect icon={UsersRound} label="Filtrer par rôle" value={role} onChange={setRole} options={[{ value: 'Tous les rôles', label: 'Tous les rôles', count: team.length }, ...roles.map((item) => ({ value: item, label: item, count: team.filter((member) => member.role === item).length }))]} /></div>
          </div>
          <div className="table-scroll"><table>
            <thead><tr><th>Membre</th><th>Rôle</th><th>Base</th><th>Statut</th><th><span className="sr-only">Actions</span></th></tr></thead>
            <tbody>{filtered.map((member) => <tr key={member.id}><td><div className="table-project"><Avatar initials={member.initials} color={member.color} /><span><strong>{member.name}</strong><small>{member.email}</small></span></div></td><td><span className={`role-chip role-chip-${member.color}`}>{member.role}</span></td><td>{member.region}</td><td><StatusPill>{member.mustChangePassword && member.active ? 'Invité' : member.status}</StatusPill></td><td>{member.id !== user.id && <MemberMenu member={member} onAction={onUserAction} />}</td></tr>)}</tbody>
          </table>{filtered.length === 0 && <EmptyState icon={UsersRound} title="Aucun membre trouvé" detail="Modifiez le filtre ou ajoutez un nouveau profil." />}</div>
          <div className="table-footer"><span>« Invité » : le membre n’a pas encore choisi son mot de passe.</span><button onClick={() => onOpenModal('team')}>Ajouter un membre <ArrowRight size={14} /></button></div>
        </Panel>
        <Panel className="roles-panel">
          <PanelHeading title="Rôles & permissions" detail="Niveaux d’accès appliqués par l’API" />
          <div className="role-list">
            <div className="role-item"><span className="role-icon role-admin-bg"><ShieldCheck size={17} /></span><span><strong>{roleLabels.admin}</strong><small>Accès complet · validation des rapports</small></span><span className="role-count">{count('admin')}</span></div>
            <div className="role-item"><span className="role-icon role-project-bg"><FileCheck2 size={17} /></span><span><strong>{roleLabels.chef_projet}</strong><small>Projets, activités et rapports</small></span><span className="role-count">{count('chef_projet')}</span></div>
            <div className="role-item"><span className="role-icon role-field-bg"><UsersRound size={17} /></span><span><strong>{roleLabels.animateur}</strong><small>Collecte terrain et bénéficiaires</small></span><span className="role-count">{count('animateur')}</span></div>
            <div className="role-item"><span className="role-icon role-finance-bg"><FileSpreadsheet size={17} /></span><span><strong>{roleLabels.financier}</strong><small>Validation des dépenses, recettes</small></span><span className="role-count">{count('financier')}</span></div>
            <div className="role-item"><span className="role-icon role-donor-bg"><LockKeyhole size={17} /></span><span><strong>{roleLabels.bailleur}</strong><small>Lecture des rapports validés</small></span><span className="role-count">{count('bailleur')}</span></div>
          </div>
          <div className="role-security-note"><LockKeyhole size={15} /> Administrateur et Financier se connectent avec un code envoyé par e-mail.</div>
        </Panel>
      </div>
      <div className="team-invite-banner"><span className="team-invite-icon"><Mail size={18} /></span><span><strong>Besoin d’élargir l’équipe ?</strong><small>Le nouveau membre reçoit un mot de passe temporaire par e-mail.</small></span><Button icon={Plus} variant="outline" onClick={() => onOpenModal('team')}>Ajouter un membre</Button></div>
    </div>
  )
}

export function SettingsPage({ user, notify, onSaveProfile, onChangePassword }) {
  const [preferences, setPreferences] = useState({ email: true, reports: true, weekly: false })
  const [activeSection, setActiveSection] = useState('profile-settings')
  const [profile, setProfile] = useState({ firstName: user.firstName, lastName: user.lastName, phone: user.phone || '' })
  const [passwords, setPasswords] = useState({ current: '', next: '', confirm: '' })
  const [saving, setSaving] = useState(false)
  const updatePreference = (key) => setPreferences((current) => ({ ...current, [key]: !current[key] }))
  const navigateSettings = (id) => {
    setActiveSection(id)
    document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'center' })
  }
  const twoFactor = ['admin', 'financier'].includes(user.role)

  async function saveProfile() {
    setSaving(true)
    await onSaveProfile({ firstName: profile.firstName.trim(), lastName: profile.lastName.trim(), phone: profile.phone.trim() })
    setSaving(false)
  }

  async function savePassword(event) {
    event.preventDefault()
    if (passwords.next !== passwords.confirm) {
      notify('Les deux nouveaux mots de passe ne sont pas identiques.', 'error')
      return
    }
    if (await onChangePassword(passwords.current, passwords.next)) setPasswords({ current: '', next: '', confirm: '' })
  }

  return (
    <div className="page-content">
      <PageTitle eyebrow="ESPACE DE TRAVAIL" title="Paramètres" description="Votre profil, votre mot de passe et vos préférences." />
      <div className="settings-layout">
        <nav className="settings-nav" aria-label="Sections des paramètres">
          <button className={activeSection === 'profile-settings' ? 'settings-nav-active' : ''} onClick={() => navigateSettings('profile-settings')}><UsersRound size={16} /> Mon profil</button>
          <button className={activeSection === 'password-settings' ? 'settings-nav-active' : ''} onClick={() => navigateSettings('password-settings')}><KeyRound size={16} /> Mot de passe</button>
          <button className={activeSection === 'notification-settings' ? 'settings-nav-active' : ''} onClick={() => navigateSettings('notification-settings')}><BellRing size={16} /> Notifications</button>
          <button className={activeSection === 'access-settings' ? 'settings-nav-active' : ''} onClick={() => navigateSettings('access-settings')}><ShieldCheck size={16} /> Sécurité et accès</button>
          <button className={activeSection === 'language-settings' ? 'settings-nav-active' : ''} onClick={() => navigateSettings('language-settings')}><Globe2 size={16} /> Langue</button>
        </nav>
        <div className="settings-content">
          <Panel className="settings-panel" id="profile-settings">
            <PanelHeading title="Mon profil" detail="Informations de votre compte FGC Manager" />
            <div className="org-profile"><Avatar initials={user.initials} color="green" /><div><strong>{user.fullName}</strong><small>{roleLabels[user.role]} · {user.region || 'FGC'}</small></div></div>
            <div className="settings-form-grid">
              <label>Prénom<input value={profile.firstName} onChange={(event) => setProfile((current) => ({ ...current, firstName: event.target.value }))} /></label>
              <label>Nom<input value={profile.lastName} onChange={(event) => setProfile((current) => ({ ...current, lastName: event.target.value }))} /></label>
              <label>Adresse e-mail<input value={user.email} disabled /></label>
              <label>Téléphone<input value={profile.phone} onChange={(event) => setProfile((current) => ({ ...current, phone: event.target.value }))} placeholder="6XX XX XX XX" /></label>
            </div>
            <div className="settings-actions"><span>L’adresse e-mail et le rôle sont gérés par l’administrateur.</span><Button disabled={saving || !profile.firstName.trim() || !profile.lastName.trim()} onClick={saveProfile}>{saving ? 'Enregistrement…' : 'Enregistrer'}</Button></div>
          </Panel>
          <Panel className="settings-panel" id="password-settings">
            <PanelHeading title="Mot de passe" detail="Au moins 10 caractères" />
            <form onSubmit={savePassword}>
              <div className="settings-form-grid">
                <label>Mot de passe actuel<input type="password" autoComplete="current-password" required value={passwords.current} onChange={(event) => setPasswords((current) => ({ ...current, current: event.target.value }))} /></label>
                <span />
                <label>Nouveau mot de passe<input type="password" autoComplete="new-password" minLength={10} required value={passwords.next} onChange={(event) => setPasswords((current) => ({ ...current, next: event.target.value }))} /></label>
                <label>Confirmation<input type="password" autoComplete="new-password" minLength={10} required value={passwords.confirm} onChange={(event) => setPasswords((current) => ({ ...current, confirm: event.target.value }))} /></label>
              </div>
              <div className="settings-actions"><span>Vos autres sessions restent ouvertes jusqu’à leur expiration.</span><Button type="submit">Changer le mot de passe</Button></div>
            </form>
          </Panel>
          <Panel className="settings-panel" id="notification-settings">
            <PanelHeading title="Préférences de notification" detail="Choisissez les informations à recevoir" />
            <div className="preference-list">
              <Preference label="Notifications par e-mail" detail="Alertes sur les projets et activités qui vous concernent." checked={preferences.email} onChange={() => updatePreference('email')} />
              <Preference label="Validation des rapports" detail="Être informé lorsqu’un rapport attend votre validation." checked={preferences.reports} onChange={() => updatePreference('reports')} />
              <Preference label="Résumé hebdomadaire" detail="Recevoir chaque lundi un résumé de l’activité FGC." checked={preferences.weekly} onChange={() => updatePreference('weekly')} />
            </div>
            <div className="settings-actions"><span>Ces préférences ne sont pas encore enregistrées sur le serveur.</span></div>
          </Panel>
          <Panel className="settings-panel access-settings-panel" id="access-settings">
            <PanelHeading title="Sécurité et accès" detail="Protection de votre compte" />
            <div className="access-settings-row"><span className="language-symbol"><LockKeyhole size={18} /></span><span><strong>Double authentification</strong><small>{twoFactor ? 'Un code à 6 chiffres vous est envoyé par e-mail à chaque connexion.' : 'Réservée aux comptes Administrateur et Financier.'}</small></span><StatusPill>{twoFactor ? 'Actif' : 'Inactif'}</StatusPill></div>
            <div className="access-settings-row"><span className="language-symbol"><BadgeCheck size={18} /></span><span><strong>Votre rôle : {roleLabels[user.role]}</strong><small>Les droits de chaque rôle sont appliqués par le serveur, quelle que soit la page affichée.</small></span></div>
          </Panel>
          <Panel className="settings-panel language-panel" id="language-settings">
            <div className="language-symbol"><Globe2 size={19} /></div><div><strong>Langue des messages</strong><small>Langue des e-mails et des messages d’erreur du serveur. L’interface reste en français pour le moment.</small></div>
            <select className="language-chip" value={user.locale} onChange={(event) => onSaveProfile({ locale: event.target.value })} aria-label="Langue des messages"><option value="fr">Français</option><option value="en">English</option></select>
          </Panel>
        </div>
      </div>
    </div>
  )
}

function Preference({ label, detail, checked, onChange }) {
  return <div className="preference-row"><span><strong>{label}</strong><small>{detail}</small></span><button className={`switch ${checked ? 'switch-on' : ''}`} role="switch" aria-checked={checked} aria-label={label} onClick={onChange}><span /></button></div>
}
