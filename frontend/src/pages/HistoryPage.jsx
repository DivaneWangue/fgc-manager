import { useEffect, useState } from 'react'
import { Download, History, LogIn, Search, ShieldCheck, UsersRound } from 'lucide-react'
import { api } from '../api/client.js'
import { auditLabels } from '../api/labels.js'
import { Avatar, Button, EmptyState, FilterSelect, PageTitle, Panel, StatCard } from '../components/ui.jsx'
import { downloadCsv } from '../utils/csv.js'

const PAGE_SIZE = 25
const scopes = [
  { value: 'auth.', label: 'Connexions' },
  { value: '', label: 'Toutes les actions' },
]

const entityNames = { project: 'Projet', expense: 'Dépense', revenue: 'Recette', report: 'Rapport', user: 'Compte', donor: 'Bailleur', agr_product: 'Produit BioFerNa' }

function describe(item) {
  if (item.action.startsWith('auth.')) return 'Connexion réussie'
  if (!item.entityType) return '—'
  return `${entityNames[item.entityType] || item.entityType}${item.entityId ? ` n° ${item.entityId}` : ''}`
}

const formatDateTime = (value) => new Intl.DateTimeFormat('fr-FR', { dateStyle: 'full', timeStyle: 'medium' }).format(new Date(value))

// Historique du journal d'audit (réservé à l'administrateur) : connexions par défaut,
// ou toutes les actions sensibles, avec filtres par utilisateur et par période.
export default function HistoryPage({ team = [], query }) {
  const [scope, setScope] = useState('auth.')
  const [userId, setUserId] = useState('')
  const [from, setFrom] = useState('')
  const [to, setTo] = useState('')
  const [page, setPage] = useState(1)
  const [result, setResult] = useState({ key: null, items: [], meta: null, error: null })
  const key = JSON.stringify({ scope, userId, from, to, page })

  useEffect(() => {
    let cancelled = false
    api('/audit-logs', { query: { action: scope, userId, from, to, page, limit: PAGE_SIZE } })
      .then((response) => !cancelled && setResult({ key, items: response.items, meta: response.meta, error: null }))
      .catch((exception) => !cancelled && setResult({ key, items: [], meta: null, error: exception.message }))
    return () => { cancelled = true }
  }, [key, scope, userId, from, to, page])

  const loading = result.key !== key
  const needle = query.trim().toLocaleLowerCase('fr')
  const rows = result.items.filter((item) => !needle || [item.user?.fullName, auditLabels[item.action], item.action, item.ipAddress].some((value) => String(value ?? '').toLocaleLowerCase('fr').includes(needle)))
  const total = result.meta?.total ?? 0
  const pages = Math.max(result.meta?.pages ?? 1, 1)
  const distinctUsers = new Set(result.items.map((item) => item.user?.id).filter(Boolean)).size
  const change = (setter) => (value) => { setter(value); setPage(1) }

  return (
    <div className="page-content">
      <PageTitle
        eyebrow="SÉCURITÉ & TRAÇABILITÉ"
        title="Historique des connexions"
        description="Qui s’est connecté, quand et depuis quelle adresse. Basculez sur « Toutes les actions » pour voir le journal complet."
        action={<Button icon={Download} variant="outline" disabled={rows.length === 0} onClick={() => downloadCsv('historique-fgc.csv', [['Date', 'Utilisateur', 'Action', 'Adresse IP'], ...rows.map((item) => [item.createdAt, item.user?.fullName || 'Système', auditLabels[item.action] || item.action, item.ipAddress || ''])])}>Exporter</Button>}
      />
      <div className="stats-grid compact-stats three-stats">
        <StatCard icon={scope ? LogIn : History} label={scope ? 'Connexions trouvées' : 'Actions trouvées'} value={new Intl.NumberFormat('fr-FR').format(total)} note="selon les filtres choisis" tone="green" />
        <StatCard icon={UsersRound} label="Utilisateurs sur cette page" value={String(distinctUsers).padStart(2, '0')} note={`page ${page} sur ${pages}`} tone="blue" />
        <StatCard icon={ShieldCheck} label="Conservation" value="Journal d’audit" note="les entrées ne peuvent pas être modifiées" tone="purple" />
      </div>
      <Panel className="table-panel">
        <div className="table-toolbar history-toolbar">
          <div className="filter-tabs">
            {scopes.map((item) => <button key={item.label} className={scope === item.value ? 'filter-tab active' : 'filter-tab'} onClick={() => change(setScope)(item.value)}>{item.label}</button>)}
          </div>
          <div className="table-tools">
            <FilterSelect icon={UsersRound} label="Filtrer par utilisateur" value={userId} onChange={change(setUserId)} options={[{ value: '', label: 'Tous les utilisateurs' }, ...team.map((member) => ({ value: String(member.id), label: member.name }))]} />
            <label className="history-date"><span>Du</span><input type="date" value={from} max={to || undefined} onChange={(event) => change(setFrom)(event.target.value)} /></label>
            <label className="history-date"><span>au</span><input type="date" value={to} min={from || undefined} onChange={(event) => change(setTo)(event.target.value)} /></label>
          </div>
        </div>
        <div className="table-scroll table-scroll-clean"><table>
          <thead><tr><th>Utilisateur</th><th>Action</th><th>Date et heure</th><th>Adresse IP</th></tr></thead>
          <tbody>{rows.map((item) => (
            <tr key={item.id}>
              <td><div className="table-project"><Avatar initials={item.user?.initials || 'FGC'} src={item.user?.avatar} color={item.action === 'auth.donor_login' ? 'pink' : 'green'} /><span><strong>{item.user?.fullName || 'Système'}</strong><small>{describe(item)}</small></span></div></td>
              <td><span className="type-chip">{auditLabels[item.action] || item.action}</span></td>
              <td>{formatDateTime(item.createdAt)}</td>
              <td><span className="muted-cell">{item.ipAddress || '—'}</span></td>
            </tr>
          ))}</tbody>
        </table>
        {!loading && rows.length === 0 && <EmptyState icon={Search} title={result.error ? 'Historique indisponible' : 'Aucune entrée'} detail={result.error || 'Aucune entrée ne correspond à ces filtres.'} />}
        {loading && <p className="muted-note history-loading">Chargement de l’historique…</p>}
        </div>
        <div className="table-footer">
          <span>{total ? <>Entrées <strong>{(page - 1) * PAGE_SIZE + 1}</strong> à <strong>{Math.min(page * PAGE_SIZE, total)}</strong> sur <strong>{total}</strong></> : 'Aucune entrée'}</span>
          <div><button disabled={page <= 1 || loading} onClick={() => setPage(page - 1)}>Précédent</button><button className="pagination-active">{page}</button><button disabled={page >= pages || loading} onClick={() => setPage(page + 1)}>Suivant</button></div>
        </div>
      </Panel>
    </div>
  )
}
