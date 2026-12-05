# volontariatomartinafranca.it

Rifacimento in Laravel del portale del volontariato di Martina Franca
(oggi WordPress multisito): un portale principale e un mini sito per ogni
associazione, su `/<slug>/`.

## Stack

- PHP 8.3, Laravel 12
- Filament 4 per l'area di gestione
- MySQL/MariaDB in produzione, SQLite in locale e nei test

## Architettura (fase 1: base del progetto)

**Multi-tenant a database unico.** Ogni associazione (`associations`) è un
tenant. I contenuti dei mini siti avranno una colonna `association_id` e
useranno il trait `App\Models\Concerns\BelongsToAssociation`, che:

- filtra le query sull'associazione corrente (`App\Support\CurrentAssociation`);
- compila `association_id` alla creazione;
- offre `Model::withoutAssociationScope()` per le query di tutta la rete
  (es. gli eventi aggregati del portale).

**Due pannelli Filament**

| Pannello | URL | Chi |
|---|---|---|
| CAV | `/admin` | super admin: associazioni, utenti, poi pagine del portale |
| Associazioni | `/gestione/{slug}` | editor: solo le proprie associazioni (il super admin vede tutte) |

Il login funziona da entrambi gli indirizzi: dopo l'accesso ognuno viene
portato al pannello giusto.

**Ruoli**

- `users.is_super_admin`: super admin del CAV (non assegnabile in massa).
- `association_user.role`: ruolo nell'associazione (per ora `editor`).
  Un utente può essere editor di più associazioni.

**Slug riservati.** Gli slug delle associazioni non possono coincidere con
percorsi del portale o di sistema: elenco in `config/associations.php`.

## Sviluppo locale

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Il seeder crea le 23 associazioni attuali (stessi slug del WordPress) e,
solo con `APP_ENV=local`, due utenti di prova con password `password`:

- `admin@example.test` (super admin) → http://localhost:8000/admin
- `editor@example.test` (editor di Cittadinanzattiva) → http://localhost:8000/gestione

## Test

```bash
php artisan test
vendor/bin/pint --test
```

Gli stessi controlli girano su GitHub Actions a ogni pull request.

## Deploy su Plesk (promemoria)

- PHP 8.3 o superiore, con le estensioni `intl`, `mbstring`, `pdo_mysql`, `zip`, `gd`.
- Document root del dominio su `public/`.
- `.env` con `APP_ENV=production`, `APP_DEBUG=false` e i dati MySQL.
- Dopo ogni aggiornamento:
  `composer install --no-dev --optimize-autoloader`,
  `php artisan migrate --force`, `php artisan optimize`
  (gli asset di Filament si pubblicano da soli con `composer install`).
- Primo accesso: `php artisan app:crea-super-admin`.
- Operazione pianificata ogni minuto: `php artisan schedule:run`;
  code con driver `database` (`php artisan queue:work --stop-when-empty`
  dalla stessa operazione pianificata).

## Materiale del vecchio sito

`uploads/`, `wp-content/` e i dump `*.sql` del WordPress sono esclusi da git
perché contengono dati personali: non vanno mai committati.
