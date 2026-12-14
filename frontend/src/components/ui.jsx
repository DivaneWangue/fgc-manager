import { useEffect, useState } from 'react'
import { ArrowDownRight, ArrowUpRight, X } from 'lucide-react'

export function Button({ children, icon: Icon, variant = 'primary', className = '', ...props }) {
  return (
    <button className={`button button-${variant} ${className}`} {...props}>
      {Icon && <Icon size={17} strokeWidth={2} />}
      {children}
    </button>
  )
}

export function IconButton({ icon: Icon, label, className = '', ...props }) {
  return (
    <button className={`icon-button ${className}`} aria-label={label} title={label} {...props}>
      <Icon size={18} strokeWidth={1.8} />
    </button>
  )
}

export function Panel({ children, className = '', ...props }) {
  return <section className={`panel ${className}`} {...props}>{children}</section>
}

export function PanelHeading({ title, detail, action }) {
  return (
    <div className="panel-heading">
      <div>
        <h2>{title}</h2>
        {detail && <p>{detail}</p>}
      </div>
      {action}
    </div>
  )
}

export function PageTitle({ eyebrow, title, description, action }) {
  return (
    <div className="page-title">
      <div>
        {eyebrow && <span className="eyebrow">{eyebrow}</span>}
        <h1>{title}</h1>
        {description && <p>{description}</p>}
      </div>
      {action}
    </div>
  )
}

export function StatCard({ icon: Icon, label, value, note, trend, tone = 'green' }) {
  const TrendIcon = trend?.startsWith('-') ? ArrowDownRight : ArrowUpRight
  return (
    <article className="stat-card">
      <div className={`stat-icon tone-${tone}`}><Icon size={20} strokeWidth={1.8} /></div>
      <div className="stat-content">
        <span className="stat-label">{label}</span>
        <strong className="stat-value">{value}</strong>
        <div className="stat-note">
          {trend && <span className={`trend ${trend.startsWith('-') ? 'trend-down' : ''}`}><TrendIcon size={13} />{trend}</span>}
          <span>{note}</span>
        </div>
      </div>
    </article>
  )
}

export function StatusPill({ children }) {
  const value = String(children).toLowerCase()
  let tone = 'neutral'
  if (['en cours', 'validée', 'actif', 'synchronisée', 'confirmé', 'publié'].includes(value)) tone = 'success'
  if (['planifié', 'planifiée', 'à vérifier', 'à inviter', 'à synchroniser', 'brouillon'].includes(value)) tone = 'warning'
  if (['terminé', 'terminée', 'terminée'].includes(value)) tone = 'complete'
  if (['en retard', 'rejetée', 'inactif'].includes(value)) tone = 'danger'
  return <span className={`status-pill status-${tone}`}><i />{children}</span>
}

export function ProgressBar({ value, color = 'green' }) {
  return (
    <div className={`progress-track progress-${color}`} role="progressbar" aria-valuenow={value} aria-valuemin="0" aria-valuemax="100">
      <span style={{ width: `${Math.min(100, Math.max(0, value))}%` }} />
    </div>
  )
}

export function Avatar({ initials, color = 'green', size = 'normal' }) {
  return <span className={`avatar avatar-${color} avatar-${size}`}>{initials}</span>
}

export function EmptyState({ icon: Icon, title, detail, action }) {
  return (
    <div className="empty-state">
      {Icon && <span className="empty-icon"><Icon size={23} /></span>}
      <h3>{title}</h3>
      {detail && <p>{detail}</p>}
      {action}
    </div>
  )
}

const field = (name, label, type = 'text', options) => ({ name, label, type, options })

