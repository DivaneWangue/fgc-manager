export function formatMoney(value) {
  return `${new Intl.NumberFormat('fr-FR').format(Number(value) || 0)} FCFA`
}

export function formatDate(value) {
  if (!value) return '—'
  return new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }).format(new Date(`${value}T00:00:00`))
}
