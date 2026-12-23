# JSON API

All `/api/v1` endpoints require:

```http
Authorization: Bearer demo-api-token
```

A missing or invalid token returns `401`. Browser sessions are not used.

Replace `HOST` with `127.0.0.1` or the LAN address of the machine that runs Compose.

## Units

```bash
curl -H 'Authorization: Bearer demo-api-token' http://HOST:8088/api/v1/units
curl -H 'Authorization: Bearer demo-api-token' http://HOST:8088/api/v1/units/UNIT_ID
```

Use the Maple 12/4 or Oak 7 ID returned by the unit list. After a reset those IDs can change.

## Payment month

```bash
curl -X POST http://HOST:8088/api/v1/contracts/CONTRACT_ID/payment-months \
  -H 'Authorization: Bearer demo-api-token' \
  -H 'Content-Type: application/json' \
  -d '{"year":2026,"month":6}'
```

## Draft and confirm

Create a draft first. Confirming applies the change.

```bash
curl -X POST http://HOST:8088/api/v1/intents \
  -H 'Authorization: Bearer demo-api-token' \
  -H 'Content-Type: application/json' \
  -d '{"action":"amend_contract","payload":{"unit_id":UNIT_ID,"end_date":"2027-06-30"}}'
```

```bash
curl -X POST http://HOST:8088/api/v1/intents/1/confirm \
  -H 'Authorization: Bearer demo-api-token'
```

Supported actions: `create_contract`, `amend_contract`, `create_amendment`, `mark_payment_month`.

An amendment draft on a vacant unit returns an error in the draft and `409` on confirm.