const formDefinitions = {
  project: {
    title: 'Créer un projet',
    description: 'Ajoutez les informations principales. Vous pourrez compléter le cadre logique ensuite.',
    submit: 'Créer le projet',
    fields: [
      field('name', 'Nom du projet', 'text'),
      field('donor', 'Bailleur', 'text'),
      field('region', 'Région', 'select', ['Centre', 'Littoral', 'Ouest', 'Nord-Ouest', 'Sud', 'Est', 'Adamaoua', 'Nord', 'Extrême-Nord', 'Sud-Ouest']),
      field('budget', 'Budget prévisionnel (FCFA)', 'number'),
      field('endDate', 'Date de fin prévue', 'date'),
      field('status', 'Statut initial', 'select', ['Planifié', 'En cours']),
    ],
  },
  campaign: {
    title: 'Planifier une campagne',
    description: 'Créez une campagne de sensibilisation ou une activité collective.',
    submit: 'Planifier',
    fields: [
      field('name', 'Nom de la campagne', 'text'),
      field('type', 'Type d’activité', 'select', ['Sensibilisation', 'Reboisement', 'Formation', 'Sondage', 'Nettoyage']),
      field('region', 'Région', 'select', ['Centre', 'Littoral', 'Ouest', 'Nord-Ouest', 'Sud', 'Est']),
      field('date', 'Date prévue', 'date'),
      field('beneficiaries', 'Bénéficiaires ciblés', 'number'),
    ],
  },
  finance: {
    title: 'Enregistrer une opération',
    description: 'Saisissez une recette ou une dépense à rattacher à un projet.',
    submit: 'Enregistrer',
    fields: [
      field('label', 'Libellé', 'text'),
      field('type', 'Type d’opération', 'select', ['Dépense', 'Recette']),
      field('project', 'Projet', 'project'),
      field('category', 'Catégorie', 'select', ['Activité terrain', 'Équipement', 'Formation', 'Transport', 'Financement', 'Vente', 'Autre']),
      field('amount', 'Montant (FCFA)', 'number'),
      field('date', 'Date', 'date'),
    ],
  },
  field: {
    title: 'Nouvelle collecte terrain',
    description: 'Enregistrez une activité et les personnes rencontrées sur le terrain.',
    submit: 'Enregistrer la collecte',
    fields: [
      field('project', 'Projet concerné', 'project'),
      field('location', 'Localité / zone', 'text'),
      field('date', 'Date de l’activité', 'date'),
      field('beneficiaries', 'Nombre de bénéficiaires', 'number'),
      field('women', 'Dont femmes', 'number'),
      field('notes', 'Notes de terrain', 'textarea'),
    ],
  },
  production: {
    title: 'Enregistrer une production',
    description: 'Ajoutez les quantités produites au stock BioFerNa.',
    submit: 'Ajouter au stock',
    fields: [
      field('productId', 'Produit', 'product'),
      field('quantity', 'Quantité produite', 'number'),
      field('date', 'Date de production', 'date'),
      field('notes', 'Lot / commentaire', 'textarea'),
    ],
  },
  sale: {
    title: 'Enregistrer une vente',
    description: 'Enregistrez une vente et mettez à jour le stock.',
    submit: 'Enregistrer la vente',
    fields: [
      field('productId', 'Produit', 'product'),
      field('quantity', 'Quantité vendue', 'number'),
      field('buyer', 'Acheteur / coopérative', 'text'),
      field('date', 'Date de vente', 'date'),
    ],
  },
  donor: {
    title: 'Inviter un bailleur',
    description: 'Créez son accès en lecture aux rapports validés de ses projets.',
    submit: 'Ajouter le bailleur',
    fields: [
      field('organization', 'Organisation', 'text'),
      field('contact', 'Personne de contact', 'text'),
      field('email', 'Adresse e-mail', 'email'),
      field('project', 'Projet financé', 'project'),
    ],
  },
  team: {
    title: 'Ajouter un membre',
    description: 'Créez un profil et attribuez-lui un rôle dans l’équipe.',
    submit: 'Ajouter le membre',
    fields: [
      field('name', 'Nom complet', 'text'),
      field('email', 'Adresse e-mail', 'email'),
      field('role', 'Rôle', 'select', ['Chef de projet', 'Animateur terrain', 'Financier / Comptable', 'Partenaire / bailleur']),
      field('region', 'Région / base', 'select', ['Yaoundé', 'Centre', 'Littoral', 'Ouest', 'Nord-Ouest', 'Sud', 'À distance']),
    ],
  },
}

function localDate() {
  const today = new Date()
  return `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`
}

export function ActionModal({ type, projects = [], products = [], onClose, onSave }) {
  const definition = formDefinitions[type]
  const [values, setValues] = useState(() => {
    const defaults = { date: localDate(), endDate: '', status: 'Planifié', type: 'Dépense' }
    for (const item of definition.fields) {
      if (item.type === 'select') defaults[item.name] = item.options[0]
      if (item.type === 'project') defaults[item.name] = projects[0]?.id || ''
      if (item.type === 'product') defaults[item.name] = products[0]?.id || ''
    }
    return defaults
  })

  useEffect(() => {
    const handleKeyDown = (event) => {
      if (event.key === 'Escape') onClose()
    }
    window.addEventListener('keydown', handleKeyDown)
    return () => window.removeEventListener('keydown', handleKeyDown)
  }, [onClose])

  function updateValue(name, value) {
    setValues((current) => ({ ...current, [name]: value }))
  }

  function submit(event) {
    event.preventDefault()
    if (onSave(values) !== false) onClose()
  }

  return (
    <div className="modal-backdrop" onMouseDown={(event) => event.target === event.currentTarget && onClose()}>
      <section className="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">
        <div className="modal-top">
          <div>
            <span className="eyebrow">FGC MANAGER</span>
            <h2 id="modal-title">{definition.title}</h2>
            <p>{definition.description}</p>
          </div>
          <IconButton icon={X} label="Fermer" onClick={onClose} />
        </div>
        <form onSubmit={submit}>
          <div className="form-grid">
            {definition.fields.map((item) => {
              const value = values[item.name] ?? ''
              const common = {
                id: `field-${item.name}`,
                name: item.name,
                value,
                required: item.type !== 'textarea',
                onChange: (event) => updateValue(item.name, event.target.value),
              }
              let control
              if (item.type === 'select' || item.type === 'project' || item.type === 'product') {
                const options = item.type === 'project'
                  ? projects.map((project) => ({ value: project.id, label: project.name }))
                  : item.type === 'product'
                    ? products.map((product) => ({ value: product.id, label: product.name }))
                    : item.options.map((option) => ({ value: option, label: option }))
                control = (
                  <select {...common}>
                    {options.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}
                  </select>
                )
              } else if (item.type === 'textarea') {
                control = <textarea {...common} rows="3" placeholder="Informations complémentaires…" />
              } else {
                control = <input {...common} type={item.type} min={item.type === 'number' ? '1' : undefined} step={item.name === 'amount' ? '1' : undefined} />
              }
              return (
                <label key={item.name} className={`form-field ${item.type === 'textarea' ? 'form-field-wide' : ''}`} htmlFor={common.id}>
                  <span>{item.label}</span>
                  {control}
                </label>
              )
            })}
          </div>
          <div className="modal-actions">
            <Button type="button" variant="subtle" onClick={onClose}>Annuler</Button>
            <Button type="submit">{definition.submit}</Button>
          </div>
        </form>
      </section>
    </div>
  )
}
