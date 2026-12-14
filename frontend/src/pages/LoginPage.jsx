import { useState } from 'react'
import { ArrowRight, KeyRound, Leaf, LockKeyhole, Mail, ShieldCheck } from 'lucide-react'
import { api, setToken } from '../api/client.js'
import { Button } from '../components/ui.jsx'

// Connexion en trois étapes possibles :
// 1. e-mail + mot de passe ;
// 2. code reçu par e-mail (Administrateur et Financier) ;
// 3. nouveau mot de passe si le compte utilise encore un mot de passe temporaire.
export default function LoginPage({ onLogin, onBack, notice }) {
  const [step, setStep] = useState('credentials')
  const [form, setForm] = useState({ email: '', password: '', code: '', newPassword: '', confirm: '' })
  const [challengeId, setChallengeId] = useState('')
  const [pendingUser, setPendingUser] = useState(null)
  const [error, setError] = useState(notice || '')
  const [busy, setBusy] = useState(false)

  const update = (name) => (event) => setForm((current) => ({ ...current, [name]: event.target.value }))

  async function run(action) {
    setBusy(true)
    setError('')
    try {
      await action()
    } catch (exception) {
      setError(exception.violations?.[0]?.message || exception.message)
    } finally {
      setBusy(false)
    }
  }

  function openSession(result) {
    setToken(result.token)
    if (result.user.mustChangePassword) {
      setPendingUser(result.user)
      setStep('password')
      return
    }
    onLogin(result.user)
  }

  function submitCredentials(event) {
    event.preventDefault()
    run(async () => {
      const result = await api('/auth/login', { method: 'POST', body: { email: form.email.trim(), password: form.password } })
      if (result.twoFactorRequired) {
        setChallengeId(result.challengeId)
        setStep('code')
        return
      }
      openSession(result)
    })
  }

  function submitCode(event) {
    event.preventDefault()
    run(async () => {
      openSession(await api('/auth/2fa/verify', { method: 'POST', body: { challengeId, code: form.code.trim() } }))
    })
  }

  function submitPassword(event) {
    event.preventDefault()
    if (form.newPassword !== form.confirm) {
      setError('Les deux mots de passe ne sont pas identiques.')
      return
    }
    run(async () => {
      await api('/auth/password', { method: 'POST', body: { currentPassword: form.password, newPassword: form.newPassword } })
      onLogin({ ...pendingUser, mustChangePassword: false })
    })
  }

  return (
    <div className="login-screen">
      <section className="login-card">
        <div className="login-brand">
          <span className="brand-mark"><Leaf size={21} fill="currentColor" /></span>
          <span className="brand-copy"><strong>FGC <span>MANAGER</span></strong><small>FAMILY GREEN CORPORATION</small></span>
        </div>

        {step === 'credentials' && (
          <form onSubmit={submitCredentials}>
            <h1>Connexion</h1>
            <p>Accédez à l’espace de travail de la Family Green Corporation.</p>
            <label className="form-field" htmlFor="login-email">
              <span>Adresse e-mail</span>
              <span className="login-input"><Mail size={16} /><input id="login-email" type="email" autoComplete="username" required value={form.email} onChange={update('email')} /></span>
            </label>
            <label className="form-field" htmlFor="login-password">
              <span>Mot de passe</span>
              <span className="login-input"><LockKeyhole size={16} /><input id="login-password" type="password" autoComplete="current-password" required value={form.password} onChange={update('password')} /></span>
            </label>
            {error && <p className="form-error" role="alert">{error}</p>}
            <Button type="submit" disabled={busy}>{busy ? 'Connexion…' : 'Se connecter'} <ArrowRight size={16} /></Button>
            {onBack && <button type="button" className="login-back" onClick={onBack}>← Retour à la vue d’ensemble</button>}
          </form>
        )}

        {step === 'code' && (
          <form onSubmit={submitCode}>
            <span className="login-step-icon"><ShieldCheck size={22} /></span>
            <h1>Vérification</h1>
            <p>Un code à 6 chiffres vient d’être envoyé à <strong>{form.email}</strong>. Il est valable quelques minutes.</p>
            <label className="form-field" htmlFor="login-code">
              <span>Code de vérification</span>
              <span className="login-input"><KeyRound size={16} /><input id="login-code" inputMode="numeric" autoComplete="one-time-code" maxLength={6} required value={form.code} onChange={update('code')} /></span>
            </label>
            {error && <p className="form-error" role="alert">{error}</p>}
            <Button type="submit" disabled={busy}>{busy ? 'Vérification…' : 'Valider le code'}</Button>
            <button type="button" className="login-back" onClick={() => { setStep('credentials'); setError('') }}>← Revenir à la connexion</button>
          </form>
        )}

        {step === 'password' && (
          <form onSubmit={submitPassword}>
            <span className="login-step-icon"><KeyRound size={22} /></span>
            <h1>Choisissez votre mot de passe</h1>
            <p>Vous utilisez un mot de passe temporaire. Choisissez-en un nouveau d’au moins 10 caractères.</p>
            <label className="form-field" htmlFor="login-new-password">
              <span>Nouveau mot de passe</span>
              <span className="login-input"><LockKeyhole size={16} /><input id="login-new-password" type="password" autoComplete="new-password" minLength={10} required value={form.newPassword} onChange={update('newPassword')} /></span>
            </label>
            <label className="form-field" htmlFor="login-confirm">
              <span>Confirmez le mot de passe</span>
              <span className="login-input"><LockKeyhole size={16} /><input id="login-confirm" type="password" autoComplete="new-password" minLength={10} required value={form.confirm} onChange={update('confirm')} /></span>
            </label>
            {error && <p className="form-error" role="alert">{error}</p>}
            <Button type="submit" disabled={busy}>{busy ? 'Enregistrement…' : 'Enregistrer et continuer'}</Button>
          </form>
        )}
      </section>
      <p className="login-footer">© 2026 Family Green Corporation · Chaque action compte</p>
    </div>
  )
}
