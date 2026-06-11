# PURE 360 API Revamp (Laravel)

Laravel rewrite of the PURE 360 App API with Strangler migration from CodeIgniter 3.

## Quick start

```bash
cd Revamp
cp .env.example .env
composer install
php artisan key:generate
php artisan serve
```

## API versions

| Path | Auth | Description |
|------|------|-------------|
| `/api/v3/*` | X-Token + X-Authorization | Legacy compatible routes |
| `/api/v5/*` | Sanctum Bearer token | New RESTful API |

### v5 endpoints (Phase 2)

| Method | Path | Auth |
|--------|------|------|
| POST | `/api/v5/auth/login` | Public |
| POST | `/api/v5/admin/auth/login` | Public (staff_id) |
| GET | `/api/v5/init` | Public |
| GET/POST/DELETE | `/api/v5/auth/*` | Bearer + `app` ability |
| CRUD | `/api/v5/bookings` | Bearer + `app` ability |
| GET | `/api/v5/schedules`, `/teachers`, `/locations` | Bearer + `app` ability |
| GET/PUT | `/api/v5/profile` | Bearer + `app` ability |
| GET | `/api/v5/admin/health` | Bearer + `admin` ability |

OpenAPI: [`docs/paths/v5/`](../docs/paths/v5/)

## Docker (with legacy CI)

From repo root:

```bash
docker compose -f docker-compose.revamp.yml up --build
```

## Generate legacy route metadata

```bash
python3 scripts/generate_legacy_routes.py
```

## Tests

```bash
vendor/bin/phpunit
```

See [docs/CUTOVER.md](docs/CUTOVER.md) for migration and rollout.
