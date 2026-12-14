import { useMemo, useState } from 'react'
import { ArrowDownRight, ArrowRight, ArrowUpRight, ArrowUpToLine, Download, FileCheck2, FileSpreadsheet, Filter, MoreHorizontal, Plus, ReceiptText, TrendingUp, Wallet} from 'lucide-react'
import { Button, EmptyState, PageTitle, Panel, PanelHeading, ProgressBar, StatCard, StatusPill } from '../components/ui.jsx'
import { formatDate, formatMoney } from '../utils/formatters.js'
import { downloadCsv } from '../utils/csv.js'

export function FinancePage({ projects, transactions, query, onOpenModal }) {
  const [type, setType] = useState('Toutes les opérations')
  const expenses = transactions.filter((item) => item.type === 'Dépense').reduce((sum, item) => sum + Number(item.amount), 0)
  const receipts = transactions.filter((item) => item.type === 'Recette').reduce((sum, item) => sum + Number(item.amount), 0)
  const budget = projects.reduce((sum, item) => sum + Number(item.budget), 0)
  const spent = projects.reduce((sum, item) => sum + Number(item.spent), 0)
  const filtered = useMemo(() => transactions.filter((item) => {
    const matchesType = type === 'Toutes les opérations' || item.type === type
    const needle = query.trim().toLocaleLowerCase('fr')
    return matchesType && (!needle || [item.label, item.project, item.category].some((value) => String(value).toLocaleLowerCase('fr').includes(needle)))
  }), [transactions, type, query])
  const projectName = (id) => projects.find((project) => project.id === id)?.name || (id === 'AGR-BFN' ? 'BioFerNa · AGR' : id)

  return (
    <div className="page-content">
      <PageTitle
        eyebrow="GESTION DES RESSOURCES"
        title="Suivi financier"
        description="Suivez les budgets, recettes, dépenses et justificatifs par projet."
        action={<Button icon={Plus} onClick={() => onOpenModal('finance')}>Nouvelle opération</Button>}
      />
      <div className="finance-summary-banner">
        <div className="finance-summary-symbol"><Wallet size={22} /></div>
        <div><span>Budget global du portefeuille</span><strong>{formatMoney(budget)}</strong></div>
        <div className="finance-summary-separator" />
        <div><span>Budget consommé</span><strong>{formatMoney(spent)}</strong></div>
        <div className="finance-summary-progress"><ProgressBar value={budget ? spent / budget * 100 : 0} /><small>{budget ? Math.round(spent / budget * 100) : 0}% du budget total</small></div>
        <button className="finance-summary-link" onClick={() => document.getElementById('project-budgets')?.scrollIntoView({ behavior: 'smooth' })}>Voir par projet <ArrowUpRight size={15} /></button>
      </div>
      <div className="stats-grid compact-stats">
        <StatCard icon={ArrowDownRight} label="Dépenses enregistrées" value={formatMoney(expenses)} note="sur les opérations récentes" trend="+8,2%" tone="orange" />
        <StatCard icon={ArrowUpRight} label="Recettes enregistrées" value={formatMoney(receipts)} note="financements et ventes" trend="+12,6%" tone="green" />
        <StatCard icon={FileCheck2} label="Justificatifs à valider" value={String(transactions.filter((item) => item.status === 'À vérifier').length).padStart(2, '0')} note="factures ou décharges" tone="blue" />
        <StatCard icon={TrendingUp} label="Taux d’exécution" value={`${budget ? Math.round(spent / budget * 100) : 0}%`} note="sur le budget consolidé" tone="purple" />
      </div>
      <div className="finance-panels">
        <Panel className="budget-by-project" id="project-budgets">
          <PanelHeading title="Exécution par projet" detail="Budget prévisionnel comparé aux dépenses" action={<button className="more-button" aria-label="Options">•••</button>} />
          <div className="budget-project-list">
            {projects.slice(0, 4).map((project) => (
              <div className="budget-project-row" key={project.id}>
                <span className={`project-mark mark-${project.color}`}>{project.name.slice(0, 1)}</span>
                <div className="budget-project-main"><div><strong>{project.name}</strong><small>{project.id}</small></div><span className="budget-project-amount"><strong>{formatMoney(project.spent)}</strong><small>sur {formatMoney(project.budget)}</small></span><ProgressBar value={project.budget ? project.spent / project.budget * 100 : 0} color={project.color} /></div>
                <b>{project.budget ? Math.round(project.spent / project.budget * 100) : 0}%</b>
              </div>
            ))}
          </div>
          <button className="budget-footer" onClick={() => document.getElementById('transactions-table')?.scrollIntoView({ behavior: 'smooth' })}>Consulter toutes les opérations <ArrowUpRight size={15} /></button>
        </Panel>
        <Panel className="finance-breakdown">
          <PanelHeading title="Répartition des dépenses" detail="Par poste budgétaire" action={<button className="more-button" aria-label="Options"><MoreHorizontal size={18} /></button>} />
          <div className="donut-layout">
            <div className="donut-chart"><div><strong>100%</strong><small>du budget utilisé</small></div></div>
            <div className="donut-legend">
              <div><i className="donut-dot dot-one" /><span>Activités terrain</span><strong>42%</strong></div>
              <div><i className="donut-dot dot-two" /><span>Équipement</span><strong>28%</strong></div>
              <div><i className="donut-dot dot-three" /><span>Formation</span><strong>18%</strong></div>
              <div><i className="donut-dot dot-four" /><span>Transport & autres</span><strong>12%</strong></div>
            </div>
          </div>
          <div className="finance-note"><span className="finance-note-dot" /> Les répartitions sont illustratives en attendant les données comptables.</div>
        </Panel>
      </div>
      <Panel className="table-panel transactions-panel" id="transactions-table">
        <div className="table-toolbar">
          <div><h2 className="table-heading">Opérations récentes</h2><p className="table-subheading">Recettes et dépenses du portefeuille</p></div>
          <div className="table-tools">
            <label className="select-with-icon"><Filter size={15} /><select aria-label="Filtrer par type" value={type} onChange={(event) => setType(event.target.value)}><option>Toutes les opérations</option><option>Dépense</option><option>Recette</option></select><span className="select-chevron">⌄</span></label>
            <Button icon={Download} variant="outline" onClick={() => downloadCsv('operations-fgc.csv', [['ID', 'Libellé', 'Projet', 'Type', 'Catégorie', 'Montant (FCFA)', 'Date', 'Statut'], ...filtered.map((item) => [item.id, item.label, projectName(item.project), item.type, item.category, item.amount, item.date, item.status])])}>Exporter</Button>
          </div>
        </div>
        <div className="table-scroll"><table>
          <thead><tr><th>Opération</th><th>Projet</th><th>Catégorie</th><th>Date</th><th>Montant</th><th>Justificatif</th><th>Statut</th></tr></thead>
          <tbody>{filtered.map((item) => <tr key={item.id}>
            <td><div className="finance-operation"><span className={item.type === 'Dépense' ? 'operation-icon operation-expense' : 'operation-icon operation-income'}>{item.type === 'Dépense' ? <ArrowDownRight size={16} /> : <ArrowUpRight size={16} />}</span><span><strong>{item.label}</strong><small>{item.id}</small></span></div></td>
            <td><span className="muted-cell">{projectName(item.project)}</span></td><td><span className="type-chip">{item.category}</span></td><td>{formatDate(item.date)}</td><td><strong className={item.type === 'Dépense' ? 'amount-expense' : 'amount-income'}>{item.type === 'Dépense' ? '−' : '+'}{formatMoney(item.amount)}</strong></td>
            <td><button className="receipt-link" onClick={() => window.print()}><ReceiptText size={14} /> Voir pièce</button></td><td><StatusPill>{item.status}</StatusPill></td>
          </tr>)}</tbody>
        </table>{filtered.length === 0 && <EmptyState icon={ReceiptText} title="Aucune opération trouvée" detail="Modifiez le filtre ou enregistrez une nouvelle opération." />}</div>
        <div className="table-footer"><span>Affichage de <strong>{filtered.length}</strong> opérations</span><span className="table-footnote">* Le rapprochement comptable n’est pas encore connecté.</span></div>
      </Panel>
    </div>
  )
}

