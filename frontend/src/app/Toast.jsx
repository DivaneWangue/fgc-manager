import { AlertCircle, Check, X } from 'lucide-react'

// Message de confirmation ou d'erreur affiché en bas à droite après une action.
export default function Toast({ toast, onClose }) {
  if (!toast) return null
  const isError = toast.tone === 'error'
  return (
    <div className={`toast-message ${isError ? 'toast-error' : ''}`} role={isError ? 'alert' : 'status'}>
      <span>{isError ? <AlertCircle size={17} /> : <Check size={17} />}</span>
      {toast.message}
      <button aria-label="Fermer la notification" onClick={onClose}><X size={15} /></button>
    </div>
  )
}
