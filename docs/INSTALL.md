# Installation

## Docker Compose

1. Copy `.env.example` to `.env` if needed.
2. Run `./scripts/install.sh --demo`.
3. Open `http://127.0.0.1:8088` or `http://<lan-ip>:8088`.

Compose publishes the web container on `0.0.0.0:8088`, so the demo is reachable from localhost and from the LAN. MariaDB stays on the Compose network.

| Variable | Purpose |
|---|---|
| `APP_PORT` | Host port published by Compose. Default `8088`. |
| `DEMO_API_TOKEN` | Bearer token for `/api/v1`. Default `demo-api-token`. |
| `APP_FROZEN_NOW` | Optional frozen clock for payment-month checks. |

## Reset

```bash
docker compose exec php vendor/bin/drush rental:demo-reset
```

Reset reloads only the demo database records and private demo files.

## Sanitisation

The public demo uses fictional names, addresses, and placeholder DOCX templates. It does not include production dumps, private uploads, or real identity numbers.
