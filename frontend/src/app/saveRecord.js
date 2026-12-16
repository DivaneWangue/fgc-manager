import { api } from '../api/client.js'

// Enregistrement des formulaires (ActionModal) : un envoi à l'API par type de formulaire.
// ctx = { reload, notify, user, onUserChange, online, activities, queueOffline }

const toNumber = (value) => (value === '' || value === undefined || value === null ? null : Number(value))
const orNull = (value) => (typeof value === 'string' ? (value.trim() === '' ? null : value.trim()) : value ?? null)

export async function uploadReceiptAndSubmit(expenseId, file) {
  const form = new FormData()
  form.append('file', file)
  await api(`/expenses/${expenseId}/receipt`, { method: 'POST', body: form })
  await api(`/expenses/${expenseId}/submit`, { method: 'POST' })
}

const savers = {
  async project(values, { reload, notify }) {
    const project = await api('/projects', {
      method: 'POST',
      body: {
        title: values.title.trim(),
        totalBudget: values.totalBudget,
        startDate: values.startDate,
        endDate: values.endDate,
        region: values.region,
        donorId: toNumber(values.donorId),
        strategicAxisId: toNumber(values.strategicAxisId),
        description: orNull(values.description),
      },
    })
    if (values.status === 'in_progress') await api(`/projects/${project.id}/status`, { method: 'POST', body: { status: 'in_progress' } })
    await reload('projects', 'dashboard', 'donors')
    notify(`Le projet « ${project.title} » a été créé sous le code ${project.code}.`)
  },

  async campaign(values, { reload, notify }) {
    const activity = await api(`/projects/${values.projectId}/activities`, {
      method: 'POST',
      body: { title: values.title.trim(), plannedStartDate: values.plannedStartDate, plannedEndDate: orNull(values.plannedEndDate), description: orNull(values.description) },
    })
    await reload('activities', 'projects')
    notify(`L’activité « ${activity.title} » a été planifiée.`)
  },

  async field(values, { reload, notify, online, activities, queueOffline }) {
    const session = {
      date: values.date,
      location: values.location.trim(),
      theme: orNull(values.theme),
      participantsCount: toNumber(values.participantsCount),
      region: values.region,
    }
    if (!online) {
      const activity = activities.find((item) => String(item.id) === String(values.activityId))
      queueOffline({ clientId: window.crypto.randomUUID(), activityId: Number(values.activityId), activityTitle: activity?.title || '', projectTitle: activity?.project.title || '', ...session })
      notify('Pas de réseau : la collecte est gardée sur cet appareil jusqu’à la synchronisation.')
      return
    }
    await api(`/activities/${values.activityId}/sessions`, { method: 'POST', body: session })
    await reload('sessions', 'activities', 'beneficiaryStats', 'dashboard')
    notify('La collecte terrain a été enregistrée.')
  },

  async finance(values, { reload, notify }) {
    if (values.type === 'revenue') {
      await api('/revenues', {
        method: 'POST',
        body: { projectId: Number(values.projectId), amount: values.amount, source: values.label.trim(), date: values.date, type: values.revenueType },
      })
      await reload('revenues', 'projects', 'dashboard')
      notify('La recette a été enregistrée.')
      return
    }
    const expense = await api('/expenses', {
      method: 'POST',
      body: { projectId: Number(values.projectId), budgetLineId: toNumber(values.budgetLineId), label: values.label.trim(), amount: values.amount, date: values.date },
    })
    let message = 'La dépense est enregistrée en brouillon. Ajoutez son justificatif pour la soumettre.'
    let tone = 'success'
    if (values.receipt) {
      try {
        await uploadReceiptAndSubmit(expense.id, values.receipt)
        message = 'La dépense a été soumise au Financier pour validation.'
      } catch (exception) {
        message = `La dépense est enregistrée en brouillon, mais le justificatif n’a pas pu être envoyé : ${exception.message}`
        tone = 'error'
      }
    }
    await reload('expenses', 'projects', 'dashboard')
    notify(message, tone)
  },

  async production(values, { reload, notify }) {
    await api('/agr/productions', {
      method: 'POST',
      body: { productId: Number(values.productId), quantity: values.quantity, date: values.date, zone: orNull(values.zone), productionCost: orNull(values.productionCost) },
    })
    await reload('products', 'agrStats', 'sales')
    notify('La production a été ajoutée au stock.')
  },

  async sale(values, { reload, notify }) {
    await api('/agr/sales', {
      method: 'POST',
      body: { productId: Number(values.productId), quantity: values.quantity, date: values.date, customer: orNull(values.customer), zone: orNull(values.zone) },
    })
    await reload('products', 'agrStats', 'sales')
    notify('La vente a été enregistrée et le stock mis à jour.')
  },

  async donor(values, { reload, notify }) {
    const donor = await api('/donors', {
      method: 'POST',
      body: { name: values.name.trim(), type: values.type, contactName: orNull(values.contactName), email: orNull(values.email), phone: orNull(values.phone), country: orNull(values.country) },
    })
    await reload('donors')
    notify(`${donor.name} a été ajouté aux partenaires.`)
  },

  async team(values, { reload, notify }) {
    const member = await api('/users', {
      method: 'POST',
      body: { firstName: values.firstName.trim(), lastName: values.lastName.trim(), email: values.email.trim(), role: values.role, region: values.region, phone: orNull(values.phone), avatar: values.avatar || null },
    })
    await reload('users')
    notify(`Le compte de ${member.fullName} a été créé. Son mot de passe temporaire lui a été envoyé par e-mail.`)
  },

  async memberEdit(values, { reload, notify, user, onUserChange }, context) {
    const member = await api(`/users/${context.id}`, {
      method: 'PATCH',
      body: { role: values.role, region: values.region, avatar: values.avatar || '' },
    })
    await reload('users')
    if (member.id === user.id) onUserChange(member)
    notify(`Le profil de ${member.fullName} a été mis à jour.`)
  },

  async report(values, { reload, notify }) {
    const report = await api('/reports', {
      method: 'POST',
      body: { type: values.type, projectId: toNumber(values.projectId), periodStart: values.periodStart, periodEnd: values.periodEnd, title: orNull(values.title) },
    })
    await reload('reports')
    const failed = report.status === 'failed'
    notify(failed ? 'La génération du rapport a échoué.' : `Le rapport « ${report.title} » a été lancé.`, failed ? 'error' : 'success')
  },
}

// context : valeurs initiales du formulaire (ex. l'id du membre modifié)
export default function saveRecord(type, values, ctx, context = {}) {
  const save = savers[type]
  return save ? save(values, ctx, context) : Promise.resolve()
}
