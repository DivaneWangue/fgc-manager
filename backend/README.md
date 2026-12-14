# Backend

Socle prévu pour Laravel, PHP-FPM et PostgreSQL. Les dossiers ci-dessous
préparent l'organisation du code ; le squelette Laravel et les endpoints ne
sont pas encore générés.

```text
app/
  Domain/              # règles métier par domaine
  Http/
    Controllers/Api/V1/
    Middleware/
    Requests/
    Resources/
  Models/
  Policies/
  Services/
bootstrap/
config/
database/
  factories/
  migrations/
  seeders/
routes/
storage/
tests/
  Feature/
  Unit/
```

Le conteneur utilise PHP 8.4-FPM avec les extensions PostgreSQL, intl, zip,
bcmath et OPcache. Nginx transmettra les requêtes `/api/` au service PHP-FPM.
