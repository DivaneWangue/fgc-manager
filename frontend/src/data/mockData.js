export const initialProjects = [
  {
    id: 'FGC-024',
    name: 'Restauration des forêts communautaires',
    donor: 'Green Climate Fund',
    region: 'Centre',
    budget: 28500000,
    spent: 17385000,
    progress: 68,
    status: 'En cours',
    endDate: '2026-11-30',
    beneficiaries: 1240,
    icon: 'tree',
    color: 'green',
  },
  {
    id: 'FGC-023',
    name: 'Agroécologie et sécurité alimentaire',
    donor: 'Fondation Nsia',
    region: 'Ouest',
    budget: 16200000,
    spent: 8100000,
    progress: 52,
    status: 'En cours',
    endDate: '2026-09-15',
    beneficiaries: 860,
    icon: 'sprout',
    color: 'orange',
  },
  {
    id: 'FGC-022',
    name: 'Économie circulaire des jeunes',
    donor: 'Union Européenne',
    region: 'Littoral',
    budget: 9800000,
    spent: 2940000,
    progress: 34,
    status: 'En cours',
    endDate: '2027-02-28',
    beneficiaries: 530,
    icon: 'recycle',
    color: 'blue',
  },
  {
    id: 'FGC-021',
    name: 'Sensibilisation climat et déchets',
    donor: 'Réseau Terre',
    region: 'Nord-Ouest',
    budget: 7400000,
    spent: 6512000,
    progress: 100,
    status: 'Terminé',
    endDate: '2026-03-20',
    beneficiaries: 2180,
    icon: 'megaphone',
    color: 'purple',
  },
]

export const initialCampaigns = [
  {
    id: 'CAM-018',
    name: 'Une école, un arbre',
    region: 'Centre',
    date: '2026-06-18',
    type: 'Reboisement',
    beneficiaries: 320,
    sessions: 8,
    status: 'En cours',
  },
  {
    id: 'CAM-017',
    name: 'Compostage au quotidien',
    region: 'Littoral',
    date: '2026-06-12',
    type: 'Sensibilisation',
    beneficiaries: 185,
    sessions: 5,
    status: 'En cours',
  },
  {
    id: 'CAM-016',
    name: 'Femmes et agroécologie',
    region: 'Ouest',
    date: '2026-05-29',
    type: 'Formation',
    beneficiaries: 96,
    sessions: 3,
    status: 'Terminée',
  },
]

export const initialTransactions = [
  { id: 'TR-092', label: 'Plants et matériel de pépinière', project: 'FGC-024', category: 'Équipement', type: 'Dépense', amount: 1250000, date: '2026-06-16', status: 'Validée' },
  { id: 'TR-091', label: 'Tranche 2 — Green Climate Fund', project: 'FGC-024', category: 'Financement', type: 'Recette', amount: 8500000, date: '2026-06-14', status: 'Validée' },
  { id: 'TR-090', label: 'Transport équipe terrain', project: 'FGC-023', category: 'Transport', type: 'Dépense', amount: 380000, date: '2026-06-12', status: 'À vérifier' },
  { id: 'TR-089', label: 'Vente BioFerNa — coopérative Mbankomo', project: 'AGR-BFN', category: 'Vente', type: 'Recette', amount: 245000, date: '2026-06-10', status: 'Validée' },
  { id: 'TR-088', label: 'Kit de formation agroécologique', project: 'FGC-023', category: 'Formation', type: 'Dépense', amount: 640000, date: '2026-06-08', status: 'Validée' },
]

export const initialProducts = [
  { id: 'BIO-001', name: 'BioFerNa liquide', category: 'Biofertilisant', stock: 420, unit: 'L', threshold: 100, price: 2500 },
  { id: 'BIO-002', name: 'BioFerNa granulé', category: 'Biofertilisant', stock: 185, unit: 'kg', threshold: 80, price: 1800 },
  { id: 'BIO-003', name: 'Compost enrichi', category: 'Amendement', stock: 68, unit: 'sacs', threshold: 75, price: 3500 },
]

