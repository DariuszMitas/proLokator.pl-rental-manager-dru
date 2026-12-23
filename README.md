# Rental Manager

Public Drupal 11 rental-management application. It keeps people, units, leases, payment months, documents, templates, and notes in one admin UI. Document generation fills local DOCX templates from the database.

The repository is ready for a quick local start with Docker Compose. The site is published on all host interfaces so you can open it from this machine or from another computer on the same LAN.

## Requirements

- Docker Engine and Docker Compose
- Port `8088` free on the host, or another port set with `APP_PORT`

No local PHP, Composer, or MariaDB install is required for the Docker path.

## Quick start with demo data

```bash
./scripts/install.sh --demo
```

Open [http://127.0.0.1:8088](http://127.0.0.1:8088) on this machine, or `http://<lan-ip>:8088` from another device on the same network.

Demo administrator:

- Email: `admin@example.test`
- Password: `DemoAdmin!2026`

The JSON API uses `Authorization: Bearer demo-api-token`.

## Quick start without demo records

```bash
ADMIN_EMAIL=you@example.test ADMIN_PASSWORD='choose-a-password' ./scripts/install.sh --no-demo
```

This creates the schema, default DOCX templates, and one administrator. It does not create people, units, or leases.

## What the demo contains

- Administrator-only UI. People have no login.
- Synthetic owner Anna Nowak and tenant Piotr Zielinski
- Occupied unit **Maple 12/4**, Warsaw
- Vacant unit **Oak 7**, Poznan
- Local lease and amendment generation
- Current-month payment tracking

Reset the demo at any time:

```bash
docker compose exec php vendor/bin/drush rental:demo-reset
```

## Milestone walkthrough

1. Open [http://127.0.0.1:8088](http://127.0.0.1:8088) or `http://<lan-ip>:8088`.
2. Sign in with `admin@example.test` / `DemoAdmin!2026`. The unit list opens.
3. Open **Maple 12/4**. The card shows owner Anna Nowak and tenant Piotr Zielinski.
4. Generate a lease. Use start `2026-01-01`, end `2026-12-31`, rent `3200.00`, media `450.00`, due day `5`. The download is a DOCX that contains Piotr, and the contract rent stays `3200.00`.
5. Mark the current calendar month paid on the unit card. The month button shows as paid and the dashboard unpaid count drops.
6. Due day `28` is accepted on a contract. Due day `29` is rejected.
7. Generating an amendment for vacant **Oak 7** is rejected. Archiving Maple 12/4 while its contract is active is rejected.

The JSON API is documented in [docs/API.md](docs/API.md). Look up unit and contract IDs from `GET /api/v1/units` after a reset.

## Documentation

- [Installation and deployment](docs/INSTALL.md)
- [JSON API](docs/API.md)
- [Security notes](SECURITY.md)

## Comparison checks

```bash
./scripts/compare-check.sh
```

## License

See [LICENSE](LICENSE). Drupal core and contributed packages remain under GPL-2.0-or-later; see [LICENSE.txt](LICENSE.txt).
