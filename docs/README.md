# PURE 360 App API — OpenAPI

Auto-generated OpenAPI 3.0 documentation from route definitions and controller source code.

POST/PUT/PATCH request body fields are parsed from `$this->requestParam`, `@apiParam`, and `$required` arrays in controllers.

## Structure

```
docs/
├── openapi.json          # Recommended for import (Postman/Insomnia)
├── openapi.yaml          # Complete spec (all routes)
├── paths/                # Grouped by domain
│   ├── auth-init.yaml
│   ├── booking.yaml
│   ├── admin.yaml
│   └── ...
└── components/
    ├── security.yaml
    └── schemas.yaml
```

## Scope

| Included | Excluded |
|----------|----------|
| `api/v3/*`, `api/*` (non-versioned) | `api/v4/*` |
| `api/v5/*` (see `paths/v5/`) | — |
| Health check, git, report utilities | — |

## Route Groups

| Group | File | Operations |
|-------|------|------------|
| `admin` | `paths/admin.yaml` | 81 |
| `app-text` | `paths/app-text.yaml` | 11 |
| `auth-init` | `paths/auth-init.yaml` | 9 |
| `booking` | `paths/booking.yaml` | 7 |
| `cache` | `paths/cache.yaml` | 2 |
| `campaign` | `paths/campaign.yaml` | 4 |
| `catalog` | `paths/catalog.yaml` | 25 |
| `client-lifecycle` | `paths/client-lifecycle.yaml` | 13 |
| `contact` | `paths/contact.yaml` | 1 |
| `content` | `paths/content.yaml` | 6 |
| `events-alerts` | `paths/events-alerts.yaml` | 6 |
| `favourites` | `paths/favourites.yaml` | 5 |
| `generate-qr-img` | `paths/generate-qr-img.yaml` | 1 |
| `integrations` | `paths/integrations.yaml` | 20 |
| `location` | `paths/location.yaml` | 5 |
| `locker` | `paths/locker.yaml` | 3 |
| `mbo` | `paths/mbo.yaml` | 2 |
| `mini-app` | `paths/mini-app.yaml` | 2 |
| `misc` | `paths/misc.yaml` | 7 |
| `mscrm` | `paths/mscrm.yaml` | 14 |
| `notification` | `paths/notification.yaml` | 7 |
| `notification-push` | `paths/notification-push.yaml` | 7 |
| `privileges` | `paths/privileges.yaml` | 1 |
| `profile` | `paths/profile.yaml` | 12 |
| `referral` | `paths/referral.yaml` | 6 |
| `report` | `paths/report.yaml` | 7 |
| `reset-credit` | `paths/reset-credit.yaml` | 3 |
| `system` | `paths/system.yaml` | 7 |
| `testing` | `paths/testing.yaml` | 31 |
| `utility` | `paths/utility.yaml` | 1 |
| `v2-admin` | `paths/v2-admin.yaml` | 4 |
| `vaccination` | `paths/vaccination.yaml` | 2 |
| `view` | `paths/view.yaml` | 2 |
| `wechat` | `paths/wechat.yaml` | 3 |

## Regenerate

```bash
python3 scripts/generate_openapi.py
```

**Total**: 317 operations across 34 groups.
