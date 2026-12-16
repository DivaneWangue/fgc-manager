import { api, downloadFile } from '../api/client.js'
import { formatMoney } from '../utils/formatters.js'
import { uploadReceiptAndSubmit } from './saveRecord.js'

// Actions déclenchées depuis les pages (boutons des tableaux, paramètres, notifications…).
// ctx = { perform, reload, notify, openModal, onUserChange, offlineQueue, setOfflineQueue }
export default function createActions({ perform, reload, notify, openModal, onUserChange, offlineQueue, setOfflineQueue }) {
  return {
    expense: (expense, action, payload) => {
      const keys = ['expenses', 'projects', 'dashboard']
      if (action === 'receipt') return perform(() => uploadReceiptAndSubmit(expense.id, payload), 'Justificatif ajouté : la dépense est soumise pour validation.', keys)
      if (action === 'submit') return perform(() => api(`/expenses/${expense.id}/submit`, { method: 'POST' }), 'La dépense est soumise pour validation.', keys)
      if (action === 'validate') return perform(() => api(`/expenses/${expense.id}/validate`, { method: 'POST' }), `Dépense validée : ${formatMoney(expense.amount)} imputés au budget.`, keys)
      if (action === 'reject') return perform(() => api(`/expenses/${expense.id}/reject`, { method: 'POST', body: { reason: payload } }), 'La dépense a été rejetée.', keys)
      if (action === 'download') return perform(() => downloadFile(`/attachments/${expense.receipt.id}/download`, expense.receipt.fileName))
      return Promise.resolve(false)
    },

    report: (report, action) => {
      if (action === 'download') return perform(() => downloadFile(`/reports/${report.id}/download`, `${report.title}.pdf`))
      if (action === 'export') return perform(() => downloadFile(`/reports/${report.id}/export`, `${report.title}.csv`))
      if (action === 'validate') return perform(() => api(`/reports/${report.id}/validate`, { method: 'POST' }), 'Le rapport est validé : il est maintenant visible par le bailleur.', ['reports'])
      if (action === 'regenerate') return perform(() => api(`/reports/${report.id}/regenerate`, { method: 'POST' }), 'Le rapport est en cours de régénération.', ['reports'])
      if (action === 'delete') return perform(() => api(`/reports/${report.id}`, { method: 'DELETE' }), 'Le rapport a été supprimé.', ['reports'])
      return Promise.resolve(false)
    },

    accountingExport: () => perform(() => downloadFile('/exports/accounting', 'export-comptable.csv'), 'L’export comptable a été téléchargé.'),

    donorAccess: (donor, grant) => perform(
      () => api(`/donors/${donor.id}/access`, { method: grant ? 'POST' : 'DELETE' }),
      grant ? `Accès ouvert pour ${donor.organization} : les identifiants ont été envoyés à ${donor.email}.` : `Accès suspendu pour ${donor.organization}.`,
      ['donors'],
    ),

    user: (member, action) => {
      if (action === 'toggle') return perform(() => api(`/users/${member.id}`, { method: 'PATCH', body: { active: !member.active } }), member.active ? `Le compte de ${member.name} est désactivé.` : `Le compte de ${member.name} est réactivé.`, ['users'])
      if (action === 'edit') return openModal('memberEdit', { id: member.id, avatar: member.avatar || '', role: member.roleCode, region: member.rawRegion || 'Yaoundé' })
      if (action === 'reset') return perform(() => api(`/users/${member.id}/reset-password`, { method: 'POST' }), `Un nouveau mot de passe temporaire a été envoyé à ${member.email}.`)
      return Promise.resolve(false)
    },

    profile: (values) => perform(async () => onUserChange(await api('/auth/me', { method: 'PATCH', body: values })), 'Votre profil a été mis à jour.'),

    password: (currentPassword, newPassword) => perform(() => api('/auth/password', { method: 'POST', body: { currentPassword, newPassword } }), 'Votre mot de passe a été modifié.'),

    readNotification: (id) => perform(() => api(`/notifications/${id}/read`, { method: 'POST' }), null, ['notifications']),

    readAllNotifications: () => perform(() => api('/notifications/read-all', { method: 'POST' }), 'Toutes les notifications sont marquées comme lues.', ['notifications']),

    // Envoie les collectes gardées hors connexion ; celles refusées restent sur l'appareil.
    synchronize: async () => {
      if (offlineQueue.length === 0) return
      try {
        // Les titres ne servent qu'à l'affichage local : on ne les envoie pas
        const sessions = offlineQueue.map((item) => {
          const payload = { ...item }
          delete payload.activityTitle
          delete payload.projectTitle
          return payload
        })
        const result = await api('/sync', { method: 'POST', body: { sessions } })
        const failed = result.sessions.filter((item) => item.status === 'error')
        setOfflineQueue((queue) => queue.filter((item) => failed.some((error) => error.clientId === item.clientId)))
        await reload('sessions', 'activities', 'beneficiaryStats', 'dashboard')
        const done = result.sessions.length - failed.length
        if (failed.length) notify(`${done} collecte(s) synchronisée(s), ${failed.length} refusée(s) : ${failed[0].message}`, 'error')
        else notify(`${done} collecte${done > 1 ? 's' : ''} synchronisée${done > 1 ? 's' : ''}.`)
      } catch (exception) {
        notify(exception.message, 'error')
      }
    },
  }
}
