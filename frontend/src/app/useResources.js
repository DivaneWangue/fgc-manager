import { useCallback, useRef, useState } from 'react'
import { emptyValue, loaders } from '../api/resources.js'

// Cache des collections de l'API (projets, dépenses, utilisateurs…), chargées à la demande.
// onError reçoit l'erreur à afficher quand un chargement échoue.
export default function useResources(onError) {
  const [data, setData] = useState({})
  const [pending, setPending] = useState(0)
  const cache = useRef({})
  const loaded = useRef(new Set())

  // Charge les collections demandées (une seule fois, sauf si force) et renvoie le cache à jour.
  const load = useCallback(async (keys, force = false) => {
    const wanted = keys.filter((key) => force || !loaded.current.has(key))
    if (wanted.length === 0) return cache.current
    wanted.forEach((key) => loaded.current.add(key))
    setPending((count) => count + 1)
    const results = await Promise.allSettled(wanted.map((key) => loaders[key]()))
    setPending((count) => count - 1)
    let failure = null
    wanted.forEach((key, index) => {
      const result = results[index]
      if (result.status === 'fulfilled') {
        cache.current = { ...cache.current, [key]: result.value }
      } else {
        if (!(key in cache.current)) cache.current = { ...cache.current, [key]: emptyValue(key) }
        // 403 : le rôle n'a pas accès à cette collection, ce n'est pas une erreur à afficher.
        if (![401, 403].includes(result.reason?.status)) failure = result.reason
        if (result.reason?.status !== 403) loaded.current.delete(key)
      }
    })
    setData(cache.current)
    if (failure) onError(failure)
    return cache.current
  }, [onError])

  const reload = useCallback((...keys) => load(keys, true), [load])

  return { data, pending, load, reload }
}
