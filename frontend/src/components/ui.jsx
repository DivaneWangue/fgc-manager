import { useEffect, useRef, useState } from 'react'
import { regions } from '../api/labels.js'
import { ArrowDownRight, ArrowUpRight, Camera, Check, ChevronDown, Trash2, X } from 'lucide-react'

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

// Filtre de tableau : bouton compact et menu aux couleurs de l'application
// (remplace la liste déroulante native du navigateur).
export function FilterSelect({ icon: Icon, label, value, options, onChange }) {
  const [open, setOpen] = useState(false)
  const ref = useRef(null)
  const items = options.map((option) => (typeof option === 'object' ? option : { value: option, label: option }))
  const current = items.find((item) => item.value === value) || items[0]

  useEffect(() => {
    if (!open) return undefined
    const close = (event) => {
      if (ref.current && !ref.current.contains(event.target)) setOpen(false)
    }
    const escape = (event) => {
      if (event.key === 'Escape') setOpen(false)
    }
    document.addEventListener('mousedown', close)
    document.addEventListener('keydown', escape)
    return () => {
      document.removeEventListener('mousedown', close)
      document.removeEventListener('keydown', escape)
    }
  }, [open])

  return (
    <div className="filter-select" ref={ref}>
      <button type="button" className={`filter-select-button ${open ? 'filter-select-open' : ''}`} aria-haspopup="listbox" aria-expanded={open} aria-label={label} onClick={() => setOpen((state) => !state)}>
        {Icon && <Icon size={15} />}
        <span>{current?.label}</span>
        <ChevronDown size={14} className="filter-select-chevron" />
      </button>
      {open && (
        <ul className="filter-select-menu" role="listbox" aria-label={label}>
          {items.map((item) => (
            <li key={item.value} role="option" aria-selected={item.value === value}>
              <button type="button" className={item.value === value ? 'filter-select-active' : ''} onClick={() => { onChange(item.value); setOpen(false) }}>
                <span>{item.label}</span>
                {item.count !== undefined && <small>{item.count}</small>}
                {item.value === value && <Check size={14} />}
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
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
  if (['en cours', 'validée', 'validé', 'actif', 'synchronisée', 'confirmé', 'publié', 'enregistrée'].includes(value)) tone = 'success'
  if (['planifié', 'planifiée', 'à vérifier', 'à inviter', 'à synchroniser', 'brouillon', 'soumise', 'invité', 'en génération'].includes(value)) tone = 'warning'
  if (['terminé', 'terminée'].includes(value)) tone = 'complete'
  if (['en retard', 'rejetée', 'inactif', 'suspendu', 'annulée', 'échec'].includes(value)) tone = 'danger'
  return <span className={`status-pill status-${tone}`}><i />{children}</span>
}

export function ProgressBar({ value, color = 'green' }) {
  return (
    <div className={`progress-track progress-${color}`} role="progressbar" aria-valuenow={value} aria-valuemin="0" aria-valuemax="100">
      <span style={{ width: `${Math.min(100, Math.max(0, value))}%` }} />
    </div>
  )
}

export function Avatar({ initials, src, color = 'green', size = 'normal' }) {
  if (src) return <img className={`avatar avatar-photo avatar-${size}`} src={src} alt="" />
  return <span className={`avatar avatar-${color} avatar-${size}`}>{initials}</span>
}

// Recadre l'image au centre en carré et la réduit à 256 px, en JPEG :
// la photo pèse quelques dizaines de Ko et se stocke directement en base.
function resizePhoto(file, size = 256) {
  return new Promise((resolve, reject) => {
    const url = URL.createObjectURL(file)
    const image = new Image()
    image.onload = () => {
      const side = Math.min(image.naturalWidth, image.naturalHeight)
      const canvas = document.createElement('canvas')
      canvas.width = size
      canvas.height = size
      const context = canvas.getContext('2d')
      context.fillStyle = '#ffffff'
      context.fillRect(0, 0, size, size)
      context.drawImage(image, (image.naturalWidth - side) / 2, (image.naturalHeight - side) / 2, side, side, 0, 0, size, size)
      URL.revokeObjectURL(url)
      resolve(canvas.toDataURL('image/jpeg', 0.85))
    }
    image.onerror = () => {
      URL.revokeObjectURL(url)
      reject(new Error('Ce fichier n’est pas une image lisible.'))
    }
    image.src = url
  })
}

function PhotoField({ id, value, onChange }) {
  const input = useRef(null)
  const [error, setError] = useState('')

  async function pick(event) {
    const file = event.target.files?.[0]
    event.target.value = ''
    if (!file) return
    try {
      setError('')
      onChange(await resizePhoto(file))
    } catch (exception) {
      setError(exception.message)
    }
  }

  return (
    <div className="photo-field">
      <span className="photo-field-preview">{value ? <img src={value} alt="Aperçu de la photo" /> : <Camera size={22} />}</span>
      <span className="photo-field-actions">
        <button type="button" className="photo-field-button" onClick={() => input.current?.click()}>{value ? 'Changer la photo' : 'Choisir une photo'}</button>
        {value && <button type="button" className="photo-field-remove" onClick={() => onChange('')}><Trash2 size={14} /> Retirer</button>}
        <small>{error || 'JPEG, PNG ou WebP. Elle est recadrée en carré automatiquement.'}</small>
      </span>
      <input ref={input} id={id} type="file" accept="image/jpeg,image/png,image/webp" hidden onChange={pick} />
    </div>
  )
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

// Définition des formulaires. Un champ peut :
// - lire ses options dans une source fournie par l'application (projets, produits…) ;
// - n'apparaître que selon les autres valeurs (when) ;
// - être facultatif (optional).
const field = (name, label, type = 'text', extra = {}) => ({ name, label, type, ...extra })
const choices = (labels) => Object.entries(labels).map(([value, label]) => ({ value, label }))
const isExpense = (values) => values.type === 'expense'

const formDefinitions = {
  project: {
    title: 'Créer un projet',
    description: 'Le code du projet est attribué automatiquement. Vous pourrez ensuite ajouter ses activités, son budget et ses indicateurs.',
    submit: 'Créer le projet',
    fields: [
      field('title', 'Nom du projet', 'text', { wide: true }),
      field('donorId', 'Bailleur', 'select', { source: 'donors', optional: true, empty: 'Aucun bailleur pour le moment' }),
      field('region', 'Région', 'select', { options: regions }),
      field('totalBudget', 'Budget prévisionnel (FCFA)', 'number'),
      field('status', 'Statut initial', 'select', { options: choices({ planned: 'Planifié', in_progress: 'En cours' }) }),
      field('startDate', 'Date de début', 'date', { today: true }),
      field('endDate', 'Date de fin prévue', 'date'),
      field('strategicAxisId', 'Axe stratégique', 'select', { source: 'strategicAxes', optional: true, empty: 'Non renseigné', wide: true }),
      field('description', 'Description', 'textarea', { optional: true }),
    ],
  },
  campaign: {
    title: 'Planifier une activité',
    description: 'Une activité (campagne, formation, reboisement…) est rattachée à un projet. Les sessions terrain y seront ensuite enregistrées.',
    submit: 'Planifier',
    fields: [
      field('title', 'Nom de l’activité', 'text', { wide: true }),
      field('projectId', 'Projet', 'select', { source: 'projects', wide: true }),
      field('plannedStartDate', 'Début prévu', 'date', { today: true }),
      field('plannedEndDate', 'Fin prévue', 'date', { optional: true }),
      field('description', 'Description', 'textarea', { optional: true }),
    ],
  },
  field: {
    title: 'Nouvelle collecte terrain',
    description: 'Enregistrez une session d’activité et le nombre de participants rencontrés.',
    submit: 'Enregistrer la collecte',
    fields: [
      field('activityId', 'Activité', 'select', { source: 'activities', wide: true }),
      field('date', 'Date de la session', 'date', { today: true }),
      field('participantsCount', 'Nombre de participants', 'number'),
      field('location', 'Localité / zone', 'text'),
      field('region', 'Région', 'select', { options: regions }),
      field('theme', 'Thème abordé', 'textarea', { optional: true }),
    ],
  },
  finance: {
    title: 'Enregistrer une opération',
    description: 'Une dépense part en brouillon ; avec son justificatif, elle est soumise au Financier pour validation.',
    submit: 'Enregistrer',
    fields: [
      field('type', 'Type d’opération', 'select', { options: choices({ expense: 'Dépense', revenue: 'Recette' }) }),
      field('projectId', 'Projet', 'select', { source: 'projects' }),
      field('budgetLineId', 'Ligne budgétaire', 'select', { source: 'budgetLines', when: isExpense, empty: 'Aucune ligne budgétaire pour ce projet' }),
      field('revenueType', 'Type de recette', 'select', { options: choices({ funding: 'Financement', other: 'Autre recette' }), when: (values) => !isExpense(values) }),
      field('label', 'Libellé', 'text', { wide: true }),
      field('amount', 'Montant (FCFA)', 'number'),
      field('date', 'Date', 'date', { today: true }),
      field('receipt', 'Justificatif (facture, reçu…)', 'file', { optional: true, when: isExpense, wide: true, hint: 'Facultatif maintenant, mais obligatoire pour soumettre la dépense.' }),
    ],
  },
  production: {
    title: 'Enregistrer une production',
    description: 'Les quantités produites sont ajoutées au stock BioFerNa.',
    submit: 'Ajouter au stock',
    fields: [
      field('productId', 'Produit', 'select', { source: 'products' }),
      field('quantity', 'Quantité produite', 'number'),
      field('date', 'Date de production', 'date', { today: true }),
      field('zone', 'Zone de production', 'select', { options: regions }),
      field('productionCost', 'Coût de production (FCFA)', 'number', { optional: true }),
    ],
  },
  sale: {
    title: 'Enregistrer une vente',
    description: 'La vente est refusée si le stock disponible est insuffisant.',
    submit: 'Enregistrer la vente',
    fields: [
      field('productId', 'Produit', 'select', { source: 'products' }),
      field('quantity', 'Quantité vendue', 'number'),
      field('customer', 'Acheteur / coopérative', 'text', { optional: true }),
      field('zone', 'Zone de vente', 'select', { options: regions }),
      field('date', 'Date de vente', 'date', { today: true }),
    ],
  },
  donor: {
    title: 'Ajouter un bailleur',
    description: 'Son accès en lecture sera ouvert depuis la liste des bailleurs ou lors de son rattachement à un projet.',
    submit: 'Ajouter le bailleur',
    fields: [
      field('name', 'Organisation', 'text'),
      field('type', 'Type', 'select', { options: choices({ institution: 'Institution', ngo: 'ONG', private: 'Privé' }) }),
      field('contactName', 'Personne de contact', 'text', { optional: true }),
      field('email', 'Adresse e-mail', 'email', { optional: true }),
      field('phone', 'Téléphone', 'text', { optional: true }),
      field('country', 'Pays', 'text', { optional: true }),
    ],
  },
  team: {
    title: 'Ajouter un membre',
    description: 'Un mot de passe temporaire lui est envoyé par e-mail ; il devra le changer à sa première connexion.',
    submit: 'Créer le compte',
    fields: [
      field('avatar', 'Photo de profil', 'photo', { optional: true, wide: true }),
      field('firstName', 'Prénom', 'text'),
      field('lastName', 'Nom', 'text'),
      field('email', 'Adresse e-mail', 'email'),
      field('phone', 'Téléphone', 'text', { optional: true }),
      field('role', 'Rôle', 'select', { options: choices({ chef_projet: 'Chef de projet', animateur: 'Animateur terrain', financier: 'Financier / Comptable', admin: 'Administrateur' }) }),
      field('region', 'Région / base', 'select', { options: ['Yaoundé', ...regions] }),
    ],
  },
  memberEdit: {
    title: 'Modifier le membre',
    description: 'Changez sa photo, son rôle ou sa base. Le nouveau rôle s’applique dès sa prochaine action.',
    submit: 'Enregistrer',
    fields: [
      field('avatar', 'Photo de profil', 'photo', { optional: true, wide: true }),
      field('role', 'Rôle', 'select', { options: choices({ chef_projet: 'Chef de projet', animateur: 'Animateur terrain', financier: 'Financier / Comptable', admin: 'Administrateur' }) }),
      field('region', 'Région / base', 'select', { options: ['Yaoundé', ...regions] }),
    ],
  },
  report: {
    title: 'Générer un rapport',
    description: 'Le rapport PDF est produit à partir des données de la période. Le rapport consolidé couvre tous les projets. Il devra être validé avant d’être visible par les bailleurs.',
    submit: 'Générer',
    fields: [
      field('type', 'Type de rapport', 'select', { options: choices({ activity: 'Rapport d’activités', financial: 'Rapport financier', consolidated: 'Rapport consolidé' }) }),
      field('projectId', 'Projet', 'select', { source: 'projects', when: (values) => values.type !== 'consolidated' }),
      field('periodStart', 'Début de période', 'date', { yearStart: true }),
      field('periodEnd', 'Fin de période', 'date', { today: true }),
      field('title', 'Titre (facultatif)', 'text', { optional: true, wide: true }),
    ],
  },
}

function localDate(date = new Date()) {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
}

function normalizeOptions(options) {
  return (options || []).map((option) => (typeof option === 'object' ? option : { value: option, label: option }))
}

function fieldOptions(item, values, sources) {
  const source = item.source ? sources[item.source] : item.options
  const options = normalizeOptions(typeof source === 'function' ? source(values) : source)
  return item.optional && item.empty ? [{ value: '', label: item.empty }, ...options] : options
}

// Valeurs réellement envoyées : champs visibles uniquement, et listes ramenées à une option existante
// (par exemple quand la ligne budgétaire ne correspond plus au projet choisi).
function resolveValues(definition, values, sources) {
  const resolved = {}
  for (const item of definition.fields) {
    if (item.when && !item.when({ ...values, ...resolved })) continue
    let value = values[item.name]
    if (item.type === 'select') {
      const options = fieldOptions(item, { ...values, ...resolved }, sources)
      if (!options.some((option) => String(option.value) === String(value))) value = options[0]?.value ?? ''
    }
    resolved[item.name] = value
  }
  return resolved
}

export function ActionModal({ type, sources = {}, initialValues = {}, onClose, onSave }) {
  const definition = formDefinitions[type]
  const [values, setValues] = useState(() => {
    const defaults = {}
    for (const item of definition.fields) {
      if (item.today) defaults[item.name] = localDate()
      if (item.yearStart) defaults[item.name] = `${new Date().getFullYear()}-01-01`
    }
    return { ...defaults, ...initialValues }
  })
  const [submitting, setSubmitting] = useState(false)
  const [error, setError] = useState(null)

  useEffect(() => {
    const handleKeyDown = (event) => {
      if (event.key === 'Escape') onClose()
    }
    window.addEventListener('keydown', handleKeyDown)
    return () => window.removeEventListener('keydown', handleKeyDown)
  }, [onClose])

  const current = resolveValues(definition, values, sources)

  function updateValue(name, value) {
    setValues((state) => ({ ...state, [name]: value }))
  }

  async function submit(event) {
    event.preventDefault()
    setSubmitting(true)
    setError(null)
    try {
      await onSave(current)
      onClose()
    } catch (exception) {
      const labels = Object.fromEntries(definition.fields.map((item) => [item.name, item.label]))
      setError({
        message: exception.message,
        details: (exception.violations || []).map((violation) => `${labels[violation.field] || violation.field} : ${violation.message}`),
      })
      setSubmitting(false)
    }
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
              if (item.when && !item.when(current)) return null
              const id = `field-${item.name}`
              const common = { id, name: item.name, required: !item.optional }
              let control
              if (item.type === 'select') {
                const options = fieldOptions(item, current, sources)
                control = (
                  <select {...common} value={current[item.name] ?? ''} onChange={(event) => updateValue(item.name, event.target.value)}>
                    {options.length === 0 && <option value="">{item.empty || 'Aucun élément disponible'}</option>}
                    {options.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}
                  </select>
                )
              } else if (item.type === 'textarea') {
                control = <textarea {...common} rows="3" placeholder="Informations complémentaires…" value={values[item.name] ?? ''} onChange={(event) => updateValue(item.name, event.target.value)} />
              } else if (item.type === 'photo') {
                control = <PhotoField id={id} value={values[item.name] || ''} onChange={(value) => updateValue(item.name, value)} />
              } else if (item.type === 'file') {
                control = <input {...common} type="file" accept=".pdf,.jpg,.jpeg,.png" onChange={(event) => updateValue(item.name, event.target.files?.[0] || null)} />
              } else {
                control = <input {...common} type={item.type} min={item.type === 'number' ? '0' : undefined} step={item.type === 'number' ? 'any' : undefined} value={values[item.name] ?? ''} onChange={(event) => updateValue(item.name, event.target.value)} />
              }
              return (
                <label key={item.name} className={`form-field ${item.type === 'textarea' || item.wide ? 'form-field-wide' : ''}`} htmlFor={id}>
                  <span>{item.label}{item.optional && item.type !== 'select' ? ' (facultatif)' : ''}</span>
                  {control}
                  {item.hint && <small className="form-hint">{item.hint}</small>}
                </label>
              )
            })}
          </div>
          {error && (
            <div className="form-error" role="alert">
              {error.message}
              {error.details.length > 0 && <ul>{error.details.map((detail) => <li key={detail}>{detail}</li>)}</ul>}
            </div>
          )}
          <div className="modal-actions">
            <Button type="button" variant="subtle" onClick={onClose}>Annuler</Button>
            <Button type="submit" disabled={submitting}>{submitting ? 'Enregistrement…' : definition.submit}</Button>
          </div>
        </form>
      </section>
    </div>
  )
}
