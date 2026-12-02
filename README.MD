# Pain Diary
 
A small Symfony application for recording pain in arms and legs: pick the affected body regions on an
interactive body map, rate each one from 0 to 10, and note when the pain started and ended.
 
It was built for a real user who tracks recurring pain, and some features came directly from her
feedback (separate upper and lower arms/legs, start and end of an episode).
 
**Demo:** https://pain-demo.kosenko.eu (credentials on request)
 
## Features
 
- Interactive body map ([body-muscles](https://github.com/vulovix/body-muscles)) with eight selectable
  regions: left/right upper arm, forearm, thigh and lower leg
- Individual intensity per region, start time and optional end time ("open end" for ongoing pain)
- Entry list with sorting (date, max. intensity), filter by one or more regions and pagination
- Edit and delete entries (delete with confirmation dialog)
- Form login with CSRF protection and login throttling
## Tech stack
 
| Area | Choice |
|---|---|
| Backend | PHP 8.5, Symfony 8.1, Doctrine ORM 3, MySQL 8.4 |
| Frontend | Twig, Bootstrap 5.3, Stimulus, AssetMapper (no Node build step) |
| Runtime | FrankenPHP (worker mode in production) |
| Quality | PHPUnit, PHPStan (level 8), GitHub Actions |
| Infrastructure | Docker, GitHub Container Registry, Traefik, Cloudflare |
 
## Getting started
 
Requirements: Docker with the Compose plugin and `make`.
 
```bash
git clone https://github.com/vkosenko/pain-diary.git
cd pain-diary
make start          # build and start the containers
make fixtures       # optional: 60 demo entries (purges the database)
```
 
Open https://localhost and sign in with **demo / demo**. Your browser will warn about the local
certificate; `make cert` exports the local CA if you want to trust it.
 
Without `make`, the same works with plain Docker Compose:
 
```bash
docker compose up --build --wait
docker compose exec php bin/console doctrine:fixtures:load --no-interaction
```
 
### Useful commands
 
```text
make help        show all commands
make sh          shell inside the PHP container
make console     run bin/console, e.g. make console c="debug:router"
make migrate     run pending migrations
make test        run the test suite (prepares the test database)
make stan        run PHPStan
```
 
## Testing and quality
 
```bash
make test
make stan
```
 
- **Unit tests** cover the domain rules in the entities and the form model.
- **Integration tests** run the repository queries (pagination, sorting, filtering) against a real
  MySQL test database.
- **Functional tests** go through HTTP: login, creating, editing, validating and deleting entries.
Each test runs in a transaction that is rolled back afterwards (DAMA DoctrineTestBundle), so tests
are independent of each other. The test database is built from the migrations, which checks them on
every run.
 
CI runs on every push and pull request, in the same Docker image used for development:
`composer validate`, container/Twig/YAML linting, Doctrine mapping validation, PHPStan and PHPUnit.
 
## Architecture and decisions
 
**Rich entities, no setters.** `Entry` and `Pain` enforce their rules themselves: intensity 0–10,
each region at most once per entry, the end not before the start. Objects are always valid.
 
**Form model instead of binding entities to forms.** `PainEntryInput` is used for creating and
editing. It carries validation and user-facing messages, and maps to the entity with `toEntry()` and
`applyTo()`. The entity stays free of setters that only exist for forms.
 
**Pains are synced, not re-created.** When an entry is edited, existing pains are updated in place,
removed regions are deleted and new ones added. Deleting all and re-inserting would fail: Doctrine
flushes inserts before deletes, which would violate the unique index on `(entry_id, region)`.
 
**Queries.** The list needs three queries regardless of page size: count, page, and one query to
preload the pains (no N+1). Sorting by max. intensity happens in SQL via a subquery, so pagination is
correct for any amount of data. Sort, direction and region filter come from the query string and are
mapped to enums; unknown values fall back to defaults.
 
**Time.** All times are stored in UTC and shown in `Europe/Berlin`. The entry keeps two different
times: when the pain started (chosen by the user) and when the entry was recorded (`createdAt`).
 
**Migrations.** The rename from `occurred_at` to `started_at` is a hand-written migration. Doctrine
cannot detect renames and would have dropped and re-created the column, losing existing data.
 
**Regions as enum.** `BodyRegion` is a backed enum stored as `VARCHAR`, not as a MySQL `ENUM`, so a
new region does not need a schema change.
 
**Security.** All forms and the logout are CSRF-protected, deleting only works via POST, logins are
throttled after five failed attempts. The password hash comes from an environment variable and is
required in production; the dev default (`demo`) only exists in `.env.dev`.
 
**Docker.** A lean setup of its own instead of a template: one multi-stage `Dockerfile` (dev and
prod), a minimal Caddyfile and three Compose files (shared base, dev override, prod). In production,
FrankenPHP runs in worker mode, so Symfony stays in memory between requests.
 
**Separate instances instead of multi-user.** The demo and the real user run as separate instances
with separate databases. Health data is separated physically, not only by application code.
 
## Deployment
 
```text
push to main
  └─ test     PHPStan, linting, PHPUnit (dev image)
      └─ build    production image for linux/arm64 on a native ARM runner,
      │           pushed to ghcr.io and tagged with the commit SHA
      └─ deploy   copy compose files to the server, set the new image tag,
                  docker compose pull && up --wait, smoke test against Traefik
```
 
- **One image, several environments.** Each instance has its own directory on the server with its
  own `.env` (secrets, hostname, database). The same image is deployed everywhere.
- **Migrations run automatically** when the new container starts.
- **Rollback:** set an earlier commit SHA as `PHP_IMAGE` in the instance's `.env` and run
  `docker compose up -d`, or re-run an earlier deployment in GitHub Actions.
- **Request path:** Browser → Cloudflare (TLS) → Traefik → FrankenPHP. Only the PHP container joins
  the Traefik network; MySQL stays in an internal network.
## Project structure
 
```text
src/
  Controller/      EntryController (list, create, edit, delete), SecurityController
  Entity/          Entry, Pain
  Enum/            BodyRegion, EntrySort, SortDirection
  Form/            form types and the PainEntryInput form model
  Pagination/      PaginatedResult value object
  Repository/      EntryRepository (pagination, sorting, filtering)
assets/
  controllers/     Stimulus: body map, confirmation modal
templates/         Twig templates
tests/             Unit, Integration, Functional
frankenphp/        Caddyfile, PHP configuration, entrypoint
.github/workflows/ CI/CD
```
 
## Possible next steps
 
- Encrypted connection between Cloudflare and the server (origin certificate, "Full (strict)")
- User accounts, with entries per user and a voter for access control
- Charts of intensity over time
- A small read-only JSON API
- CSV / PDF export
- Sharing records and statistics with a doctor via a time-limited, revocable link
- Automated database backups before each deployment
## License
 
Proprietary. All rights reserved.