export const initialDonors = [
  { id: 'BAI-008', organization: 'Green Climate Fund', contact: 'Aïcha Mvondo', email: 'a.mvondo@gcf.example', projects: 2, access: 'Actif', reports: 4, color: 'green' },
  { id: 'BAI-007', organization: 'Union Européenne', contact: 'Marc Nguema', email: 'm.nguema@eu.example', projects: 1, access: 'Actif', reports: 3, color: 'blue' },
  { id: 'BAI-006', organization: 'Fondation Nsia', contact: 'Sandrine Talla', email: 's.talla@nsia.example', projects: 1, access: 'À inviter', reports: 2, color: 'orange' },
  { id: 'BAI-005', organization: 'Réseau Terre', contact: 'Pauline Ewane', email: 'p.ewane@terre.example', projects: 1, access: 'Actif', reports: 5, color: 'purple' },
]

export const initialTeam = [
  { id: 'USR-014', name: 'Marie-Claire Tchoumi', email: 'mc.tchoumi@family-green.org', role: 'Administratrice', region: 'Yaoundé', initials: 'MT', color: 'green', status: 'Actif' },
  { id: 'USR-013', name: 'Jean-Pierre Ndom', email: 'jp.ndom@family-green.org', role: 'Chef de projet', region: 'Centre', initials: 'JN', color: 'blue', status: 'Actif' },
  { id: 'USR-012', name: 'Estelle Manka', email: 'e.manka@family-green.org', role: 'Animatrice terrain', region: 'Ouest', initials: 'EM', color: 'orange', status: 'Actif' },
  { id: 'USR-011', name: 'Armand Fopa', email: 'a.fopa@family-green.org', role: 'Financier / Comptable', region: 'Yaoundé', initials: 'AF', color: 'purple', status: 'Actif' },
  { id: 'USR-010', name: 'Hervé Ngu', email: 'h.ngu@family-green.org', role: 'Animateur terrain', region: 'Littoral', initials: 'HN', color: 'pink', status: 'Actif' },
]

export const initialFieldEntries = [
  { id: 'COL-036', project: 'Restauration des forêts communautaires', location: 'Mbankomo, Centre', date: '2026-06-17', beneficiaries: 42, women: 25, status: 'Synchronisée' },
  { id: 'COL-035', project: 'Agroécologie et sécurité alimentaire', location: 'Bafoussam, Ouest', date: '2026-06-16', beneficiaries: 28, women: 18, status: 'À synchroniser' },
  { id: 'COL-034', project: 'Économie circulaire des jeunes', location: 'Douala, Littoral', date: '2026-06-15', beneficiaries: 36, women: 19, status: 'Synchronisée' },
]

export const recentActivity = [
  { id: 1, title: 'Nouvelle activité ajoutée', detail: 'Pépinière communautaire · Centre', time: 'Il y a 24 min', initials: 'JN', color: 'blue' },
  { id: 2, title: 'Dépense soumise à validation', detail: 'Transport terrain · 380 000 FCFA', time: 'Il y a 1 h', initials: 'AF', color: 'purple' },
  { id: 3, title: 'Rapport consulté', detail: 'Green Climate Fund · Juin 2026', time: 'Il y a 3 h', initials: 'AM', color: 'orange' },
  { id: 4, title: 'Collecte synchronisée', detail: '28 bénéficiaires · Bafoussam', time: 'Hier à 16:40', initials: 'EM', color: 'green' },
]

export const monthlyActivity = [
  { month: 'Jan', actual: 36, target: 45 },
  { month: 'Fév', actual: 50, target: 52 },
  { month: 'Mar', actual: 43, target: 58 },
  { month: 'Avr', actual: 66, target: 62 },
  { month: 'Mai', actual: 61, target: 70 },
  { month: 'Juin', actual: 82, target: 76 },
  { month: 'Juil', actual: 72, target: 82 },
  { month: 'Août', actual: 90, target: 88 },
]
