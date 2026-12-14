import { useMemo, useState } from 'react'
import { ArrowDownRight, ArrowRight, ArrowUpRight, ArrowUpToLine, Check, Download, FileCheck2, FileSpreadsheet, Filter, Paperclip, Plus, ReceiptText, Send, TrendingUp, Wallet, X } from 'lucide-react'
import { canAccess, canValidateExpenses } from '../api/labels.js'
import { Button, EmptyState, FilterSelect, PageTitle, Panel, PanelHeading, ProgressBar, StatCard, StatusPill } from '../components/ui.jsx'
import { formatDate, formatMoney } from '../utils/formatters.js'
import { downloadCsv } from '../utils/csv.js'

const donutColors = ['#67a16d', '#7f9bbb', '#d6a168', '#a18bbd']
const dotClasses = ['dot-one', 'dot-two', 'dot-three', 'dot-four']
const number = (value) => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 }).format(Number(value) || 0)
const percent = (part, total) => (total ? Math.round((part / total) * 100) : 0)

// Répartition des dépenses validées par ligne budgétaire (3 premières + « Autres »).
function breakdown(expenses) {
  const totals = {}
  for (const expense of expenses) totals[expense.category] = (totals[expense.category] || 0) + expense.amount
  const sorted = Object.entries(totals).sort((a, b) => b[1] - a[1])
  const top = sorted.slice(0, 3)
  const rest = sorted.slice(3).reduce((sum, [, amount]) => sum + amount, 0)
  if (rest > 0) top.push(['Autres postes', rest])
  const total = top.reduce((sum, [, amount]) => sum + amount, 0)
  let cursor = 0
  const segments = top.map(([label, amount], index) => {
    const share = total ? (amount / total) * 100 : 0
    const segment = { label, amount, share, color: donutColors[index], dot: dotClasses[index], from: cursor, to: cursor + share }
    cursor += share
    return segment
  })
  return { total, segments }
}

function ReceiptButton({ onFile }) {
  return (
    <label className="row-action">
      <Paperclip size={13} /> Ajouter
      <input type="file" accept=".pdf,.jpg,.jpeg,.png" hidden onChange={(event) => { const file = event.target.files?.[0]; if (file) onFile(file); event.target.value = '' }} />
    </label>
  )
}

