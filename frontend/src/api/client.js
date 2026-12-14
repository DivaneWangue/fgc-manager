// Client HTTP de l'API FGC Manager (Symfony).
// Le jeton de session est gardé dans le navigateur et envoyé dans l'en-tête Authorization.

const API_URL = (import.meta.env.VITE_API_URL || '/api/v1').replace(/\/$/, '')
const TOKEN_KEY = 'fgc.token'

let token = window.localStorage.getItem(TOKEN_KEY)
let unauthorizedHandler = null

export class ApiError extends Error {
  constructor(status, body) {
    super(body?.error?.message || defaultMessage(status))
    this.name = 'ApiError'
    this.status = status
    this.code = body?.error?.code || null
    this.violations = body?.error?.violations || []
  }
}

function defaultMessage(status) {
  if (status === 0) return 'Impossible de joindre le serveur. Vérifiez que l’API est démarrée.'
  if (status === 403) return 'Vous n’avez pas les droits pour cette action.'
  if (status === 404) return 'Élément introuvable.'
  return 'Une erreur est survenue. Réessayez dans un instant.'
}

export function getToken() {
  return token
}

export function setToken(value) {
  token = value || null
  if (token) window.localStorage.setItem(TOKEN_KEY, token)
  else window.localStorage.removeItem(TOKEN_KEY)
}

/** Appelée quand l'API répond 401 alors qu'une session était ouverte (jeton expiré ou révoqué). */
export function onUnauthorized(handler) {
  unauthorizedHandler = handler
}

export async function api(path, { method = 'GET', body, query, raw = false } = {}) {
  const url = new URL(API_URL + path, window.location.origin)
  for (const [key, value] of Object.entries(query || {})) {
    if (value !== undefined && value !== null && value !== '') url.searchParams.set(key, value)
  }

  const headers = { Accept: 'application/json' }
  if (token) headers.Authorization = `Bearer ${token}`
  let payload
  if (body instanceof FormData) {
    payload = body
  } else if (body !== undefined) {
    headers['Content-Type'] = 'application/json'
    payload = JSON.stringify(body)
  }

  let response
  try {
    response = await fetch(url, { method, headers, body: payload })
  } catch {
    throw new ApiError(0, null)
  }

  if (!response.ok) {
    const data = await response.json().catch(() => null)
    if (response.status === 401 && token && !path.startsWith('/auth/login')) unauthorizedHandler?.()
    throw new ApiError(response.status, data)
  }
  if (raw) return response
  if (response.status === 204) return null
  return response.json()
}

/** Télécharge un fichier protégé (PDF, justificatif, export) avec le jeton de session. */
export async function downloadFile(path, fallbackName) {
  const response = await api(path, { raw: true })
  const blob = await response.blob()
  const disposition = response.headers.get('Content-Disposition') || ''
  const match = disposition.match(/filename\*?=(?:UTF-8'')?"?([^";]+)"?/i)
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = match ? decodeURIComponent(match[1]) : fallbackName
  link.click()
  window.setTimeout(() => URL.revokeObjectURL(url), 1000)
}
