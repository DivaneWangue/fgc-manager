# FGC Manager

Architecture de départ du Family Green Digital System (FGDS).

## Structure

- `backend/` : socle Laravel/PHP-FPM et organisation des domaines métier.
- `frontend/` : application web React/Vite, ses dépendances et sa configuration Docker.
- `mobile/` : client mobile React/Vite indépendant, prévu pour évoluer en PWA.
- `nginx/` : reverse proxy vers le web, le mobile et l'API PHP.
- `docker-compose.yaml` : services web, mobile, backend et PostgreSQL.

## Démarrage local

Prérequis : Docker Desktop avec Docker Compose.

```powershell
docker compose up --build
```

- Web : http://localhost:8080
- Mobile : http://localhost:8080/mobile/
- API : http://localhost:8080/api/

Le mot de passe PostgreSQL par défaut est réservé au développement local. Le
remplacer via la variable `DB_PASSWORD` avant tout déploiement.

Cette étape met en place l'architecture et les conteneurs. L'API Laravel, les
fonctionnalités métier et le mode hors connexion ne sont pas encore implémentés.