export function FinancePage({ projects, expenses, revenues, query, user, onOpenModal, onExpenseAction, onAccountingExport }) {
  const [type, setType] = useState('Toutes les opérations')
  const [busy, setBusy] = useState(null)
  const canValidate = canValidateExpenses(user.role)
  const transactions = useMemo(() => [...expenses, ...revenues].sort((a, b) => b.date.localeCompare(a.date)), [expenses, revenues])
  const validated = expenses.filter((item) => item.statusCode === 'validated')
  const toValidate = expenses.filter((item) => item.statusCode === 'submitted')
  const receipts = revenues.reduce((sum, item) => sum + item.amount, 0)
  const budget = projects.reduce((sum, item) => sum + item.budget, 0)
  const spent = projects.reduce((sum, item) => sum + item.spent, 0)
  const split = breakdown(validated)
  const filtered = useMemo(() => transactions.filter((item) => {
    const needle = query.trim().toLocaleLowerCase('fr')
    return (type === 'Toutes les opérations' || item.type === type || (type === 'À valider' && item.statusCode === 'submitted'))
      && (!needle || [item.label, item.projectName, item.category].some((value) => String(value).toLocaleLowerCase('fr').includes(needle)))
  }), [transactions, type, query])

  async function run(item, action, payload) {
    setBusy(item.key)
    await onExpenseAction(item, action, payload)
    setBusy(null)
  }

  function reject(item) {
    const reason = window.prompt(`Motif du rejet de « ${item.label} » :`)
    if (reason && reason.trim()) run(item, 'reject', reason.trim())
  }

  return (
    <div className="page-content">
      <PageTitle
        eyebrow="GESTION DES RESSOURCES"
        title="Suivi financier"
        description="Suivez les budgets, recettes, dépenses et justificatifs par projet."
        action={<div className="page-action-group">{['admin', 'financier'].includes(user.role) && <Button icon={FileSpreadsheet} variant="outline" onClick={onAccountingExport}>Export comptable</Button>}<Button icon={Plus} onClick={() => onOpenModal('finance')}>Nouvelle opération</Button></div>}
      />
      <div className="finance-summary-banner">
        <div className="finance-summary-symbol"><Wallet size={22} /></div>
        <div><span>Budget global du portefeuille</span><strong>{formatMoney(budget)}</strong></div>
        <div className="finance-summary-separator" />
        <div><span>Budget consommé (dépenses validées)</span><strong>{formatMoney(spent)}</strong></div>
        <div className="finance-summary-progress"><ProgressBar value={budget ? spent / budget * 100 : 0} /><small>{percent(spent, budget)}% du budget total</small></div>
        <button className="finance-summary-link" onClick={() => document.getElementById('project-budgets')?.scrollIntoView({ behavior: 'smooth' })}>Voir par projet <ArrowUpRight size={15} /></button>
      </div>
      <div className="stats-grid compact-stats">
        <StatCard icon={ArrowDownRight} label="Dépenses validées" value={formatMoney(validated.reduce((sum, item) => sum + item.amount, 0))} note={`${validated.length} dépense(s) imputée(s)`} tone="orange" />
        <StatCard icon={ArrowUpRight} label="Recettes enregistrées" value={formatMoney(receipts)} note="financements et ventes" tone="green" />
        <StatCard icon={FileCheck2} label="Dépenses à valider" value={String(toValidate.length).padStart(2, '0')} note={formatMoney(toValidate.reduce((sum, item) => sum + item.amount, 0))} tone="blue" />
        <StatCard icon={TrendingUp} label="Taux d’exécution" value={`${percent(spent, budget)}%`} note="sur le budget consolidé" tone="purple" />
      </div>
      <div className="finance-panels">
        <Panel className="budget-by-project" id="project-budgets">
          <PanelHeading title="Exécution par projet" detail="Budget prévisionnel comparé aux dépenses validées" />
          <div className="budget-project-list">
            {projects.map((project) => (
              <div className="budget-project-row" key={project.id}>
                <span className={`project-mark mark-${project.color}`}>{project.name.slice(0, 1)}</span>
                <div className="budget-project-main"><div><strong>{project.name}</strong><small>{project.code}</small></div><span className="budget-project-amount"><strong>{formatMoney(project.spent)}</strong><small>sur {formatMoney(project.budget)}</small></span><ProgressBar value={project.budget ? project.spent / project.budget * 100 : 0} color={project.color} /></div>
                <b>{percent(project.spent, project.budget)}%</b>
              </div>
            ))}
            {projects.length === 0 && <p className="muted-note">Aucun projet.</p>}
          </div>
          <button className="budget-footer" onClick={() => document.getElementById('transactions-table')?.scrollIntoView({ behavior: 'smooth' })}>Consulter toutes les opérations <ArrowUpRight size={15} /></button>
        </Panel>
        <Panel className="finance-breakdown">
          <PanelHeading title="Répartition des dépenses" detail="Dépenses validées, par ligne budgétaire" />
          <div className="donut-layout">
            <div className="donut-chart" style={{ background: split.total ? `conic-gradient(${split.segments.map((segment) => `${segment.color} ${segment.from}% ${segment.to}%`).join(', ')})` : '#eef1ee' }}><div><strong>{new Intl.NumberFormat('fr-FR', { notation: 'compact', maximumFractionDigits: 1 }).format(split.total)}</strong><small>FCFA validés</small></div></div>
            <div className="donut-legend">
              {split.segments.map((segment) => <div key={segment.label}><i className={`donut-dot ${segment.dot}`} /><span>{segment.label}</span><strong>{Math.round(segment.share)}%</strong></div>)}
            </div>
          </div>
          {split.segments.length === 0 && <p className="muted-note finance-empty">Aucune dépense validée pour le moment.</p>}
          <div className="finance-note"><span className="finance-note-dot" /> Seules les dépenses validées par le Financier sont imputées au budget.</div>
        </Panel>
      </div>
      <Panel className="table-panel transactions-panel" id="transactions-table">
        <div className="table-toolbar">
          <div><h2 className="table-heading">Opérations</h2><p className="table-subheading">Recettes et dépenses du portefeuille</p></div>
          <div className="table-tools">
            <FilterSelect icon={Filter} label="Filtrer les opérations" value={type} onChange={setType} options={[
              { value: 'Toutes les opérations', label: 'Toutes les opérations', count: transactions.length },
              { value: 'Dépense', label: 'Dépenses', count: expenses.length },
              { value: 'Recette', label: 'Recettes', count: revenues.length },
              { value: 'À valider', label: 'À valider', count: toValidate.length },
            ]} />
            <Button icon={Download} variant="outline" onClick={() => downloadCsv('operations-fgc.csv', [['Libellé', 'Projet', 'Type', 'Catégorie', 'Montant (FCFA)', 'Date', 'Statut'], ...filtered.map((item) => [item.label, item.projectName, item.type, item.category, item.amount, item.date, item.status])])}>Exporter</Button>
          </div>
        </div>
        <div className="table-scroll"><table>
          <thead><tr><th>Opération</th><th>Projet</th><th>Catégorie</th><th>Date</th><th>Montant</th><th>Justificatif</th><th>Statut</th><th><span className="sr-only">Actions</span></th></tr></thead>
          <tbody>{filtered.map((item) => {
            const isExpense = item.kind === 'expense'
            const ownDraft = isExpense && ['draft', 'rejected'].includes(item.statusCode)
            return <tr key={item.key}>
              <td><div className="finance-operation"><span className={isExpense ? 'operation-icon operation-expense' : 'operation-icon operation-income'}>{isExpense ? <ArrowDownRight size={16} /> : <ArrowUpRight size={16} />}</span><span><strong>{item.label}</strong><small>{isExpense ? `Saisie par ${item.createdBy?.fullName || '—'}` : item.category}</small></span></div></td>
              <td><span className="muted-cell">{item.projectName}</span></td><td><span className="type-chip">{item.category}</span></td><td>{formatDate(item.date)}</td><td><strong className={isExpense ? 'amount-expense' : 'amount-income'}>{isExpense ? '−' : '+'}{formatMoney(item.amount)}</strong></td>
              <td>{isExpense && item.receipt ? <button className="receipt-link" onClick={() => run(item, 'download')}><ReceiptText size={14} /> Voir pièce</button> : ownDraft ? <ReceiptButton onFile={(file) => run(item, 'receipt', file)} /> : <span className="muted-cell">—</span>}</td>
              <td><span title={item.rejectionReason || undefined}><StatusPill>{item.status}</StatusPill></span></td>
              <td>
                <div className="row-actions">
                  {item.statusCode === 'submitted' && canValidate && <>
                    <button className="row-action row-action-primary" disabled={busy === item.key} onClick={() => run(item, 'validate')}><Check size={13} /> Valider</button>
                    <button className="row-action row-action-danger" disabled={busy === item.key} onClick={() => reject(item)}><X size={13} /> Rejeter</button>
                  </>}
                  {ownDraft && item.receipt && <button className="row-action" disabled={busy === item.key} onClick={() => run(item, 'submit')}><Send size={13} /> Soumettre</button>}
                </div>
              </td>
            </tr>
          })}</tbody>
        </table>{filtered.length === 0 && <EmptyState icon={ReceiptText} title="Aucune opération trouvée" detail="Modifiez le filtre ou enregistrez une nouvelle opération." />}</div>
        <div className="table-footer"><span>Affichage de <strong>{filtered.length}</strong> opérations</span><span className="table-footnote">Survolez une dépense rejetée pour voir le motif du rejet.</span></div>
      </Panel>
    </div>
  )
}

