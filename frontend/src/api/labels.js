// Libellés français des valeurs renvoyées par l'API, et droits d'accès aux pages par rôle.

export const projectStatusLabels = { planned: 'Planifié', in_progress: 'En cours', completed: 'Terminé', suspended: 'Suspendu' }
export const activityStatusLabels = { planned: 'Planifiée', in_progress: 'En cours', completed: 'Terminée', cancelled: 'Annulée' }
export const expenseStatusLabels = { draft: 'Brouillon', submitted: 'Soumise', validated: 'Validée', rejected: 'Rejetée' }
export const reportStatusLabels = { generating: 'En génération', draft: 'Brouillon', validated: 'Validé', failed: 'Échec' }
export const reportTypeLabels = { activity: 'Rapport d’activités', financial: 'Rapport financier', consolidated: 'Rapport consolidé' }
export const revenueTypeLabels = { funding: 'Financement', agr_sale: 'Vente AGR', other: 'Autre recette' }
export const donorAccessLabels = { none: 'Sans accès', invited: 'Invité', active: 'Actif', disabled: 'Suspendu' }
export const donorTypeLabels = { institution: 'Institution', ngo: 'ONG', private: 'Privé' }
export const beneficiaryCategoryLabels = { woman: 'Femme', youth: 'Jeune', farmer: 'Producteur', other: 'Autre' }
export const ageRangeLabels = { under_18: 'Moins de 18 ans', '18_35': '18 – 35 ans', '36_60': '36 – 60 ans', over_60: 'Plus de 60 ans' }

export const roleLabels = {
  admin: 'Administrateur',
  chef_projet: 'Chef de projet',
  animateur: 'Animateur terrain',
  financier: 'Financier / Comptable',
  bailleur: 'Partenaire / bailleur',
}

export const roleColors = { admin: 'green', chef_projet: 'blue', animateur: 'orange', financier: 'purple', bailleur: 'pink' }

export const regions = ['Centre', 'Littoral', 'Ouest', 'Nord-Ouest', 'Sud-Ouest', 'Sud', 'Est', 'Adamaoua', 'Nord', 'Extrême-Nord']

// Pages visibles par rôle (les droits réels sont appliqués par l'API).
const pageAccess = {
  admin: ['projects', 'campaigns', 'field', 'finance', 'bioferna', 'reports', 'donors', 'team', 'history'],
  chef_projet: ['projects', 'campaigns', 'field', 'finance', 'bioferna', 'reports', 'donors'],
  animateur: ['projects', 'campaigns', 'field', 'finance', 'bioferna'],
  financier: ['projects', 'campaigns', 'finance', 'bioferna', 'reports', 'donors'],
  bailleur: ['projects', 'reports'],
}

export function canAccess(role, page) {
  if (page === 'dashboard' || page === 'settings') return true
  return (pageAccess[role] || []).includes(page)
}

export const isStaff = (role) => ['admin', 'chef_projet', 'financier'].includes(role)
export const canValidateExpenses = (role) => ['admin', 'financier'].includes(role)

// Libellés des actions du journal d'audit
export const auditLabels = {
  'auth.login': 'Connexion à l’espace de travail',
  'auth.donor_login': 'Connexion d’un bailleur',
  'user.password_changed': 'Mot de passe modifié',
  'user.enabled': 'Compte réactivé',
  'user.disabled': 'Compte désactivé',
  'project.restored': 'Projet restauré',
  'revenue.updated': 'Recette modifiée',
  'revenue.deleted': 'Recette supprimée',
  'project.created': 'Nouveau projet créé',
  'project.status_changed': 'Statut de projet modifié',
  'project.archived': 'Projet archivé',
  'project.deleted': 'Projet supprimé',
  'expense.submitted': 'Dépense soumise à validation',
  'expense.validated': 'Dépense validée',
  'expense.rejected': 'Dépense rejetée',
  'revenue.created': 'Recette enregistrée',
  'report.validated': 'Rapport validé',
  'report.downloaded_by_donor': 'Rapport consulté par un bailleur',
  'user.created': 'Compte utilisateur créé',
  'user.role_changed': 'Rôle utilisateur modifié',
  'user.password_reset': 'Mot de passe réinitialisé',
  'agr.stock_adjusted': 'Stock BioFerNa ajusté',
  'export.accounting': 'Export comptable téléchargé',
}
