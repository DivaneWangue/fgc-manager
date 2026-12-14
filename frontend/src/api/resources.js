import { api } from './client.js'
import { activityStatusLabels, donorAccessLabels, expenseStatusLabels, projectStatusLabels, reportStatusLabels, roleColors, roleLabels } from './labels.js'

// Chargement des données de l'API, mises en forme pour les écrans.
// Chaque clé correspond à une collection ; les pages déclarent celles dont elles ont besoin.

const ALL = { limit: 100 }
const colors = ['green', 'orange', 'blue', 'purple']
const items = (response) => response.items

export function mapProject(project, index = 0) {
  const metrics = project.metrics || {}
  return {
    id: project.id,
    code: project.code,
    name: project.title,
    description: project.description,
    donor: project.donor?.name || '—',
    donorId: project.donor?.id || null,
    region: project.region || '—',
    budget: Number(project.totalBudget),
    spent: Number(metrics.spent || 0),
    progress: metrics.progress || 0,
    beneficiaries: metrics.beneficiaries || 0,
    activities: metrics.activities || 0,
    status: projectStatusLabels[project.status] || project.status,
    statusCode: project.status,
    startDate: project.startDate,
    endDate: project.endDate,
    manager: project.manager?.fullName || null,
    axis: project.strategicAxis?.label || null,
    color: colors[index % colors.length],
  }
}

export function mapActivity(activity) {
  return {
    ...activity,
    name: activity.title,
    statusLabel: activityStatusLabels[activity.status] || activity.status,
  }
}

export function mapExpense(expense) {
  return {
    key: `E-${expense.id}`,
    id: expense.id,
    kind: 'expense',
    label: expense.label,
    projectId: expense.project.id,
    projectName: expense.project.title,
    category: expense.budgetLine?.category || expense.category || '—',
    type: 'Dépense',
    amount: Number(expense.amount),
    date: expense.date,
    status: expenseStatusLabels[expense.status] || expense.status,
    statusCode: expense.status,
    receipt: expense.receipt,
    rejectionReason: expense.rejectionReason,
    createdBy: expense.createdBy,
  }
}

export function mapRevenue(revenue) {
  return {
    key: `R-${revenue.id}`,
    id: revenue.id,
    kind: 'revenue',
    label: revenue.source,
    projectId: revenue.project.id,
    projectName: revenue.project.title,
    category: revenue.type === 'agr_sale' ? 'Vente AGR' : revenue.type === 'funding' ? 'Financement' : 'Autre recette',
    type: 'Recette',
    amount: Number(revenue.amount),
    date: revenue.date,
    status: 'Enregistrée',
    statusCode: 'recorded',
  }
}

export function mapProduct(product) {
  return {
    id: product.id,
    name: product.name,
    category: product.category || '—',
    unit: product.unit,
    price: Number(product.standardUnitPrice),
    stock: Number(product.stock?.quantityAvailable || 0),
    threshold: Number(product.stock?.alertThreshold || 0),
    belowThreshold: Boolean(product.stock?.belowThreshold),
    active: product.active,
  }
}

export function mapDonor(donor, index = 0) {
  return {
    id: donor.id,
    organization: donor.name,
    type: donor.type,
    country: donor.country,
    contact: donor.contactName || '—',
    email: donor.email || '',
    phone: donor.phone,
    projects: donor.projectsCount,
    accessCode: donor.access,
    access: donorAccessLabels[donor.access] || donor.access,
    lastLoginAt: donor.lastLoginAt,
    color: colors[index % colors.length],
  }
}

export function mapUser(user) {
  return {
    id: user.id,
    name: user.fullName,
    firstName: user.firstName,
    lastName: user.lastName,
    email: user.email,
    phone: user.phone,
    roleCode: user.role,
    role: roleLabels[user.role] || user.role,
    region: user.region || '—',
    initials: user.initials,
    color: roleColors[user.role] || 'green',
    active: user.active,
    status: user.active ? 'Actif' : 'Inactif',
    lastLoginAt: user.lastLoginAt,
    mustChangePassword: user.mustChangePassword,
  }
}

export function mapReport(report) {
  return { ...report, statusLabel: reportStatusLabels[report.status] || report.status }
}

export const loaders = {
  projects: () => api('/projects', { query: ALL }).then((response) => response.items.map(mapProject)),
  dashboard: () => api('/dashboard'),
  activities: () => api('/activities', { query: ALL }).then((response) => response.items.map(mapActivity)),
  sessions: () => api('/sessions', { query: ALL }).then(items),
  beneficiaries: () => api('/beneficiaries', { query: ALL }),
  beneficiaryStats: () => api('/beneficiaries/stats'),
  expenses: () => api('/expenses', { query: ALL }).then((response) => response.items.map(mapExpense)),
  revenues: () => api('/revenues', { query: ALL }).then((response) => response.items.map(mapRevenue)),
  products: () => api('/agr/products').then((rows) => rows.map(mapProduct)),
  sales: () => api('/agr/sales', { query: ALL }).then(items),
  agrStats: () => api('/agr/stats'),
  donors: () => api('/donors').then((rows) => rows.map(mapDonor)),
  users: () => api('/users', { query: ALL }).then((response) => response.items.map(mapUser)),
  reports: () => api('/reports', { query: ALL }).then((response) => response.items.map(mapReport)),
  auditLogs: () => api('/audit-logs', { query: { limit: 6 } }).then(items),
  strategicAxes: () => api('/strategic-axes'),
  notifications: () => api('/notifications', { query: { limit: 10 } }),
}

// Valeur utilisée tant qu'une collection n'est pas chargée (ou si le rôle n'y a pas accès).
export function emptyValue(key) {
  return ['dashboard', 'beneficiaryStats', 'agrStats', 'notifications', 'beneficiaries'].includes(key) ? null : []
}

// Collections nécessaires à chaque page.
export const pageResources = {
  dashboard: ['dashboard', 'projects', 'auditLogs'],
  projects: ['projects'],
  campaigns: ['activities', 'sessions', 'beneficiaries', 'beneficiaryStats', 'projects'],
  field: ['sessions', 'activities'],
  finance: ['projects', 'expenses', 'revenues'],
  bioferna: ['products', 'sales', 'agrStats'],
  reports: ['reports', 'dashboard', 'projects'],
  donors: ['donors', 'projects', 'reports'],
  team: ['users'],
  history: ['users'],
  settings: [],
}