export function BiofernaPage({ products, transactions, onOpenModal, query }) {
  const revenue = transactions.filter((item) => item.project === 'AGR-BFN' && item.type === 'Recette').reduce((sum, item) => sum + Number(item.amount), 0)
  const lowStock = products.filter((item) => item.stock <= item.threshold)
  const filtered = products.filter((item) => !query.trim() || [item.name, item.category].some((value) => value.toLocaleLowerCase('fr').includes(query.trim().toLocaleLowerCase('fr'))))

  return (
    <div className="page-content">
      <PageTitle
        eyebrow="ACTIVITÉ GÉNÉRATRICE DE REVENUS"
        title="BioFerNa · AGR"
        description="Gérez la production, les stocks et les revenus des biofertilisants."
        action={<div className="page-action-group"><Button icon={ArrowUpToLine} variant="outline" onClick={() => onOpenModal('production')}>Enregistrer production</Button><Button icon={Plus} onClick={() => onOpenModal('sale')}>Nouvelle vente</Button></div>}
      />
      <div className="agr-highlight">
        <div className="agr-decoration"><span /><span /><span /></div>
        <div className="agr-copy"><span className="eyebrow">NOTRE PRODUCTION LOCALE</span><h2>De la nature à la terre,<br />un impact qui pousse.</h2><p>Suivez votre filière BioFerNa : production responsable et revenus au bénéfice des communautés.</p><button onClick={() => onOpenModal('production')}>Déclarer une production <ArrowUpRight size={16} /></button></div>
        <div className="agr-highlight-stats"><div><span>Unités produites</span><strong>1 284 <small>L / kg</small></strong></div><div><span>Ventes ce trimestre</span><strong>386 <small>unités</small></strong></div><div><span>Revenus générés</span><strong>{formatMoney(revenue)}</strong></div></div>
      </div>
      <div className="stats-grid compact-stats three-stats">
        <StatCard icon={BoxesIcon} label="Références en stock" value={String(products.length).padStart(2, '0')} note="produits BioFerNa" tone="green" />
        <StatCard icon={FileSpreadsheet} label="Stock disponible" value={`${products.reduce((sum, item) => sum + Number(item.stock), 0).toLocaleString('fr-FR')} unités`} note="tous produits confondus" tone="blue" />
        <StatCard icon={TrendingUp} label="Produits à réapprovisionner" value={String(lowStock.length).padStart(2, '0')} note={lowStock.length ? lowStock.map((item) => item.name).join(', ') : 'tous les stocks sont suffisants'} tone={lowStock.length ? 'orange' : 'green'} />
      </div>
      <div className="agr-content-grid">
        <Panel className="stock-panel">
          <PanelHeading title="Stock des produits" detail="Niveaux disponibles et seuils d’alerte" action={<button className="text-action" onClick={() => onOpenModal('production')}>+ Production</button>} />
          <div className="stock-list">
            {filtered.map((product, index) => {
              const stockPercent = Math.min(100, product.stock / Math.max(product.threshold * 3, 1) * 100)
              const isLow = product.stock <= product.threshold
              return <div className="stock-item" key={product.id}>
                <span className={`stock-product-icon stock-product-${index % 3}`}><span>{index === 0 ? '✿' : index === 1 ? '⌁' : '♧'}</span></span>
                <div className="stock-product-main"><div><strong>{product.name}</strong><small>{product.category} · {product.id}</small></div><span className={isLow ? 'stock-amount stock-low' : 'stock-amount'}><strong>{product.stock}</strong> {product.unit}</span><ProgressBar value={stockPercent} color={isLow ? 'orange' : 'green'} /><small className="stock-threshold">Seuil : {product.threshold} {product.unit}</small></div>
                <button className="more-button" aria-label={`Options ${product.name}`}><MoreHorizontal size={18} /></button>
              </div>
            })}
            {filtered.length === 0 && <EmptyState icon={BoxesIcon} title="Aucun produit trouvé" detail="Ajustez votre recherche." />}
          </div>
          {lowStock.length > 0 && <div className="stock-alert"><span>!</span><p><strong>Stock bas à surveiller</strong><small>{lowStock.map((item) => item.name).join(', ')} {lowStock.length === 1 ? 'approche' : 'approchent'} du seuil minimum.</small></p><button onClick={() => onOpenModal('production')}>Produire</button></div>}
        </Panel>
        <Panel className="agr-sales-panel">
          <PanelHeading title="Commercialisation" detail="Vue d’ensemble des ventes" action={<button className="more-button" aria-label="Options"><TrendingUp size={17} /></button>} />
          <div className="sales-total"><span>Chiffre d’affaires enregistré</span><strong>{formatMoney(revenue)}</strong><em><ArrowUpRight size={14} /> +16,8% ce trimestre</em></div>
          <div className="sales-bars" aria-label="Ventes mensuelles">
            {[46, 63, 54, 72, 59, 88, 68, 96, 73, 82, 61, 93].map((height, index) => <div className="sales-bar-column" key={index}><span style={{ height: `${height}%` }} className={index === 11 ? 'sales-bar current' : 'sales-bar'} /><small>{['J', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D'][index]}</small></div>)}
          </div>
          <div className="sales-footnote"><span><i className="legend-dot legend-main" />Revenus mensuels</span><button onClick={() => onOpenModal('sale')}>Ajouter une vente <ArrowRight size={14} /></button></div>
        </Panel>
      </div>
      <Panel className="agr-note-panel"><span className="agr-note-icon"><FileCheck2 size={18} /></span><span><strong>Traçabilité et comptabilité</strong><small>Les ventes BioFerNa seront intégrées aux rapports financiers de la FGC. L’export comptable DSF sera relié au backend.</small></span><button onClick={() => onOpenModal('finance')}>Ouvrir les finances <ArrowRight size={15} /></button></Panel>
    </div>
  )
}

function BoxesIcon() {
  return <FileSpreadsheet size={19} />
}

