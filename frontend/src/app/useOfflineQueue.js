import { useEffect, useState } from 'react'

const OFFLINE_KEY = 'fgc.offlineSessions'

function readQueue() {
  try {
    return JSON.parse(window.localStorage.getItem(OFFLINE_KEY) || '[]')
  } catch {
    return []
  }
}

// Collectes terrain saisies hors connexion, gardées sur l'appareil jusqu'à la synchronisation.
export default function useOfflineQueue() {
  const [queue, setQueue] = useState(readQueue)

  useEffect(() => {
    window.localStorage.setItem(OFFLINE_KEY, JSON.stringify(queue))
  }, [queue])

  return [queue, setQueue]
}