export function BiofernaPage({ products, sales, stats, user, onOpenModal, query }) {
  const canProduce = ['admin', 'chef_projet', 'animateur'].includes(user.role)
  const canSell = ['admin', 'chef_projet'].includes(user.role)
  const lowStock = products.filter((item) => item.belowThreshold)
  const needle = query.trim().toLocaleLowerCase('fr')
  const filtered = products.filter((item) => !needle || [item.name, item.category].some((value) => value.toLocaleLowerCase('fr').includes(needle)))
  const year = new Date().getFullYear()
  const monthly = Array.from({ length: 12 }, (_, month) => sales
    .filter((sale) => Number(sale.date.slice(0, 4)) === year && Number(sale.date.slice(5, 7)) === month + 1)
    .reduce((sum, sale) => sum + Number(sale.totalAmount), 0))
  const maxMonth = Math.max(...monthly, 1)
  const currentMonth = new Date().getMonth()

  return (
    <div className="page-content">
      <PageTitle
        eyebrow="ACTIVITÉ GÉNÉRATRICE DE REVENUS"
        title="BioFerNa · AGR"
        description="Gérez la production, les stocks et les revenus des biofertilisants."
        action={<div className="page-action-group">{canProduce && <Button icon={ArrowUpToLine} variant="outline" onClick={() => onOpenModal('production')}>Enregistrer production</Button>}{canSell && <Button icon={Plus} onClick={() => onOpenModal('sale')}>Nouvelle vente</Button>}</div>}
      />
      <div className="agr-highlight">
        <div className="agr-decoration"><span /><span /><span /></div>
        <div className="agr-copy"><span className="eyebrow">NOTRE PRODUCTION LOCALE</span><h2>De la nature à la terre,<br />un impact qui pousse.</h2><p>Suivez votre filière BioFerNa : production responsable et revenus au bénéfice des communautés.</p>{canProduce && <button onClick={() => onOpenModal('production')}>Déclarer une production <ArrowUpRight size={16} /></button>}</div>
        <div className="agr-highlight-stats"><div><span>Quantités produites</span><strong>{number(stats?.quantityProduced)} <small>unités</small></strong></div><div><span>Quantités vendues</span><strong>{number(stats?.quantitySold)} <small>unités</small></strong></div><div><span>Revenus générés</span><strong>{formatMoney(stats?.revenue)}</strong></div></div>
      </div>
      <div className="stats-grid compact-stats three-stats">
        <StatCard icon={FileSpreadsheet} label="Références en stock" value={String(products.length).padStart(2, '0')} note="produits BioFerNa" tone="green" />
        <StatCard icon={TrendingUp} label="Marge" value={formatMoney(stats?.margin)} note={`${number(stats?.marginRate)}% du chiffre d’affaires`} tone="blue" />
        <StatCard icon={FileCheck2} label="Produits à réapprovisionner" value={String(lowStock.length).padStart(2, '0')} note={lowStock.length ? lowStock.map((item) => item.name).join(', ') : 'tous les stocks sont suffisants'} tone={lowStock.length ? 'orange' : 'green'} />
      </div>
      <div className="agr-content-grid">
        <Panel className="stock-panel">
          <PanelHeading title="Stock des produits" detail="Niveaux disponibles et seuils d’alerte" action={canProduce && <button className="text-action" onClick={() => onOpenModal('production')}>+ Production</button>} />
          <div className="stock-list">
            {filtered.map((product, index) => {
              const stockPercent = Math.min(100, product.stock / Math.max(product.threshold * 3, 1) * 100)
              return <div className="stock-item" key={product.id}>
                <span className={`stock-product-icon stock-product-${index % 3}`}><span>{['✿', '⌁', '♧'][index % 3]}</span></span>
                <div className="stock-product-main"><div><strong>{product.name}</strong><small>{product.category} · {formatMoney(product.price)} / {product.unit}</small></div><span className={product.belowThreshold ? 'stock-amount stock-low' : 'stock-amount'}><strong>{number(product.stock)}</strong> {product.unit}</span><ProgressBar value={stockPercent} color={product.belowThreshold ? 'orange' : 'green'} /><small className="stock-threshold">Seuil : {number(product.threshold)} {product.unit}</small></div>
              </div>
            })}
            {filtered.length === 0 && <EmptyState icon={FileSpreadsheet} title="Aucun produit trouvé" detail="Ajustez votre recherche." />}
          </div>
          {lowStock.length > 0 && <div className="stock-alert"><span>!</span><p><strong>Stock bas à surveiller</strong><small>{lowStock.map((item) => item.name).join(', ')} {lowStock.length === 1 ? 'est passé' : 'sont passés'} sous le seuil d’alerte.</small></p>{canProduce && <button onClick={() => onOpenModal('production')}>Produire</button>}</div>}
        </Panel>
        <Panel className="agr-sales-panel">
          <PanelHeading title="Commercialisation" detail={`Ventes de l’année ${year}`} />
          <div className="sales-total"><span>Chiffre d’affaires enregistré</span><strong>{formatMoney(stats?.revenue)}</strong><em><ArrowUpRight size={14} /> {stats?.salesCount ?? 0} vente(s)</em></div>
          <div className="sales-bars" aria-label="Ventes mensuelles">
            {monthly.map((amount, index) => <div className="sales-bar-column" key={index} title={formatMoney(amount)}><span style={{ height: `${Math.max(amount / maxMonth * 100, amount ? 6 : 2)}%` }} className={index === currentMonth ? 'sales-bar current' : 'sales-bar'} /><small>{['J', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D'][index]}</small></div>)}
          </div>
          <div className="sales-footnote"><span><i className="legend-dot legend-main" />Revenus mensuels</span>{canSell && <button onClick={() => onOpenModal('sale')}>Ajouter une vente <ArrowRight size={14} /></button>}</div>
        </Panel>
      </div>
      <Panel className="table-panel">
        <PanelHeading title="Dernières ventes" detail="Les 10 ventes les plus récentes" />
        <div className="table-scroll"><table>
          <thead><tr><th>Produit</th><th>Acheteur</th><th>Zone</th><th>Date</th><th>Quantité</th><th>Montant</th></tr></thead>
          <tbody>{sales.slice(0, 10).map((sale) => <tr key={sale.id}><td><strong>{sale.product.name}</strong></td><td>{sale.customer || '—'}</td><td>{sale.zone || '—'}</td><td>{formatDate(sale.date)}</td><td>{number(sale.quantity)} {sale.product.unit}</td><td><strong className="amount-income">+{formatMoney(sale.totalAmount)}</strong></td></tr>)}</tbody>
        </table>{sales.length === 0 && <EmptyState icon={FileSpreadsheet} title="Aucune vente enregistrée" detail="Les ventes BioFerNa apparaîtront ici." />}</div>
      </Panel>
      {canAccess(user.role, 'finance') && <Panel className="agr-note-panel"><span className="agr-note-icon"><FileCheck2 size={18} /></span><span><strong>Traçabilité et comptabilité</strong><small>Les ventes BioFerNa sont suivies ici, à part des projets. Pour les reporter dans la comptabilité d’un projet, saisissez-les comme recette.</small></span><button onClick={() => onOpenModal('finance')}>Saisir une opération <ArrowRight size={15} /></button></Panel>}
    </div>
  )
}
