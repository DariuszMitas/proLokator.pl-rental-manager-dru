#!/bin/sh
set -eu

BASE=${BASE_URL:-http://127.0.0.1:8088}
COOKIE=$(mktemp)
trap 'rm -f "$COOKIE"' EXIT

fail() {
  echo "FAIL: $1" >&2
  exit 1
}

if [ -f docker-compose.yml ]; then
  docker compose exec -T php vendor/bin/drush rental:demo-reset >/dev/null
fi

anon=$(curl -s -D - -o /tmp/rental-anon-body.html "$BASE/rental")
echo "$anon" | grep -q ' 302 \| 303 ' || echo "$anon" | grep -qi 'location: .*user/login' || fail "anonymous dashboard did not redirect"
grep -qi 'Maple' /tmp/rental-anon-body.html && fail "anonymous dashboard leaked unit data"

api=$(curl -s -o /tmp/rental-api.json -w '%{http_code}' "$BASE/api/v1/units")
[ "$api" = "401" ] || fail "API without token did not return 401"

login_page=$(curl -s -c "$COOKIE" "$BASE/user/login")
form_build_id=$(printf '%s' "$login_page" | sed -n 's/.*name="form_build_id" value="\([^"]*\)".*/\1/p' | head -n1)
[ -n "$form_build_id" ] || fail "login form_build_id missing"

curl -s -b "$COOKIE" -c "$COOKIE" -L \
  --data-urlencode "name=admin@example.test" \
  --data-urlencode "pass=DemoAdmin!2026" \
  --data-urlencode "form_build_id=$form_build_id" \
  --data-urlencode "form_id=user_login_form" \
  --data-urlencode "op=Log in" \
  "$BASE/user/login" > /tmp/rental-after-login.html

dash=$(curl -s -b "$COOKIE" "$BASE/rental")
echo "$dash" | grep -q 'Maple 12/4' || fail "dashboard missing Maple 12/4"
echo "$dash" | grep -q 'Oak 7' || fail "dashboard missing Oak 7"
echo "$dash" | grep -q 'Unpaid this month' || fail "dashboard missing unpaid KPI"

units=$(curl -s -H 'Authorization: Bearer demo-api-token' "$BASE/api/v1/units")
echo "$units" | grep -q 'Maple 12' || fail "API unit list missing Maple 12/4"

maple=$(printf '%s' "$units" | python3 -c 'import json,sys; items=json.load(sys.stdin)["items"]; print(next(i["id"] for i in items if i["name"]=="Maple 12/4"))')
oak=$(printf '%s' "$units" | python3 -c 'import json,sys; items=json.load(sys.stdin)["items"]; print(next(i["id"] for i in items if i["name"]=="Oak 7"))')

card=$(curl -s -b "$COOKIE" "$BASE/rental/units/$maple")
echo "$card" | grep -q 'Anna Nowak' || fail "Maple card missing owner Anna"
echo "$card" | grep -q 'Piotr Zielinski' || fail "Maple card missing tenant Piotr"

# Amendment generation on vacant Oak 7 must fail and store no document.
gen=$(curl -s -b "$COOKIE" "$BASE/rental/generate?unit=$oak&type=ANEKS")
build=$(printf '%s' "$gen" | sed -n 's/.*name="form_build_id" value="\([^"]*\)".*/\1/p' | head -n1)
token=$(printf '%s' "$gen" | sed -n 's/.*name="form_token" value="\([^"]*\)".*/\1/p' | head -n1)
curl -s -b "$COOKIE" -c "$COOKIE" -L \
  --data-urlencode "unit=$oak" \
  --data-urlencode "type=ANEKS" \
  --data-urlencode "due_day=10" \
  --data-urlencode "form_build_id=$build" \
  --data-urlencode "form_token=$token" \
  --data-urlencode "form_id=rental_manager_generate_form" \
  --data-urlencode "op=Generate DOCX" \
  "$BASE/rental/generate" > /tmp/rental-aneks.html
grep -qi 'active contract is required' /tmp/rental-aneks.html || fail "vacant amendment was not rejected"
oak_json=$(curl -s -H 'Authorization: Bearer demo-api-token' "$BASE/api/v1/units/$oak")
echo "$oak_json" | python3 -c 'import json,sys; d=json.load(sys.stdin); assert not any(x.get("type")=="ANEKS" for x in d.get("documents",[])), d' \
  || fail "amendment document was stored for Oak 7"

# Archive Maple while the contract is active.
arch=$(printf '%s' "$card" | sed -n 's/.*action="\([^"]*archive[^"]*\)".*/\1/p' | head -n1 | sed 's/&amp;/\&/g')
[ -n "$arch" ] || fail "archive form action missing"
curl -s -b "$COOKIE" -c "$COOKIE" -L -X POST "$BASE$arch" > /tmp/rental-arch.html
grep -qi 'End the active contract first' /tmp/rental-arch.html || fail "archive rejection message missing"
grep -qi 'archived' /tmp/rental-arch.html && grep -q 'Maple 12/4' /tmp/rental-arch.html && echo "$dash" >/dev/null
curl -s -b "$COOKIE" "$BASE/rental/units/$maple" | grep -q 'Maple 12/4' || fail "Maple disappeared after archive attempt"
curl -s -b "$COOKIE" "$BASE/rental" | grep -q 'Maple 12/4' || fail "Maple left the active unit list"

# Current-month payment toggle is a CSRF POST and must update the card.
card=$(curl -s -b "$COOKIE" "$BASE/rental/units/$maple")
pay=$(printf '%s' "$card" | python3 -c 'import re,sys,datetime; html=sys.stdin.read(); month=datetime.date.today().month; year=datetime.date.today().year; needle="/payments/%d/%d?token=" % (year, month); m=re.search(r"action=\"([^\"]*%s[^\"]+)\"" % re.escape(needle), html); print(m.group(1).replace("&amp;","&") if m else "")')
[ -n "$pay" ] || fail "payment toggle URL missing"
curl -s -b "$COOKIE" -c "$COOKIE" -L -X POST "$BASE$pay" > /tmp/rental-paid.html
grep -q 'rental-paid' /tmp/rental-paid.html || fail "payment toggle did not mark a month paid"
dash=$(curl -s -b "$COOKIE" "$BASE/rental")
echo "$dash" | grep -q 'Unpaid this month' || fail "dashboard missing unpaid KPI after payment"

# Direct unit URL after logout must not show cached data.
curl -s -b "$COOKIE" -c "$COOKIE" -L "$BASE/user/logout" >/dev/null
anon_card=$(curl -s -D - -o /tmp/rental-anon-card.html "$BASE/rental/units/$maple")
echo "$anon_card" | grep -qi 'location: .*user/login' || fail "logged-out unit card did not redirect"
grep -qi 'Piotr' /tmp/rental-anon-card.html && fail "logged-out unit card leaked tenant data"

echo "OK: login, admin gate, API token, demo units, amendment rejection, archive rejection, payment toggle, logout protection"
