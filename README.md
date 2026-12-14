# FGC Manager

Family Green Digital System (FGDS) : API Symfony, interface web et application mobile.

## Structure

- `backend/` : API Symfony (PHP-FPM), organisée par module métier.
- `frontend/` : application web React/Vite, ses dépendances et sa configuration Docker.
- `mobile/` : client mobile React/Vite indépendant, prévu pour évoluer en PWA.
- `nginx/` : reverse proxy vers le web, le mobile et l'API PHP.
- `docker-compose.yaml` : services web, mobile, backend, worker (tâches de fond) et PostgreSQL.
- `docker-compose.override.yaml` : développement local uniquement (PostgreSQL exposé sur le port 55432).

## Démarrage local

Prérequis : Docker Desktop avec Docker Compose.

```powershell
docker compose up --build
```

- Web : http://localhost:8080
- Mobile : http://localhost:8080/mobile/
- API : http://localhost:8080/api/ (documentation : http://localhost:8080/api/doc)

Au premier démarrage, créer le schéma de la base et charger les données de démonstration :

```powershell
docker compose exec backend php bin/console doctrine:migrations:migrate --no-interaction
docker compose exec backend php bin/console doctrine:fixtures:load --no-interaction
```

Les données de démonstration ne sont disponibles qu'avec les dépendances de
développement. Sur une installation réelle, créer le premier administrateur avec
`php bin/console app:create-admin <email> <prénom> <nom>`. Le détail
de l'API, des comptes de démonstration et des tests est dans
[backend/README.md](backend/README.md).

Le mot de passe PostgreSQL par défaut est réservé au développement local. Le
remplacer via la variable `DB_PASSWORD` avant tout déploiement.

## Frontend web

L'interface React couvre le tableau de bord, les projets, activités, collectes
terrain, finances, BioFerNa/AGR, rapports, bailleurs, équipe et paramètres.
Elle est connectée à l'API : données et formulaires enregistrés en base.

La Vue d'ensemble est publique et en lecture seule : elle affiche les chiffres
consolidés sans connexion (route `GET /api/v1/public/overview`, sans données
personnelles ni dépenses en attente). Le bouton « Accéder à l'espace de travail »
ouvre le formulaire de connexion ; l'espace de travail s'adapte ensuite au rôle.

Pour lancer le frontend et l'API sans Docker (sauf la base) :

```powershell
# Terminal 1, depuis la racine du dépôt : base de données puis API (http://127.0.0.1:8000)
docker compose up -d database
Set-Location backend
composer serve

# Terminal 2, depuis la racine du dépôt : interface web (http://localhost:5173)
Set-Location frontend
npm install
npm run dev
```

Ouvrir http://localhost:5173 et se connecter avec un compte de démonstration
(mot de passe `FgcDemo2026!`, liste dans [backend/README.md](backend/README.md)).
En développement, Vite relaie les appels `/api` vers `http://127.0.0.1:8000`
(variable `API_PROXY_TARGET` pour changer d'adresse). Derrière Nginx, le
frontend appelle `/api/v1` sur la même origine.

Contrôles disponibles depuis `frontend/` : `npm run build` et `npm run lint`.

Le frontend n'est pas encore branché sur l'API : il utilise toujours les
données de démonstration en mémoire.
