# FixMyRoad

Kansanga road and drainage fault reporting. The site is a Laravel application with a MySQL database and an OpenStreetMap map.

## Run it

1. Create the database and import [database/fixmyroad.sql](database/fixmyroad.sql).
2. Copy `.env.example` to `.env` and set `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`.
3. `composer install`
4. `php artisan key:generate`
5. `php artisan serve`

Demo accounts use the password `password123`:

| Role | Email |
|---|---|
| Community Member | alaruroy@gmail.com |
| Local Council | lc@kansanga.go.ug |
| Field Officer | dmukasa@roads.gov.ug |
| Supervisor | supervisor@roads.gov.ug |
| Page Moderator | moderator@roads.gov.ug |
| Administrator | admin@roads.gov.ug |

Luganda stays off until an administrator enables it under Admin, Hotline Settings. New reports must be pinned inside Kansanga. Field officers only update work assigned to them. Administrators, supervisors, and page moderators do not file resident reports.

Change the demo passwords before any real deployment.
